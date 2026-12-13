<?php

declare(strict_types=1);

namespace PiShift\Live\Data;

/**
 * A call and, for the person who started or answered it, what their app
 * needs to join the call's room.
 */
final class CallJoin extends Data
{
    public function __construct(
        public readonly Call $call,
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
            Call::fromArray(self::arr($a, 'data')),
            $join === [] ? null : Token::fromArray([...$join, 'service' => 'calls']),
        );
    }
}
