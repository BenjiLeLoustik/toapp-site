<?php

declare(strict_types=1);

namespace App\Controller\Site;

use App\Contact\ContactManager;
use App\Contact\ContactSettingsManager;
use App\Controller\BaseController;
use App\Form\Contact\ContactForm;
use App\Repository\ContactDetailRepository;
use App\Repository\ContactSubjectRepository;
use App\Shared\Exception\AppException;
use App\Shared\Translation\ExceptionTranslator;
use NeoPHP\Component\Form\Model\FormError;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;

#[Route('/contact', name: 'contact_')]
class ContactController extends BaseController
{
    #[Route('', name: 'index', methods: ['GET', 'POST'])]
    public function index(Request $request): Response
    {
        $user = $this->getUser();
        $form = $this->createForm(ContactForm::class, null, ['guest' => $user === null]);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->has('detail') && $this->get(ContactManager::class)->lacksDetail((array) $form->getData())) {
            $form->get('detail')->addError(new FormError($this->translate('contact.detail', [], 'validators')));
        }

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();

            try {
                if (trim((string) ($data['subject'] ?? '')) === '') {
                    $this->get(ContactManager::class)->submit($data, $user, $request->getClientIp());
                }

                $this->addFlash('success', 'contact.sent');

                return $this->redirectToRoute('contact_index');
            } catch (AppException $exception) {
                $form->addError(new FormError($this->get(ExceptionTranslator::class)->translate($exception)));
            }
        }

        return $this->renderPage('contact/index.html.twig', [
            'form' => $form,
            'details' => $this->get(ContactDetailRepository::class)->findEnabled(),
            'schedule' => $this->get(ContactSettingsManager::class)->schedule(),
            'subjects' => $this->get(ContactSubjectRepository::class)->findEnabled(),
        ]);
    }
}
