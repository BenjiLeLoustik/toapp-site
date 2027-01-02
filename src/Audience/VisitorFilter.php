<?php

declare(strict_types=1);

namespace App\Audience;

use NeoPHP\Component\Http\Request\Request;

class VisitorFilter
{
    private const BOT_PATTERN = '/bot|crawl|spider|slurp|preview|fetch|monitor|curl|wget|python|httpclient|headless|lighthouse/i';

    public function isHuman(Request $request): bool
    {
        $agent = (string) $request->headers->get('User-Agent', '');

        if ($agent === '' || preg_match(self::BOT_PATTERN, $agent) === 1) {
            return false;
        }

        return strtolower((string) $request->headers->get('Purpose', $request->headers->get('Sec-Purpose', ''))) !== 'prefetch';
    }
}
