<?php

declare(strict_types=1);

namespace App\Contact;

use App\Contact\Enum\ContactEntryType;
use App\Dashboard\Task\AutomaticTasks;
use App\Entity\ContactEntry;
use App\Entity\ContactMessage;
use App\Entity\ContactSubject;
use App\Entity\User;
use App\Notification\NotificationManager;
use App\Repository\ContactMessageRepository;
use App\Repository\ContactSubjectRepository;
use App\Shared\Exception\BadRequestException;
use App\Shared\Exception\NotFoundException;
use App\Shared\Exception\RuntimeException;
use DateTimeImmutable;
use NeoPHP\Component\Container\Attribute\Autowire;

class ContactManager
{
    private const DAILY_LIMIT = 5;

    public function __construct(
        private ContactMessageRepository $messages,
        private ContactSubjectRepository $subjects,
        private ContactSettingsManager $settings,
        private NotificationManager $notifications,
        #[Autowire(config: 'framework.app.secret')]
        private string $secret,
        private AutomaticTasks $automaticTasks,
    ) {
    }

    public function get(int $id): ContactMessage
    {
        return $this->messages->find($id) ?? throw new NotFoundException('contact.not_found');
    }

    public function submit(array $data, ?User $user, ?string $ip): void
    {
        $hash = $ip === null ? null : hash_hmac('sha256', $ip, $this->secret);

        if ($hash !== null && $this->messages->countSince($hash, new DateTimeImmutable('-1 day')) >= self::DAILY_LIMIT) {
            throw new BadRequestException('contact.too_many');
        }

        $subject = $this->subject($data);
        $message = (new ContactMessage())
            ->setUser($user)
            ->setName($user === null ? (string) $data['name'] : ($user->getFullName() ?: (string) $user->getEmail()))
            ->setEmail((string) ($user?->getEmail() ?? $data['email']))
            ->setSubject($subject)
            ->setSubjectDetail($subject?->isNeedsDetail() ? ($data['detail'] ?? null) : null)
            ->setMessage((string) $data['message'])
            ->setSourceHash($hash);

        $this->messages->save($message, true);
        $this->notifications->contactReceived($message);
        $this->automaticTasks->contact($message);
        $this->replyAutomatically($message);
    }

    public function lacksDetail(array $data): bool
    {
        return trim((string) ($data['detail'] ?? '')) === '' && $this->subject($data)?->isNeedsDetail() === true;
    }

    public function write(ContactMessage $message, array $data, ?User $author): void
    {
        $type = ContactEntryType::from((string) $data['type']);

        if (!in_array($type, ContactEntryType::WRITABLE, true)) {
            throw new BadRequestException('contact.invalid_type');
        }

        $content = (string) $data['content'];
        $sent = $type === ContactEntryType::Note || $this->notifications->contactReply($message, $content);

        $this->record($message->start(), $type, $author, $content, $sent);

        if ($sent && ($data['close'] ?? false) && !$message->isClosed()) {
            $this->record($message->close(), ContactEntryType::Closed, $author);
        }

        $this->messages->save($message, true);

        if (!$sent) {
            throw new RuntimeException('contact.not_sent');
        }
    }

    public function close(ContactMessage $message, ?User $author): void
    {
        if ($message->isClosed()) {
            throw new BadRequestException('contact.already_closed');
        }

        $this->record($message->close(), ContactEntryType::Closed, $author);
        $this->messages->save($message, true);
    }

    public function reopen(ContactMessage $message, ?User $author): void
    {
        if (!$message->isClosed()) {
            throw new BadRequestException('contact.already_open');
        }

        $this->record($message->reopen(), ContactEntryType::Reopened, $author);
        $this->messages->save($message, true);
    }

    public function delete(ContactMessage $message): void
    {
        $this->messages->delete($message, true);
    }

    private function replyAutomatically(ContactMessage $message): void
    {
        if (!$this->settings->repliesAutomaticallyTo($message->getEmail()) || $this->messages->hasAutoReplySince($message->getEmail(), new DateTimeImmutable('-1 day'))) {
            return;
        }

        $texts = $this->settings->replyTexts();
        $sent = $this->notifications->contactAutoReply($message, $texts['subject'], $texts['message']);

        $this->record($message, ContactEntryType::AutoReply, null, $texts['message'], $sent);
        $this->messages->save($message, true);
    }

    private function subject(array $data): ?ContactSubject
    {
        return isset($data['topic'])
            ? $this->subjects->findOneBy(['id' => (int) $data['topic'], 'enabled' => true])
            : null;
    }

    private function record(ContactMessage $message, ContactEntryType $type, ?User $author, string $content = '', bool $sent = true): void
    {
        $message->addEntry(
            (new ContactEntry())
                ->setType($type)
                ->setAuthor($author)
                ->setContent($content)
                ->setSent($sent)
        );
    }
}
