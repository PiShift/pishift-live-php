<?php

declare(strict_types=1);

namespace PiShift\Live\Data;

use DateTimeImmutable;

/** A voice or video call between people of one project. */
final class Call extends Data
{
    public const RINGING = 'ringing';

    public const ACCEPTED = 'accepted';

    public const ENDED = 'ended';

    public const DECLINED = 'declined';

    public const BUSY = 'busy';

    public const MISSED = 'missed';

    public const CANCELLED = 'cancelled';

    public const FAILED = 'failed';

    /**
     * @param  string  $state  ringing, accepted (talking), or a final state: ended, declined, busy, missed, cancelled, failed
     * @param  array<string, mixed>  $metadata
     * @param  list<CallParticipant>  $participants  the caller first
     * @param  list<CallEvent>|null  $events  only from calls->get()
     */
    public function __construct(
        public readonly string $id,
        public readonly string $state,
        public readonly ?string $endReason,
        public readonly bool $video,
        public readonly string $room,
        public readonly string $caller,
        public readonly ?string $answeredBy,
        public readonly array $metadata,
        public readonly int $ringTimeoutSeconds,
        public readonly ?DateTimeImmutable $ringExpiresAt,
        public readonly int $seq,
        public readonly array $participants,
        public readonly ?array $events,
        public readonly ?DateTimeImmutable $createdAt,
        public readonly ?DateTimeImmutable $acceptedAt,
        public readonly ?DateTimeImmutable $endedAt,
    ) {}

    /** Ringing or talking: not over yet. */
    public function isLive(): bool
    {
        return $this->state === self::RINGING || $this->state === self::ACCEPTED;
    }

    public function participant(string $identity): ?CallParticipant
    {
        foreach ($this->participants as $participant) {
            if ($participant->identity === $identity) {
                return $participant;
            }
        }

        return null;
    }

    /** @return list<CallParticipant> */
    public function callees(): array
    {
        return array_values(array_filter($this->participants, fn (CallParticipant $p) => ! $p->isCaller));
    }

    /** @param array<string, mixed> $a */
    public static function fromArray(array $a): self
    {
        return new self(
            self::str($a, 'id'), self::str($a, 'state'), self::nstr($a, 'end_reason'), self::bool($a, 'video'),
            self::str($a, 'room'), self::str($a, 'caller'), self::nstr($a, 'answered_by'), self::arr($a, 'metadata'),
            self::int($a, 'ring_timeout_seconds'), self::date($a, 'ring_expires_at'), self::int($a, 'seq'),
            self::list($a, 'participants', CallParticipant::fromArray(...)),
            is_array($a['events'] ?? null) ? self::list($a, 'events', CallEvent::fromArray(...)) : null,
            self::date($a, 'created_at'), self::date($a, 'accepted_at'), self::date($a, 'ended_at'),
        );
    }
}
