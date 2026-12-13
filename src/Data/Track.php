<?php

declare(strict_types=1);

namespace PiShift\Live\Data;

/** Audio, video or a screen share someone is sending. */
final class Track extends Data
{
    public function __construct(
        public readonly ?string $sid,
        public readonly ?string $type,
        public readonly ?string $source,
        public readonly bool $muted,
    ) {}

    /** @param array<string, mixed> $a */
    public static function fromArray(array $a): self
    {
        return new self(self::nstr($a, 'sid'), self::nstr($a, 'type'), self::nstr($a, 'source'), self::bool($a, 'muted'));
    }
}
