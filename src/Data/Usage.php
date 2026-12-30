<?php

declare(strict_types=1);

namespace PiShift\Live\Data;

/** Usage over a range of UTC days. */
final class Usage extends Data
{
    /**
     * @param  list<array{date: string, participant_minutes: float, video_participant_minutes: float, peak_participants: int, rooms: int}>  $days
     * @param  list<array{service: string, label: string, participant_minutes: float, video_participant_minutes: float, peak_participants: int, rooms: int}>  $services
     * @param  list<array{room: string, service: string, participant_minutes: float, video_participant_minutes: float, peak_participants: int, days: int}>  $rooms
     * @param  float  $agentMinutes  minutes voice agents spent in rooms; not part of $participantMinutes
     */
    public function __construct(
        public readonly string $from,
        public readonly string $to,
        public readonly float $participantMinutes,
        public readonly float $videoParticipantMinutes,
        public readonly int $peakParticipants,
        public readonly int $roomCount,
        public readonly array $days,
        public readonly array $services,
        public readonly array $rooms,
        public readonly float $agentMinutes = 0.0,
    ) {}

    /** Participant-minutes of one service in the range. */
    public function minutesFor(string $service): float
    {
        foreach ($this->services as $s) {
            if ($s['service'] === $service) {
                return (float) $s['participant_minutes'];
            }
        }

        return 0.0;
    }

    /** @param array<string, mixed> $a */
    public static function fromArray(array $a): self
    {
        $totals = self::arr($a, 'totals');

        return new self(
            self::str($a, 'from'), self::str($a, 'to'),
            self::float($totals, 'participant_minutes'), self::float($totals, 'video_participant_minutes'),
            self::int($totals, 'peak_participants'), self::int($totals, 'rooms'),
            array_values(self::arr($a, 'days')), array_values(self::arr($a, 'services')), array_values(self::arr($a, 'rooms')),
            self::float($totals, 'agent_minutes'),
        );
    }
}
