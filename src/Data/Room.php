<?php

declare(strict_types=1);

namespace PiShift\Live\Data;

use DateTimeImmutable;

/** A live room. */
final class Room extends Data
{
    public function __construct(
        public readonly string $name,
        public readonly ?string $sid,
        public readonly int $participants,
        public readonly int $publishers,
        public readonly int $maxParticipants,
        public readonly string $metadata,
        public readonly bool $recording,
        public readonly ?DateTimeImmutable $createdAt,
    ) {}

    /** @param array<string, mixed> $a */
    public static function fromArray(array $a): self
    {
        return new self(
            self::str($a, 'name'), self::nstr($a, 'sid'), self::int($a, 'participants'), self::int($a, 'publishers'),
            self::int($a, 'max_participants'), self::str($a, 'metadata'), self::bool($a, 'recording'), self::date($a, 'created_at'),
        );
    }
}
