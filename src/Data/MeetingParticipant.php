<?php

declare(strict_types=1);

namespace PiShift\Live\Data;

use DateTimeImmutable;

/** Someone other than the host who asked to join a meeting, and the host's decision. */
final class MeetingParticipant extends Data
{
    public const WAITING = 'waiting';

    public const ADMITTED = 'admitted';

    public const DENIED = 'denied';

    public const REMOVED = 'removed';

    /** @param  string  $status  waiting (in the lobby), admitted, denied or removed */
    public function __construct(
        public readonly string $identity,
        public readonly ?string $name,
        public readonly string $status,
        public readonly ?DateTimeImmutable $askedAt,
        public readonly ?DateTimeImmutable $decidedAt,
    ) {}

    public function isWaiting(): bool
    {
        return $this->status === self::WAITING;
    }

    /** @param array<string, mixed> $a */
    public static function fromArray(array $a): self
    {
        return new self(
            self::str($a, 'identity'), self::nstr($a, 'name'), self::str($a, 'status'), self::date($a, 'asked_at'), self::date($a, 'decided_at'),
        );
    }
}
