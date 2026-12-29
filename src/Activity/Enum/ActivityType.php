<?php

declare(strict_types=1);

namespace App\Activity\Enum;

enum ActivityType: string
{
    case Create = 'create';
    case Update = 'update';
    case Delete = 'delete';
    case Reorder = 'reorder';
    case Translate = 'translate';
    case RemoveTranslation = 'remove_translation';
    case Block = 'block';
    case Unblock = 'unblock';
    case RemoveReview = 'remove_review';
    case RemoveMemory = 'remove_memory';
    case Approve = 'approve';
    case Reject = 'reject';
    case Suspend = 'suspend';
    case Cancel = 'cancel';
    case Message = 'message';
    case Decide = 'decide';
    case Close = 'close';
    case Reopen = 'reopen';
    case Send = 'send';
    case Test = 'test';
    case Import = 'import';
    case Export = 'export';
    case Login = 'login';
    case Logout = 'logout';

    private const IGNORED_ACTIONS = ['preview', 'send', 'reset'];

    public static function fromAction(string $action): ?self
    {
        if (in_array($action, self::IGNORED_ACTIONS, true)) {
            return null;
        }

        return match ($action) {
            'locality_create' => self::Create,
            'translation_edit' => self::Translate,
            'translation_delete' => self::RemoveTranslation,
            'review_delete' => self::RemoveReview,
            'memory_post_delete', 'memory_comment_delete' => self::RemoveMemory,
            'decision', 'dismiss', 'handle' => self::Decide,
            'pack_install', 'pack_suggestion' => self::Import,
            'pack_delete' => self::Delete,
            'start', 'retry', 'invite' => self::Send,
            default => self::tryFrom($action) ?? self::Update,
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::Create, self::Unblock, self::Reopen, self::Approve => 'success',
            self::Delete, self::RemoveTranslation, self::RemoveReview, self::RemoveMemory, self::Block, self::Cancel, self::Reject, self::Suspend => 'danger',
            self::Login, self::Logout, self::Reorder, self::Test => 'neutral',
            default => 'info',
        };
    }
}
