<?php

declare(strict_types=1);

namespace PiShift\Live\Data;

use DateTimeImmutable;

/** A scheduled meeting or class in its own room, with an optional passcode and lobby. */
final class Meeting extends Data
{
    public const SCHEDULED = 'scheduled';

    public const LIVE = 'live';

    public const ENDED = 'ended';

    public const CANCELLED = 'cancelled';

    /**
     * @param  string  $room  the meeting's room, meeting_{id}
     * @param  string  $state  scheduled, live (someone connected), ended or cancelled
     * @param  string|null  $endReason  ended, room_closed, time_up, nobody_came or cancelled
     * @param  string  $host  the host's identity
     * @param  DateTimeImmutable|null  $joinOpensAt  people other than the host may join from here
     * @param  DateTimeImmutable|null  $joinClosesAt  nobody may join after this; the meeting ends
     * @param  string  $screenShare  everyone or host
     * @param  array<string, mixed>|null  $metadata  your own data, as sent
     * @param  int  $participants  connected now, not counting the lobby
     */
    public function __construct(
        public readonly string $id,
        public readonly string $room,
        public readonly ?string $title,
        public readonly string $state,
        public readonly ?string $endReason,
        public readonly string $host,
        public readonly ?string $hostName,
        public readonly ?DateTimeImmutable $startsAt,
        public readonly int $durationMinutes,
        public readonly ?DateTimeImmutable $joinOpensAt,
        public readonly ?DateTimeImmutable $joinClosesAt,
        public readonly bool $hasPasscode,
        public readonly bool $lobby,
        public readonly string $screenShare,
        public readonly ?array $metadata,
        public readonly int $participants,
        public readonly int $peakParticipants,
        public readonly int $durationSeconds,
        public readonly ?DateTimeImmutable $createdAt,
        public readonly ?DateTimeImmutable $startedAt,
        public readonly ?DateTimeImmutable $endedAt,
    ) {}

    /** Scheduled or live: not over yet. */
    public function isOpen(): bool
    {
        return $this->state === self::SCHEDULED || $this->state === self::LIVE;
    }

    /** @param array<string, mixed> $a */
    public static function fromArray(array $a): self
    {
        $host = self::arr($a, 'host');

        return new self(
            self::str($a, 'id'), self::str($a, 'room'), self::nstr($a, 'title'), self::str($a, 'state'), self::nstr($a, 'end_reason'),
            self::str($host, 'identity'), self::nstr($host, 'name'), self::date($a, 'starts_at'), self::int($a, 'duration_minutes'),
            self::date($a, 'join_opens_at'), self::date($a, 'join_closes_at'), self::bool($a, 'has_passcode'), self::bool($a, 'lobby'),
            self::str($a, 'screen_share', 'everyone'), self::narr($a, 'metadata'), self::int($a, 'participants'),
            self::int($a, 'peak_participants'), self::int($a, 'duration_seconds'),
            self::date($a, 'created_at'), self::date($a, 'started_at'), self::date($a, 'ended_at'),
        );
    }
}
