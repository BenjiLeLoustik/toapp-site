<?php

declare(strict_types=1);

namespace App\Controller\Site;

use App\Controller\BaseController;
use App\Entity\User;
use App\Form\Settings\ConfirmPasswordForm;
use App\Form\Settings\TwoFactorForm;
use App\Security\TwoFactorEnrollment;
use App\Shared\Exception\BadRequestException;
use App\Shared\Translation\ExceptionTranslator;
use NeoPHP\Component\Form\Model\FormError;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;
use NeoPHP\Package\Security\TwoFactor\TwoFactorManager;

#[Route('/', name: '')]
#[IsGranted('IS_AUTHENTICATED')]
class TwoFactorController extends BaseController
{
    #[Route('/2fa', name: 'security_two_factor', methods: ['GET', 'POST'])]
    public function check(Request $request): Response
    {
        if (!$this->get(TwoFactorManager::class)->isPending($request)) {
            return $this->redirectToRoute('home_index');
        }

        $form = $this->createForm(TwoFactorForm::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            if ($this->enrollment()->verify($this->getUser(), (string) $form->getData()['code'])) {
                return $this->redirectToRoute('home_index');
            }

            $form->get('code')->addError(new FormError($this->errorMessage(new BadRequestException('two_factor.code_invalid'))));
        }

        return $this->renderPage('security/two_factor.html.twig', ['form' => $form]);
    }

    #[Route('/settings/two-factor', name: 'settings_two_factor', methods: ['GET', 'POST'])]
    public function settings(Request $request): Response
    {
        $user = $this->getUser();

        if (!$user->isAdmin() && !$user->hasTwoFactor()) {
            return $this->redirectToRoute('settings_security');
        }

        return $user->hasTwoFactor() ? $this->disable($request, $user) : $this->enable($request, $user);
    }

    private function enable(Request $request, User $user): Response
    {
        $form = $this->createForm(TwoFactorForm::class);
        $form->handleRequest($request);
        $codes = [];

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $codes = $this->enrollment()->enable($user, (string) $form->getData()['code']);
            } catch (BadRequestException $exception) {
                $form->get('code')->addError(new FormError($this->errorMessage($exception)));
            }
        }

        return $this->renderPage('settings/two_factor.html.twig', [
            'form' => $form,
            'codes' => $codes,
            'enabled' => false,
            'uri' => $codes === [] ? $this->enrollment()->uri($user) : null,
            'secret' => $codes === [] ? $this->enrollment()->secret() : null,
        ], 200, ['Cache-Control' => 'no-store']);
    }

    private function disable(Request $request, User $user): Response
    {
        $form = $this->createForm(ConfirmPasswordForm::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $this->enrollment()->disable($user, (string) $form->getData()['currentPassword']);
                $this->addFlash('success', 'settings.two_factor.disabled');

                return $this->redirectToRoute('settings_security');
            } catch (BadRequestException $exception) {
                $form->get('currentPassword')->addError(new FormError($this->errorMessage($exception)));
            }
        }

        return $this->renderPage('settings/two_factor.html.twig', [
            'form' => $form,
            'codes' => [],
            'enabled' => true,
        ]);
    }

    private function enrollment(): TwoFactorEnrollment
    {
        return $this->get(TwoFactorEnrollment::class);
    }

    private function errorMessage(BadRequestException $exception): string
    {
        return $this->get(ExceptionTranslator::class)->translate($exception);
    }
}
