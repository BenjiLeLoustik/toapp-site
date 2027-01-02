<?php

declare(strict_types=1);

namespace App\Help;

use App\Entity\HelpArticle;
use App\Helper\StringHelper;
use App\Repository\HelpArticleRepository;
use App\Repository\HelpSearchRepository;

class HelpSearcher
{
    public const MAX_LENGTH = 100;

    private const MINIMUM_WORD = 3;

    private const LIMIT = 20;

    private const TITLE = 6;

    private const EXCERPT = 3;

    private const CONTENT = 1;

    private const PRIVATE = '/@|\d{5,}/';

    public function __construct(
        private HelpArticleRepository $articles,
        private HelpSearchRepository $searches,
    ) {
    }

    public function search(string $query, bool $record): array
    {
        $words = $this->words($query);
        $scores = [];
        $found = [];

        foreach ($words === [] ? [] : $this->articles->findVisible() as $article) {
            $score = $this->score($article, $words);

            if ($score > 0) {
                $found[] = $article;
                $scores[] = $score;
            }
        }

        arsort($scores);
        $results = array_map(static fn (int $index): HelpArticle => $found[$index], array_slice(array_keys($scores), 0, self::LIMIT));
        $term = mb_substr(mb_strtolower((string) preg_replace('/\s+/u', ' ', trim($query))), 0, self::MAX_LENGTH);

        if ($record && $words !== [] && preg_match(self::PRIVATE, $term) !== 1) {
            $this->searches->record($term, count($found));
        }

        return $results;
    }

    private function score(HelpArticle $article, array $words): int
    {
        $translation = $article->translate();

        if ($translation === null) {
            return 0;
        }

        $texts = [
            self::TITLE => $this->normalize($translation->getTitle() . ' ' . $article->getCategory()?->translate()?->getName()),
            self::EXCERPT => $this->normalize((string) $translation->getExcerpt()),
            self::CONTENT => $this->normalize($translation->getContent()),
        ];
        $score = 0;
        $matched = 0;

        foreach ($words as $word) {
            $points = array_sum(array_keys(array_filter($texts, static fn (string $text): bool => str_contains($text, $word))));
            $score += $points;
            $matched += $points > 0 ? 1 : 0;
        }

        return $matched * 2 >= count($words) ? $score * $matched : 0;
    }

    private function words(string $query): array
    {
        $words = preg_split('/[^\p{L}\p{N}]+/u', $this->normalize($query), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $long = array_filter($words, static fn (string $word): bool => mb_strlen($word) >= self::MINIMUM_WORD);

        return array_values(array_unique(array_map(
            static fn (string $word): string => mb_strlen($word) > self::MINIMUM_WORD ? rtrim($word, 'sx') : $word,
            $long,
        )));
    }

    private function normalize(string $text): string
    {
        return mb_strtolower(StringHelper::toAscii($text));
    }
}
