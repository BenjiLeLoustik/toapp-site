<?php

declare(strict_types=1);

namespace App\Question;

use App\Entity\Establishment;
use App\Entity\Event;
use App\Entity\Provider;
use App\Entity\PublicQuestion;
use App\Repository\PublicQuestionRepository;
use NeoPHP\Package\Orm\Contract\EntityManagerInterface;

class PublicQuestionManager
{
    public const SUGGESTIONS = [
        'event' => ['arrival', 'parking', 'transport', 'food', 'dress', 'children', 'refund', 'accessible', 'photos', 'weather'],
        'establishment' => ['booking', 'parking', 'accessible', 'payment', 'children', 'animals', 'private', 'terrace', 'wifi', 'groups'],
        'provider' => ['notice', 'zone', 'travel', 'included', 'deposit', 'cancellation', 'equipment', 'setup', 'custom', 'insurance'],
    ];

    public function __construct(
        private PublicQuestionRepository $questions,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function list(Event|Establishment|Provider $subject): array
    {
        return $this->questions->findFor($subject);
    }

    public function data(Event|Establishment|Provider $subject): array
    {
        return [
            'questions' => array_map(static fn (PublicQuestion $question): array => [
                'question' => $question->getQuestion(),
                'answer' => $question->getAnswer(),
            ], $this->list($subject)),
        ];
    }

    public function save(Event|Establishment|Provider $subject, array $data): void
    {
        $this->entityManager->transactional(function () use ($subject, $data): void {
            foreach ($this->list($subject) as $question) {
                $this->questions->delete($question);
            }

            $position = 0;

            foreach ((array) ($data['questions'] ?? []) as $row) {
                $this->questions->save(
                    $this->attach(new PublicQuestion(), $subject)
                        ->setQuestion((string) ($row['question'] ?? ''))
                        ->setAnswer((string) ($row['answer'] ?? ''))
                        ->setPosition($position++),
                );
            }

            $this->entityManager->flush();
        });
    }

    public function copy(Event $from, Event $to): void
    {
        $this->save($to, $this->data($from));
    }

    public function shareWithSeries(Event $event): void
    {
        $this->questions->shareWithSeries($event);
    }

    private function attach(PublicQuestion $question, Event|Establishment|Provider $subject): PublicQuestion
    {
        return match (true) {
            $subject instanceof Establishment => $question->setEstablishment($subject),
            $subject instanceof Provider => $question->setProvider($subject),
            $subject->getSeries() !== null => $question->setSeries($subject->getSeries()),
            default => $question->setEvent($subject),
        };
    }
}
