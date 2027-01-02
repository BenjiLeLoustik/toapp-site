<?php

declare(strict_types=1);

namespace App\Controller\Site;

use App\Controller\BaseController;
use App\Entity\Establishment;
use App\Establishment\EstablishmentManager;
use App\Establishment\EstablishmentSchedule;
use App\Form\Establishment\EstablishmentContactForm;
use App\Form\Establishment\EstablishmentHoursForm;
use App\Form\Establishment\EstablishmentLegalForm;
use App\Form\Establishment\EstablishmentPhotosForm;
use App\Form\Establishment\EstablishmentPresentationForm;
use App\Form\Establishment\EstablishmentPricesForm;
use App\Form\Establishment\EstablishmentRequestForm;
use App\Form\Question\PublicQuestionsForm;
use App\Question\PublicQuestionManager;
use App\Shared\Exception\AppException;
use App\Shared\Translation\ExceptionTranslator;
use NeoPHP\Component\Form\Contract\FormInterface;
use NeoPHP\Component\Form\Model\FormError;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/settings/establishments')]
#[IsGranted('IS_AUTHENTICATED')]
class EstablishmentSettingsController extends BaseController
{
    public const TABS = [
        'presentation' => 'store',
        'contact' => 'map-pin',
        'hours' => 'clock',
        'prices' => 'receipt',
        'photos' => 'images',
        'questions' => 'circle-help',
        'legal' => 'shield-check',
    ];

    public const CSRF_ID = 'establishment_action';

    private const ID_PATTERN = '[1-9][0-9]*';

    #[Route('', name: 'settings_establishments', methods: ['GET'])]
    public function index(): Response
    {
        $user = $this->getUser();

        if ($user->isProvider()) {
            return $this->redirectToRoute('settings_provider');
        }

        return $this->renderPage('settings/establishments/index.html.twig', [
            'establishments' => $this->establishments()->forOwner($user),
            'canCreate' => $this->establishments()->canCreate($user),
            'max' => EstablishmentManager::MAX_PER_USER,
        ]);
    }

    #[Route('/new', name: 'settings_establishment_new', methods: ['GET', 'POST'])]
    public function create(Request $request): Response
    {
        $user = $this->getUser();
        $manager = $this->establishments();

        if ($user->isProvider()) {
            return $this->redirectToRoute('settings_provider');
        }

        if (!$manager->canCreate($user)) {
            $this->addFlash('danger', $this->translate('establishment.limit', ['max' => EstablishmentManager::MAX_PER_USER], 'exception'));

            return $this->redirectToRoute('settings_establishments');
        }

        $form = $this->createForm(EstablishmentRequestForm::class, ['requesterRole' => 'owner']);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();

            if ($this->addErrors($form, $manager->validateLocation($data) + $manager->validateLegal($data))) {
                try {
                    $establishment = $manager->request($user, $data, $form->get('proof')->getData());
                    $this->addFlash('success', 'establishment.requested');

                    return $this->redirectToRoute('settings_establishment_edit', ['id' => $establishment->getId(), 'tab' => 'presentation']);
                } catch (AppException $exception) {
                    $this->addFlash('danger', $this->errorMessage($exception));
                }
            }
        }

        return $this->renderPage('settings/establishments/new.html.twig', [
            'form' => $form,
            'locality' => $manager->locality($form->get('locality')->getData()),
        ]);
    }

    #[Route('/{id}/{tab}', name: 'settings_establishment_edit', methods: ['GET', 'POST'], requirements: ['id' => self::ID_PATTERN, 'tab' => 'presentation|contact|hours|prices|photos|questions|legal'])]
    public function edit(Request $request, int $id, string $tab): Response
    {
        $manager = $this->establishments();
        $establishment = $manager->get($id, $this->getUser());
        $form = $this->tabForm($establishment, $tab);

        if ($form !== null) {
            $form->handleRequest($request);

            if ($form->isSubmitted() && $form->isValid()) {
                try {
                    if ($this->save($establishment, $tab, $form)) {
                        return $this->redirectToRoute('settings_establishment_edit', ['id' => $id, 'tab' => $tab]);
                    }
                } catch (AppException $exception) {
                    $this->addFlash('danger', $this->errorMessage($exception));
                }
            }
        }

        return $this->renderPage('settings/establishments/edit.html.twig', [
            'establishment' => $establishment,
            'tab' => $tab,
            'tabs' => self::TABS,
            'form' => $form,
            'locality' => $tab === 'contact' && $form !== null ? $manager->locality($form->get('locality')->getData()) : null,
            'maxPhotos' => EstablishmentManager::MAX_PHOTOS,
            'days' => EstablishmentSchedule::DAYS,
            'csrfId' => self::CSRF_ID,
            'amenityIcons' => $tab === 'presentation' ? $manager->amenityIcons() : [],
        ]);
    }

    #[Route('/{id}/photos/{photo}/delete', name: 'settings_establishment_photo_delete', methods: ['POST'], requirements: ['id' => self::ID_PATTERN, 'photo' => self::ID_PATTERN])]
    public function deletePhoto(Request $request, int $id, int $photo): Response
    {
        return $this->action($request, $id, 'photos', 'establishment.photo_deleted', fn (Establishment $establishment) => $this->establishments()->removePhoto($establishment, $photo));
    }

    #[Route('/{id}/photos/{photo}/move', name: 'settings_establishment_photo_move', methods: ['POST'], requirements: ['id' => self::ID_PATTERN, 'photo' => self::ID_PATTERN])]
    public function movePhoto(Request $request, int $id, int $photo): Response
    {
        $direction = $request->request->getString('direction') === 'up' ? -1 : 1;

        return $this->action($request, $id, 'photos', null, fn (Establishment $establishment) => $this->establishments()->movePhoto($establishment, $photo, $direction));
    }

    #[Route('/{id}/delete', name: 'settings_establishment_delete', methods: ['POST'], requirements: ['id' => self::ID_PATTERN])]
    public function delete(Request $request, int $id): Response
    {
        if (!$this->isCsrfTokenValid(self::CSRF_ID, $request->request->getString('_token'))) {
            $this->addFlash('danger', $this->errorMessage(null));

            return $this->redirectToRoute('settings_establishment_edit', ['id' => $id, 'tab' => 'legal']);
        }

        $this->establishments()->delete($this->establishments()->get($id, $this->getUser()));
        $this->addFlash('success', 'establishment.deleted');

        return $this->redirectToRoute('settings_establishments');
    }

    private function tabForm(Establishment $establishment, string $tab): ?FormInterface
    {
        $manager = $this->establishments();

        return match ($tab) {
            'presentation' => $this->createForm(EstablishmentPresentationForm::class, $manager->presentation($establishment), [
                'type' => $establishment->getType(),
                'amenities' => $manager->amenityChoices($establishment),
                'price_marker' => $this->website()->priceMarker($establishment->getCurrency()),
            ]),
            'contact' => $this->createForm(EstablishmentContactForm::class, $manager->contact($establishment)),
            'hours' => $this->createForm(EstablishmentHoursForm::class, $manager->hours($establishment)),
            'prices' => $this->createForm(EstablishmentPricesForm::class, $manager->prices($establishment)),
            'photos' => $establishment->getPhotos()->count() < EstablishmentManager::MAX_PHOTOS ? $this->createForm(EstablishmentPhotosForm::class) : null,
            'questions' => $this->createForm(PublicQuestionsForm::class, $this->get(PublicQuestionManager::class)->data($establishment)),
            'legal' => $establishment->isRejected() ? $this->createForm(EstablishmentLegalForm::class, [
                'legalName' => $establishment->getLegalName(),
                'siret' => $establishment->getSiret(),
                'vatNumber' => $establishment->getVatNumber(),
                'requesterRole' => $establishment->getRequesterRole()->value,
            ]) : null,
        };
    }

    private function save(Establishment $establishment, string $tab, FormInterface $form): bool
    {
        $manager = $this->establishments();
        $data = $form->getData();

        switch ($tab) {
            case 'presentation':
                $renamed = $manager->updatePresentation($establishment, $data, $form->get('logo')->getData(), $form->get('cover')->getData());
                $this->addFlash('success', $renamed ? 'establishment.renamed' : 'establishment.saved');

                return true;
            case 'contact':
                if (!$this->addErrors($form, $manager->validateLocation($data))) {
                    return false;
                }

                $manager->updateContact($establishment, $data);
                break;
            case 'hours':
                if (!$this->addErrors($form, $manager->validateHours($data))) {
                    return false;
                }

                $manager->updateHours($establishment, $data);
                break;
            case 'prices':
                $manager->updatePrices($establishment, $data);
                break;
            case 'questions':
                $this->get(PublicQuestionManager::class)->save($establishment, $data);
                break;
            case 'photos':
                $count = $manager->addPhotos($establishment, (array) $form->get('photos')->getData());
                $this->addFlash('success', $this->translate('establishment.photos_added', ['count' => $count]));

                return true;
            case 'legal':
                if (!$this->addErrors($form, $manager->validateLegal($data, $establishment))) {
                    return false;
                }

                $manager->resubmit($establishment, $data, $form->get('proof')->getData());
                $this->addFlash('success', 'establishment.resubmitted');

                return true;
        }

        $this->addFlash('success', 'establishment.saved');

        return true;
    }

    private function action(Request $request, int $id, string $tab, ?string $success, callable $action): Response
    {
        if (!$this->isCsrfTokenValid(self::CSRF_ID, $request->request->getString('_token'))) {
            $this->addFlash('danger', $this->errorMessage(null));
        } else {
            try {
                $action($this->establishments()->get($id, $this->getUser()));

                if ($success !== null) {
                    $this->addFlash('success', $success);
                }
            } catch (AppException $exception) {
                $this->addFlash('danger', $this->errorMessage($exception));
            }
        }

        return $this->redirectToRoute('settings_establishment_edit', ['id' => $id, 'tab' => $tab]);
    }

    private function addErrors(FormInterface $form, array $errors): bool
    {
        foreach ($errors as $field => $message) {
            $form->get($field)->addError(new FormError($this->translate($message, [], 'validators')));
        }

        return $errors === [];
    }

    private function establishments(): EstablishmentManager
    {
        return $this->get(EstablishmentManager::class);
    }

    private function errorMessage(?AppException $exception): string
    {
        return $this->get(ExceptionTranslator::class)->translate($exception);
    }
}
