<?php

declare(strict_types=1);

namespace PiShift\Live\Data;

/**
 * A live and, for the person who started or joined it, what their app needs
 * to connect: the host publishes, anyone else watches.
 */
final class LiveJoin extends Data
{
    public function __construct(
        public readonly Live $live,
        public readonly ?Token $join,
    ) {}

    /** @return array{token: string, url: string}|null what the app needs to join */
    public function forClient(): ?array
    {
        return $this->join?->forClient();
    }

    /** @param array<string, mixed> $a the whole response */
    public static function fromArray(array $a): self
    {
        $join = self::arr($a, 'join');

        return new self(
            Live::fromArray(self::arr($a, 'data')),
            $join === [] ? null : Token::fromArray([...$join, 'service' => 'live_streaming']),
        );
    }
}
