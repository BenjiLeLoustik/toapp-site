<?php

declare(strict_types=1);

namespace App\Newsletter\Enum;

enum NewsletterStatus: string
{
    case Draft = 'draft';
    case Sending = 'sending';
    case Sent = 'sent';
}
