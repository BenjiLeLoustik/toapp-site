<?php

declare(strict_types=1);

namespace App\Controller\Site;

use App\Controller\BaseController;
use App\Form\Profile\ProfileForm;
use App\Form\Settings\DisplayForm;
use App\Form\Settings\NotificationsForm;
use App\Form\Settings\PasswordForm;
use App\Profile\ProfileManager;
use App\Pwa\PushDevices;
use App\Settings\SettingsManager;
use App\Shared\Exception\BadRequestException;
use App\Shared\Translation\ExceptionTranslator;
use App\User\UserLocation;
use NeoPHP\Component\Form\Model\FormError;
use NeoPHP\Component\Http\Request\Request;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Component\Routing\Attribute\Route;
use NeoPHP\Package\Security\Attribute\IsGranted;

#[Route('/settings', name: 'settings_')]
#[IsGranted('IS_AUTHENTICATED')]
class SettingsController extends BaseController
{
    #[Route('', name: 'index', methods: ['GET', 'POST'])]
    public function index(Request $request): Response
    {
        $user = $this->getUser();
        $profiles = $this->get(ProfileManager::class);
        $form = $this->createForm(ProfileForm::class, $profiles->settings($user));
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            try {
                $profiles->update($user, $form->getData(), $form->get('avatar')->getData(), $form->get('banner')->getData());
                $this->addFlash('success', 'settings.saved');
            } catch (BadRequestException $exception) {
                $this->addFlash('danger', $this->errorMessage($exception));
            }

            return $this->redirectToRoute('settings_index');
        }

        return $this->renderPage('settings/index.html.twig', [
            'user' => $user,
            'form' => $form,
            'locality' => $this->get(UserLocation::class)->find($form->get('locality')->getData()),
        ]);
    }

    #[Route('/display', name: 'display', methods: ['GET', 'POST'])]
    public function display(Request $request): Response
    {
        $user = $this->getUser();
        $form = $this->createForm(DisplayForm::class, $this->settings()->display($user));
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->settings()->updateDisplay($user, $form->getData());
            $this->addFlash('success', 'settings.saved');

            return $this->redirectToRoute('settings_display');
        }

        return $this->renderPage('settings/display.html.twig', [
            'form' => $form,
            'examples' => $this->settings()->displayExamples(),
            'symbols' => $this->settings()->currencySymbols(),
        ]);
    }

    #[Route('/notifications', name: 'notifications', methods: ['GET', 'POST'])]
    public function notifications(Request $request): Response
    {
        $user = $this->getUser();
        $form = $this->createForm(NotificationsForm::class, $this->settings()->notifications($user));
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->settings()->updateNotifications($user, $form->getData());
            $this->addFlash('success', 'settings.saved');

            return $this->redirectToRoute('settings_notifications');
        }

        return $this->renderPage('settings/notifications.html.twig', [
            'pushKey' => $this->get(PushDevices::class)->publicKey(),
            'form' => $form,
        ]);
    }

    #[Route('/security', name: 'security', methods: ['GET', 'POST'])]
    public function security(Request $request): Response
    {
        $user = $this->getUser();
        $form = $this->createForm(PasswordForm::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();

            try {
                $this->settings()->updatePassword($user, $data['currentPassword'], $data['password']);
                $this->loginUser($user);
                $this->addFlash('success', 'settings.security.saved');

                return $this->redirectToRoute('settings_security');
            } catch (BadRequestException $exception) {
                $form->get('currentPassword')->addError(new FormError($this->errorMessage($exception)));
            }
        }

        return $this->renderPage('settings/security.html.twig', [
            'user' => $user,
            'form' => $form,
        ]);
    }

    private function settings(): SettingsManager
    {
        return $this->get(SettingsManager::class);
    }

    private function errorMessage(BadRequestException $exception): string
    {
        return $this->get(ExceptionTranslator::class)->translate($exception);
    }
}
