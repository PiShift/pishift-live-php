<?php

declare(strict_types=1);

namespace PiShift\Live\Data;

/**
 * A meeting and what the person's app needs to connect. With the lobby on,
 * people other than the host get role "waiting" until the host admits them;
 * their permissions then change without reconnecting.
 */
final class MeetingJoin extends Data
{
    public function __construct(
        public readonly Meeting $meeting,
        public readonly Token $join,
    ) {}

    /** In the lobby: connected, but seeing and hearing nothing until admitted. */
    public function isWaiting(): bool
    {
        return $this->join->role === 'waiting';
    }

    /** @return array{token: string, url: string} what the app needs to join */
    public function forClient(): array
    {
        return $this->join->forClient();
    }

    /** @param array<string, mixed> $a the whole response */
    public static function fromArray(array $a): self
    {
        return new self(
            Meeting::fromArray(self::arr($a, 'data')),
            Token::fromArray([...self::arr($a, 'join'), 'service' => 'meetings']),
        );
    }
}
