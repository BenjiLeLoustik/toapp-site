<?php

namespace App\Helper\View;

use App\Helper\DateHelper;
use DateTimeInterface;
use NeoPHP\Component\View\Contract\ViewFilterInterface;
use NeoPHP\Package\Translation\TranslationManagerInterface;

class TimeAgoViewHelper implements ViewFilterInterface
{
    private const DOMAIN = 'datetime';

    public function __construct(
        private TranslationManagerInterface $translator,
    ) {
    }

    public function getName(): string
    {
        return 'time_ago';
    }

    public function __invoke(DateTimeInterface|string|int|null $date, ?string $locale = null): string
    {
        $diff = DateHelper::diff($date);

        if ($diff === null) {
            return '';
        }

        if ($diff['unit'] === 'second' && $diff['count'] < 45) {
            return $this->translator->translate('relative.now', [], self::DOMAIN, $locale);
        }

        $key = sprintf(
            'relative.%s.%s',
            $diff['future'] ? 'future' : 'past',
            $diff['unit']
        );

        return $this->translator->translate($key, [
            'count' => $diff['count']
        ], self::DOMAIN, $locale);
    }
}