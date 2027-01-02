<?php

declare(strict_types=1);

namespace App\Controller\Site;

use App\Controller\BaseController;
use App\Entity\Provider;
use App\Form\Establishment\EstablishmentLegalForm;
use App\Form\Establishment\EstablishmentPhotosForm;
use App\Form\Establishment\EstablishmentPricesForm;
use App\Form\Provider\ProviderContactForm;
use App\Form\Provider\ProviderPresentationForm;
use App\Form\Provider\ProviderRequestForm;
use App\Form\Provider\ProviderZoneForm;
use App\Form\Question\PublicQuestionsForm;
use App\Provider\ProviderManager;
use App\Question\PublicQuestionManager;
use App\Shared\Exception\AppException;
use App\Shared\Translation\ExceptionTranslator;
use NeoPHP\Component\Form\Contract\FormInterface;
use NeoPHP\Component\Form\Model\FormError;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/settings/provider')]
#[IsGranted('IS_AUTHENTICATED')]
class ProviderSettingsController extends BaseController
{
    public const TABS = [
        'presentation' => 'briefcase-business',
        'zone' => 'radar',
        'contact' => 'phone',
        'prices' => 'receipt',
        'photos' => 'images',
        'questions' => 'circle-help',
        'legal' => 'shield-check',
    ];

    public const CSRF_ID = 'provider_action';

    private const ID_PATTERN = '[1-9][0-9]*';

    private const TAB_PATTERN = 'presentation|zone|contact|prices|photos|questions|legal';

    #[Route('', name: 'settings_provider', methods: ['GET'])]
    public function index(): Response
    {
        if (!$this->getUser()->isProvider()) {
            return $this->redirectToRoute('settings_index');
        }

        return $this->providers()->forOwner($this->getUser()) === null
            ? $this->redirectToRoute('settings_provider_new')
            : $this->redirectToRoute('settings_provider_edit', ['tab' => 'presentation']);
    }

    #[Route('/new', name: 'settings_provider_new', methods: ['GET', 'POST'])]
    public function create(Request $request): Response
    {
        $user = $this->getUser();
        $manager = $this->providers();

        if (!$user->isProvider() || $manager->forOwner($user) !== null) {
            return $this->redirectToRoute('settings_provider');
        }

        $form = $this->createForm(ProviderRequestForm::class, ['requesterRole' => 'owner'], ['categories' => $manager->categoryChoices()]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();

            if ($this->addErrors($form, $manager->validateLocation($data) + $manager->validateLegal($data))) {
                try {
                    $manager->request($user, $data, $form->get('proof')->getData());
                    $this->addFlash('success', 'provider.requested');

                    return $this->redirectToRoute('settings_provider_edit', ['tab' => 'presentation']);
                } catch (AppException $exception) {
                    $this->addFlash('danger', $this->errorMessage($exception));
                }
            }
        }

        return $this->renderPage('settings/provider/new.html.twig', [
            'form' => $form,
            'locality' => $manager->locality($form->get('locality')->getData()),
            'categoryIcons' => $manager->categoryIcons(),
        ]);
    }

    #[Route('/{tab}', name: 'settings_provider_edit', methods: ['GET', 'POST'], requirements: ['tab' => self::TAB_PATTERN])]
    public function edit(Request $request, string $tab): Response
    {
        $provider = $this->provider();

        if ($provider === null) {
            return $this->redirectToRoute('settings_provider');
        }

        if ($tab === 'legal' && $provider->isInternal()) {
            return $this->redirectToRoute('settings_provider_edit', ['tab' => 'presentation']);
        }

        $manager = $this->providers();
        $form = $this->tabForm($provider, $tab);

        if ($form !== null) {
            $form->handleRequest($request);

            if ($form->isSubmitted() && $form->isValid()) {
                try {
                    if ($this->save($provider, $tab, $form)) {
                        return $this->redirectToRoute('settings_provider_edit', ['tab' => $tab]);
                    }
                } catch (AppException $exception) {
                    $this->addFlash('danger', $this->errorMessage($exception));
                }
            }
        }

        return $this->renderPage('settings/provider/edit.html.twig', [
            'provider' => $provider,
            'tab' => $tab,
            'tabs' => array_filter(self::TABS, static fn (string $key): bool => $key !== 'legal' || !$provider->isInternal(), ARRAY_FILTER_USE_KEY),
            'form' => $form,
            'locality' => $tab === 'zone' && $form !== null ? $manager->locality($form->get('locality')->getData()) : null,
            'maxPhotos' => ProviderManager::MAX_PHOTOS,
            'csrfId' => self::CSRF_ID,
            'categoryIcons' => $manager->categoryIcons(),
        ]);
    }

    #[Route('/photos/{photo}/delete', name: 'settings_provider_photo_delete', methods: ['POST'], requirements: ['photo' => self::ID_PATTERN])]
    public function deletePhoto(Request $request, int $photo): Response
    {
        return $this->action($request, 'establishment.photo_deleted', fn (Provider $provider) => $this->providers()->removePhoto($provider, $photo));
    }

    #[Route('/photos/{photo}/move', name: 'settings_provider_photo_move', methods: ['POST'], requirements: ['photo' => self::ID_PATTERN])]
    public function movePhoto(Request $request, int $photo): Response
    {
        $direction = $request->request->getString('direction') === 'up' ? -1 : 1;

        return $this->action($request, null, fn (Provider $provider) => $this->providers()->movePhoto($provider, $photo, $direction));
    }

    private function tabForm(Provider $provider, string $tab): ?FormInterface
    {
        $manager = $this->providers();

        return match ($tab) {
            'presentation' => $this->createForm(ProviderPresentationForm::class, $manager->presentation($provider), ['categories' => $manager->categoryChoices($provider)]),
            'zone' => $this->createForm(ProviderZoneForm::class, $manager->zone($provider)),
            'contact' => $this->createForm(ProviderContactForm::class, $manager->contact($provider)),
            'prices' => $this->createForm(EstablishmentPricesForm::class, $manager->prices($provider)),
            'photos' => $provider->getPhotos()->count() < ProviderManager::MAX_PHOTOS ? $this->createForm(EstablishmentPhotosForm::class) : null,
            'questions' => $this->createForm(PublicQuestionsForm::class, $this->get(PublicQuestionManager::class)->data($provider)),
            'legal' => $manager->canSubmitLegal($provider) ? $this->createForm(EstablishmentLegalForm::class, [
                'legalName' => $provider->getLegalName(),
                'siret' => $provider->getSiret(),
                'vatNumber' => $provider->getVatNumber(),
                'requesterRole' => $provider->getRequesterRole()?->value ?? 'owner',
            ]) : null,
        };
    }

    private function save(Provider $provider, string $tab, FormInterface $form): bool
    {
        $manager = $this->providers();
        $data = $form->getData();

        switch ($tab) {
            case 'presentation':
                $renamed = $manager->updatePresentation($provider, $data, $form->get('logo')->getData(), $form->get('cover')->getData());
                $this->addFlash('success', $renamed ? 'provider.renamed' : 'provider.saved');

                return true;
            case 'zone':
                if (!$this->addErrors($form, $manager->validateLocation($data))) {
                    return false;
                }

                $manager->updateZone($provider, $data);
                break;
            case 'contact':
                $manager->updateContact($provider, $data);
                break;
            case 'prices':
                $manager->updatePrices($provider, $data);
                break;
            case 'questions':
                $this->get(PublicQuestionManager::class)->save($provider, $data);
                break;
            case 'photos':
                $count = $manager->addPhotos($provider, (array) $form->get('photos')->getData());
                $this->addFlash('success', $this->translate('establishment.photos_added', ['count' => $count]));

                return true;
            case 'legal':
                if (!$this->addErrors($form, $manager->validateLegal($data, $provider))) {
                    return false;
                }

                $this->addFlash('success', $manager->submitLegal($provider, $data, $form->get('proof')->getData()) ? 'provider.resubmitted' : 'provider.legal_saved');

                return true;
        }

        $this->addFlash('success', 'provider.saved');

        return true;
    }

    private function action(Request $request, ?string $success, callable $action): Response
    {
        $provider = $this->provider();

        if ($provider === null) {
            return $this->redirectToRoute('settings_provider');
        }

        if (!$this->isCsrfTokenValid(self::CSRF_ID, $request->request->getString('_token'))) {
            $this->addFlash('danger', $this->errorMessage(null));
        } else {
            try {
                $action($provider);

                if ($success !== null) {
                    $this->addFlash('success', $success);
                }
            } catch (AppException $exception) {
                $this->addFlash('danger', $this->errorMessage($exception));
            }
        }

        return $this->redirectToRoute('settings_provider_edit', ['tab' => 'photos']);
    }

    private function provider(): ?Provider
    {
        $user = $this->getUser();

        return $user->isProvider() ? $this->providers()->forOwner($user) : null;
    }

    private function addErrors(FormInterface $form, array $errors): bool
    {
        foreach ($errors as $field => $message) {
            $form->get($field)->addError(new FormError($this->translate($message, [], 'validators')));
        }

        return $errors === [];
    }

    private function providers(): ProviderManager
    {
        return $this->get(ProviderManager::class);
    }

    private function errorMessage(?AppException $exception): string
    {
        return $this->get(ExceptionTranslator::class)->translate($exception);
    }
}
