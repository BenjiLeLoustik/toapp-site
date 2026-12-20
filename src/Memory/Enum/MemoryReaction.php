<?php

declare(strict_types=1);

namespace App\Memory\Enum;

enum MemoryReaction: string
{
    case Party = 'party';
    case Fire = 'fire';
    case Amazed = 'amazed';
    case Moved = 'moved';
    case Thanks = 'thanks';
    case Cheers = 'cheers';

    public function emoji(): string
    {
        return match ($this) {
            self::Party => '🎉',
            self::Fire => '🔥',
            self::Amazed => '🤩',
            self::Moved => '🥹',
            self::Thanks => '🫶',
            self::Cheers => '🥂',
        };
    }

    public function label(): string
    {
        return 'memory.reactions.' . $this->value;
    }
}
