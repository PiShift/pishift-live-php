<?php

declare(strict_types=1);

namespace PiShift\Live\Data;

/** A page of calls. */
final class CallPage extends Data
{
    /** @param list<Call> $calls */
    public function __construct(
        public readonly array $calls,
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
            self::list($a, 'data', Call::fromArray(...)),
            self::int($meta, 'current_page', 1), self::int($meta, 'per_page'), self::int($meta, 'total'), self::int($meta, 'last_page', 1),
        );
    }
}
