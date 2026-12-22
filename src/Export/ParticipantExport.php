<?php

declare(strict_types=1);

namespace App\Export;

use App\Entity\Event;
use App\Repository\EventReservationRepository;
use App\Service\FormatContext;
use App\Shared\Translation\EnumTranslator;
use NeoPHP\Component\Http\Response\Response;
use NeoPHP\Package\Translation\TranslationManagerInterface;

class ParticipantExport
{
    private const COLUMNS = ['reference', 'last_name', 'first_name', 'email', 'birth_date', 'ticket', 'options', 'payment', 'status', 'booked_at', 'checked_in_at'];

    private const DATE_FORMAT = 'Y-m-d H:i';

    public function __construct(
        private EventReservationRepository $reservations,
        private CsvExporter $csv,
        private FormatContext $format,
        private TranslationManagerInterface $translator,
        private EnumTranslator $enums,
    ) {
    }

    public function response(Event $event): Response
    {
        return $this->csv->response(
            $event->getSlug(),
            array_map(fn (string $column): string => $this->translator->translate('my_event.export.' . $column), self::COLUMNS),
            $this->rows($event),
        );
    }

    private function rows(Event $event): iterable
    {
        foreach ($this->reservations->findByEvent($event) as $reservation) {
            if (!$reservation->getStatus()->holdsPlaces()) {
                continue;
            }

            foreach ($reservation->getParticipants() as $participant) {
                $options = [];

                foreach ($participant->getOptions() as $option) {
                    $options[] = $option->getName();
                }

                yield [
                    $reservation->getReference() . '-' . $participant->getId(),
                    $participant->getLastName(),
                    $participant->getFirstName(),
                    $participant->getEmail(),
                    $participant->getBirthDate()?->format('Y-m-d'),
                    $participant->getTicketName(),
                    implode(', ', $options),
                    $reservation->getTotal() > 0 ? $this->enums->translate($reservation->getPayment()) : null,
                    $this->enums->translate($reservation->getStatus()),
                    $this->format->toDisplay($reservation->getCreatedAt())?->format(self::DATE_FORMAT),
                    $this->format->toDisplay($participant->getCheckedInAt())?->format(self::DATE_FORMAT),
                ];
            }
        }
    }
}
