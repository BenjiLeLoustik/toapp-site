<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\User;
use App\Mailer\AppMailer;
use App\Notification\NotificationManager;
use App\Repository\UserRepository;
use App\Shared\Exception\BadRequestException;
use App\Website\WebsiteContext;
use NeoPHP\Component\Mailer\Mime\Email;
use NeoPHP\Component\Session\SessionManagerInterface;
use NeoPHP\Component\View\ViewManagerInterface;
use NeoPHP\Package\Security\Hasher\UserPasswordHasher;
use NeoPHP\Package\Translation\TranslationManagerInterface;

class EmailChangeManager
{
    private const MAX_ATTEMPTS = 5;

    private const SEND_DELAY = 60;

    private const SESSION_KEY = '_email_change';

    public function __construct(
        private UserRepository $users,
        private RegistrationManager $registration,
        private UserPasswordHasher $hasher,
        private SessionManagerInterface $session,
        private AppMailer $mailer,
        private ViewManagerInterface $view,
        private TranslationManagerInterface $translator,
        private WebsiteContext $website,
        private NotificationManager $notifications,
    ) {
    }

    public function start(User $user, string $password, string $email): void
    {
        $email = mb_strtolower(trim($email));

        if (!$this->hasher->isPasswordValid($user, $password)) {
            throw new BadRequestException('settings.wrong_password');
        }

        if ($this->registration->isEmailTaken($email)) {
            throw new BadRequestException('register.email_taken');
        }

        $wait = ($this->session->get(self::SESSION_KEY)['sentAt'] ?? 0) + self::SEND_DELAY - time();

        if ($wait > 0) {
            throw new BadRequestException('register.resend_too_soon', ['seconds' => $wait]);
        }

        $code = VerificationCode::generate(RegistrationManager::CODE_LENGTH);
        $now = time();
        $this->session->set(self::SESSION_KEY, [
            'user' => $user->getId(),
            'email' => $email,
            'code' => password_hash($code, PASSWORD_DEFAULT),
            'expiresAt' => $now + RegistrationManager::CODE_TTL,
            'sentAt' => $now,
            'attempts' => 0,
        ]);
        $this->send($user, $email, $code);
    }

    public function pending(User $user): ?string
    {
        $pending = $this->session->get(self::SESSION_KEY);

        return is_array($pending) && $pending['user'] === $user->getId() ? $pending['email'] : null;
    }

    public function verify(User $user, string $code): void
    {
        $pending = $this->session->get(self::SESSION_KEY);

        if (!is_array($pending) || $pending['user'] !== $user->getId() || time() > $pending['expiresAt']) {
            throw new BadRequestException('register.code_expired');
        }

        if ($pending['attempts'] >= self::MAX_ATTEMPTS) {
            throw new BadRequestException('register.too_many_attempts');
        }

        if (!password_verify(VerificationCode::normalize($code), $pending['code'])) {
            $pending['attempts']++;
            $this->session->set(self::SESSION_KEY, $pending);

            throw new BadRequestException('register.code_invalid');
        }

        if ($this->registration->isEmailTaken($pending['email'])) {
            throw new BadRequestException('register.email_taken');
        }

        $previous = (string) $user->getEmail();
        $this->users->save($user->setEmail($pending['email']), true);
        $this->session->remove(self::SESSION_KEY);
        $this->notifications->emailChanged($user, $previous);
    }

    public function discard(): void
    {
        $this->session->remove(self::SESSION_KEY);
    }

    private function send(User $user, string $email, string $code): void
    {
        $parameters = [
            'firstName' => $user->getFirstName(),
            'code' => $code,
            'minutes' => $this->registration->codeTtlMinutes(),
        ];

        $this->mailer->send(
            (new Email())
                ->to($email)
                ->subject($this->translator->translate('email.email_change.subject', ['site' => $this->website->name()]))
                ->html($this->view->render('emails/account/email_change.html.twig', $parameters))
                ->text($this->translator->translate('email.register.preheader', ['code' => $code, 'minutes' => $parameters['minutes']]))
        );
    }
}
