<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\User;
use App\Mailer\AppMailer;
use App\Repository\UserRepository;
use App\Shared\Exception\BadRequestException;
use App\Website\WebsiteContext;
use NeoPHP\Component\Mailer\Mime\Email;
use NeoPHP\Component\Session\SessionManagerInterface;
use NeoPHP\Component\View\ViewManagerInterface;
use NeoPHP\Package\Security\Hasher\UserPasswordHasher;
use NeoPHP\Package\Translation\TranslationManagerInterface;

class RegistrationManager
{
    public const CODE_LENGTH = 6;

    public const CODE_TTL = 900;

    private const MAX_ATTEMPTS = 5;

    private const RESEND_DELAY = 60;

    private const SESSION_KEY = '_registration';

    public function __construct(
        private UserRepository $users,
        private UserPasswordHasher $hasher,
        private SessionManagerInterface $session,
        private AppMailer $mailer,
        private ViewManagerInterface $view,
        private TranslationManagerInterface $translator,
        private WebsiteContext $website,
    ) {
    }

    public function isEmailTaken(string $email): bool
    {
        return $this->users->findOneBy(['email' => self::normalizeEmail($email)]) !== null;
    }

    public function start(array $data, bool $provider = false): void
    {
        $email = self::normalizeEmail($data['email']);

        $this->sendCode([
            'email' => $email,
            'firstName' => trim($data['firstName']),
            'lastName' => trim($data['lastName']),
            'password' => $this->hasher->hashPassword((new User())->setEmail($email), $data['password']),
            'provider' => $provider,
        ]);
    }

    public function isProvider(): bool
    {
        return (bool) ($this->pending()['provider'] ?? false);
    }

    public function pending(): ?array
    {
        $pending = $this->session->get(self::SESSION_KEY);

        return is_array($pending) ? $pending : null;
    }

    public function values(): array
    {
        return array_intersect_key($this->pending() ?? [], array_flip(['email', 'firstName', 'lastName']));
    }

    public function resend(): void
    {
        $pending = $this->pending() ?? throw new BadRequestException('register.session_expired');
        $wait = $pending['sentAt'] + self::RESEND_DELAY - time();

        if ($wait > 0) {
            throw new BadRequestException('register.resend_too_soon', [
                'seconds' => $wait,
            ]);
        }

        $this->sendCode($pending);
    }

    public function verify(string $code): User
    {
        $pending = $this->pending() ?? throw new BadRequestException('register.session_expired');

        if (time() > $pending['expiresAt']) {
            throw new BadRequestException('register.code_expired');
        }

        if ($pending['attempts'] >= self::MAX_ATTEMPTS) {
            throw new BadRequestException('register.too_many_attempts');
        }

        if (!password_verify(VerificationCode::normalize($code), $pending['code'])) {
            $pending['attempts']++;
            $this->session->set(self::SESSION_KEY, $pending);

            throw new BadRequestException($pending['attempts'] >= self::MAX_ATTEMPTS ? 'register.too_many_attempts' : 'register.code_invalid');
        }

        if ($this->isEmailTaken($pending['email'])) {
            $this->session->remove(self::SESSION_KEY);

            throw new BadRequestException('register.email_taken');
        }

        $user = (new User())
            ->setEmail($pending['email'])
            ->setFirstName($pending['firstName'])
            ->setLastName($pending['lastName'])
            ->setPassword($pending['password'])
            ->setRoles(($pending['provider'] ?? false) ? [User::ROLE_PROVIDER] : [])
            ->acceptTerms();

        $this->users->save($user, true);
        $this->session->remove(self::SESSION_KEY);

        return $user;
    }

    public function codeTtlMinutes(): int
    {
        return intdiv(self::CODE_TTL, 60);
    }

    private function sendCode(array $pending): void
    {
        $code = VerificationCode::generate(self::CODE_LENGTH);
        $now = time();

        $this->session->set(self::SESSION_KEY, [
            ...$pending,
            'code' => password_hash($code, PASSWORD_DEFAULT),
            'expiresAt' => $now + self::CODE_TTL,
            'sentAt' => $now,
            'attempts' => 0,
        ]);

        $parameters = [
            'firstName' => $pending['firstName'],
            'code' => $code,
            'minutes' => $this->codeTtlMinutes(),
        ];

        $email = (new Email())
            ->to($pending['email'])
            ->subject($this->translator->translate('email.register.subject', ['site' => $this->website->name()]))
            ->html($this->view->render('emails/register/code.html.twig', $parameters))
            ->text($this->translator->translate('email.register.preheader', ['code' => $code, 'minutes' => $parameters['minutes']]));

        $this->mailer->send($email);
    }

    private static function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }
}