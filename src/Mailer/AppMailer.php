<?php

namespace App\Mailer;

use App\Website\WebsiteContext;
use NeoPHP\Component\Mailer\MailerManagerInterface;
use NeoPHP\Component\Mailer\Message\SentMessage;
use NeoPHP\Component\Mailer\Mime\Address;
use NeoPHP\Component\Mailer\Mime\Email;

class AppMailer
{
    public function __construct(
        private MailerManagerInterface $mailer,
        private WebsiteContext $website,
        private string $sender,
    ) {
    }

    public function send(Email $email): ?SentMessage
    {
        if ($email->getFrom() === []) {
            $email->from(new Address($this->sender, $this->website->name()));
        }

        return $this->mailer->send($email);
    }
}