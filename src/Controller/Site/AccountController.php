<?php

declare(strict_types=1);

namespace App\Controller\Site;

use App\Controller\BaseController;
use App\Form\RegisterVerifyForm;
use App\Form\Settings\ConfirmPasswordForm;
use App\Form\Settings\EmailForm;
use App\Security\EmailChangeManager;
use App\Security\RegistrationManager;
use App\Shared\Exception\BadRequestException;
use App\Shared\Translation\ExceptionTranslator;
use App\User\AccountEraser;
use App\User\AccountExport;
use NeoPHP\Component\Form\Model\FormError;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;
use NeoPHP\Package\Security\SecurityManagerInterface;

#[Route('/settings', name: 'settings_')]
#[IsGranted('IS_AUTHENTICATED')]
class AccountController extends BaseController
{
    #[Route('/email', name: 'email', methods: ['GET', 'POST'])]
    public function email(Request $request): Response
    {
        $form = $this->createForm(EmailForm::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();

            try {
                $this->emails()->start($this->getUser(), (string) $data['currentPassword'], (string) $data['email']);

                return $this->redirectToRoute('settings_email_verify');
            } catch (BadRequestException $exception) {
                $form->addError(new FormError($this->errorMessage($exception)));
            }
        }

        return $this->renderPage('settings/email.html.twig', [
            'form' => $form,
            'user' => $this->getUser(),
        ]);
    }

    #[Route('/email/verify', name: 'email_verify', methods: ['GET', 'POST'])]
    public function verifyEmail(Request $request): Response
    {
        $user = $this->getUser();
        $email = $this->emails()->pending($user);

        if ($email === null) {
            return $this->redirectToRoute('settings_email');
        }

        $form = $this->createForm(RegisterVerifyForm::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $this->emails()->verify($user, (string) $form->get('code')->getData());
                $this->loginUser($user);
                $this->addFlash('success', 'settings.email.saved');

                return $this->redirectToRoute('settings_security');
            } catch (BadRequestException $exception) {
                $form->get('code')->addError(new FormError($this->errorMessage($exception)));
            }
        }

        return $this->renderPage('settings/email_verify.html.twig', [
            'form' => $form,
            'email' => $email,
            'codeTtl' => $this->get(RegistrationManager::class)->codeTtlMinutes(),
        ]);
    }

    #[Route('/data', name: 'data', methods: ['GET', 'POST'])]
    public function data(Request $request): Response
    {
        $user = $this->getUser();
        $form = $this->createForm(ConfirmPasswordForm::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $this->get(AccountEraser::class)->eraseOwn($user, (string) $form->getData()['currentPassword']);

                return $this->get(SecurityManagerInterface::class)->logout();
            } catch (BadRequestException $exception) {
                $form->get('currentPassword')->addError(new FormError($this->errorMessage($exception)));
            }
        }

        return $this->renderPage('settings/data.html.twig', [
            'form' => $form,
            'user' => $user,
        ]);
    }

    #[Route('/data/export', name: 'data_export', methods: ['GET'])]
    public function export(): Response
    {
        return $this->get(AccountExport::class)->response($this->getUser());
    }

    private function emails(): EmailChangeManager
    {
        return $this->get(EmailChangeManager::class);
    }

    private function errorMessage(BadRequestException $exception): string
    {
        return $this->get(ExceptionTranslator::class)->translate($exception);
    }
}
