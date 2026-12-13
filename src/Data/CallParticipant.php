<?php

declare(strict_types=1);

namespace PiShift\Live\Data;

use DateTimeImmutable;

/** Someone in a call: the caller or a callee, and where they are in it. */
final class CallParticipant extends Data
{
    /** @param  string  $status  ringing, accepted, declined, busy, missed, cancelled or left */
    public function __construct(
        public readonly string $identity,
        public readonly ?string $name,
        public readonly bool $isCaller,
        public readonly string $status,
        public readonly ?DateTimeImmutable $respondedAt,
        public readonly ?DateTimeImmutable $joinedAt,
        public readonly ?DateTimeImmutable $leftAt,
    ) {}

    /** @param array<string, mixed> $a */
    public static function fromArray(array $a): self
    {
        return new self(
            self::str($a, 'identity'), self::nstr($a, 'name'), self::bool($a, 'is_caller'), self::str($a, 'status'),
            self::date($a, 'responded_at'), self::date($a, 'joined_at'), self::date($a, 'left_at'),
        );
    }
}
