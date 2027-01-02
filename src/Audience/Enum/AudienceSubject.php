<?php

declare(strict_types=1);

namespace App\Audience\Enum;

enum AudienceSubject: string
{
    case Event = 'event';
    case Establishment = 'establishment';
    case Provider = 'provider';
    case Profile = 'profile';
    case HelpArticle = 'help_article';

    public const SHARED = 'event|establishment|provider|profile';
}
