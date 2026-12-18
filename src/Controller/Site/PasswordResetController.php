<?php

declare(strict_types=1);

namespace App\Controller\Site;

use App\Controller\BaseController;
use App\Form\PasswordRequestForm;
use App\Form\PasswordResetForm;
use App\Security\PasswordResetManager;
use App\Shared\Exception\BadRequestException;
use App\Shared\Translation\ExceptionTranslator;
use NeoPHP\Component\Form\Model\FormError;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;

#[Route('/', name: 'security_password_')]
class PasswordResetController extends BaseController
{
    private const TOKEN_PATTERN = '[A-Za-z0-9_-]+\.\d+\.[a-f0-9]{64}';

    #[Route('/forgot-password', name: 'request', methods: ['GET', 'POST'])]
    public function request(Request $request): Response
    {
        $form = $this->createForm(PasswordRequestForm::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $this->passwords()->request((string) $form->getData()['email'], $request->getClientIp());
                $this->addFlash('success', 'security.password.sent');

                return $this->redirectToRoute('security_password_request');
            } catch (BadRequestException $exception) {
                $form->addError(new FormError($this->errorMessage($exception)));
            }
        }

        return $this->renderPage('security/password_request.html.twig', ['form' => $form]);
    }

    #[Route('/reset-password/{token}', name: 'reset', methods: ['GET', 'POST'], requirements: ['token' => self::TOKEN_PATTERN])]
    public function reset(Request $request, string $token): Response
    {
        try {
            $this->passwords()->user($token);
            $form = $this->createForm(PasswordResetForm::class);
            $form->handleRequest($request);

            if ($form->isSubmitted() && $form->isValid()) {
                $this->passwords()->reset($token, (string) $form->getData()['password']);
                $this->addFlash('success', 'security.password.saved');

                return $this->redirectToRoute('security_login');
            }
        } catch (BadRequestException $exception) {
            $this->addFlash('danger', $this->errorMessage($exception));

            return $this->redirectToRoute('security_password_request');
        }

        return $this->renderPage('security/password_reset.html.twig', ['form' => $form], 200, [
            'Referrer-Policy' => 'no-referrer',
        ]);
    }

    private function passwords(): PasswordResetManager
    {
        return $this->get(PasswordResetManager::class);
    }

    private function errorMessage(BadRequestException $exception): string
    {
        return $this->get(ExceptionTranslator::class)->translate($exception);
    }
}
