<?php

declare(strict_types=1);

namespace PiShift\Live\Data;

use DateTimeImmutable;

/** One room from start to finish; `participantSessions` only from Sessions::get(). */
final class RoomSession extends Data
{
    /**
     * @param  list<ParticipantSession>  $participantSessions
     * @param  array<string, mixed>|null  $quality  good/fair/poor/not_reported/relay_share
     */
    public function __construct(
        public readonly int $id,
        public readonly string $room,
        public readonly string $service,
        public readonly string $status,
        public readonly ?DateTimeImmutable $startedAt,
        public readonly ?DateTimeImmutable $endedAt,
        public readonly int $durationSeconds,
        public readonly bool $hadVideo,
        public readonly int $peakParticipants,
        public readonly int $participants,
        public readonly array $participantSessions = [],
        public readonly ?array $quality = null,
    ) {}

    public function isLive(): bool
    {
        return $this->status === 'live';
    }

    /** @param array<string, mixed> $a */
    public static function fromArray(array $a): self
    {
        return new self(
            self::int($a, 'id'), self::str($a, 'room'), self::str($a, 'service', 'rooms'), self::str($a, 'status'),
            self::date($a, 'started_at'), self::date($a, 'ended_at'), self::int($a, 'duration_seconds'),
            self::bool($a, 'had_video'), self::int($a, 'peak_participants'), self::int($a, 'participants'),
            self::list($a, 'participant_sessions', ParticipantSession::fromArray(...)),
            is_array($a['quality'] ?? null) ? $a['quality'] : null,
        );
    }
}
