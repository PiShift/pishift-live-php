<?php

declare(strict_types=1);

namespace PiShift\Live\Data;

/** A page of audio rooms. */
final class AudioRoomPage extends Data
{
    /** @param list<AudioRoom> $audioRooms */
    public function __construct(
        public readonly array $audioRooms,
        public readonly int $currentPage,
        public readonly int $perPage,
        public readonly int $total,
        public readonly int $lastPage,
    ) {}

    public function hasMore(): bool
    {
        return $this->currentPage < $this->lastPage;
    }

    /** @param array<string, mixed> $a the whole response */
    public static function fromArray(array $a): self
    {
        $meta = self::arr($a, 'meta');

        return new self(
            self::list($a, 'data', AudioRoom::fromArray(...)),
            self::int($meta, 'current_page', 1), self::int($meta, 'per_page'), self::int($meta, 'total'), self::int($meta, 'last_page', 1),
        );
    }
}
