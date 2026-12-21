<?php

declare(strict_types=1);

namespace App\Controller\Site;

use App\Controller\BaseController;
use App\Form\RegisterForm;
use App\Form\RegisterVerifyForm;
use App\Security\RegistrationManager;
use App\Shared\Exception\AppException;
use App\Shared\Translation\ExceptionTranslator;
use NeoPHP\Component\Form\Model\FormError;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;

#[Route('/', 'security_')]
class RegisterController extends BaseController
{
    private const HOME_ROUTE = 'home_index';

    private const PROVIDER_ROUTE = 'settings_provider';

    private const RESEND_CSRF_ID = 'register_resend';

    #[Route('/register', name: 'register', methods: ['GET', 'POST'])]
    public function register(Request $request): Response
    {
        return $this->start($request, false);
    }

    #[Route('/register/provider', name: 'register_provider', methods: ['GET', 'POST'])]
    public function registerProvider(Request $request): Response
    {
        return $this->start($request, true);
    }

    private function start(Request $request, bool $provider): Response
    {
        if ($this->getUser() !== null) {
            return $this->redirectToRoute(self::HOME_ROUTE);
        }

        $registration = $this->registration();
        $form = $this->createForm(RegisterForm::class, $registration->values());
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();

            if ($registration->isEmailTaken($data['email'])) {
                $form->get('email')->addError(new FormError('register.email.taken'));
            } else {
                $registration->start($data, $provider);

                return $this->redirectToRoute('security_register_verify');
            }
        }

        return $this->renderPage('security/register.html.twig', [
            'form' => $form,
            'provider' => $provider,
        ]);
    }

    #[Route('/register/verify', name: 'register_verify', methods: ['GET', 'POST'])]
    public function verify(Request $request): Response
    {
        $registration = $this->registration();
        $pending = $registration->pending();

        if ($pending === null) {
            return $this->redirectToRoute('security_register');
        }

        $form = $this->createForm(RegisterVerifyForm::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $user = $registration->verify((string) $form->get('code')->getData());
                $this->loginUser($user);

                return $this->redirectToRoute($user->isProvider() ? self::PROVIDER_ROUTE : self::HOME_ROUTE);
            } catch (AppException $exception) {
                $form->get('code')->addError(new FormError($this->translateException($exception)));
            }
        }

        return $this->renderPage('security/register_verify.html.twig', [
            'form' => $form,
            'email' => $pending['email'],
            'provider' => $registration->isProvider(),
            'codeTtl' => $registration->codeTtlMinutes(),
        ]);
    }

    #[Route('/register/resend', name: 'register_resend', methods: ['POST'])]
    public function resend(Request $request): Response
    {
        if (!$this->isCsrfTokenValid(self::RESEND_CSRF_ID, $request->request->getString('_token'))) {
            $this->addFlash('danger', $this->translateException(null));

            return $this->redirectToRoute('security_register_verify');
        }

        try {
            $this->registration()->resend();
            $this->addFlash('success', 'security.register.code_sent');
        } catch (AppException $exception) {
            $this->addFlash('danger', $this->translateException($exception));
        }

        return $this->redirectToRoute('security_register_verify');
    }

    private function registration(): RegistrationManager
    {
        return $this->get(RegistrationManager::class);
    }

    private function translateException(?AppException $exception): string
    {
        return $this->get(ExceptionTranslator::class)->translate($exception);
    }
}