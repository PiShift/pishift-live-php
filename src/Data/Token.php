<?php

declare(strict_types=1);

namespace PiShift\Live\Data;

use DateTimeImmutable;

/**
 * A participant token: give `token` and `url` to the app, nothing else. `agent`
 * is the voice agent asked for with it, if any.
 */
final class Token extends Data
{
    public function __construct(
        public readonly string $token,
        public readonly string $url,
        public readonly string $room,
        public readonly string $identity,
        public readonly string $role,
        public readonly string $service,
        public readonly ?DateTimeImmutable $expiresAt,
        public readonly ?Agent $agent = null,
    ) {}

    /** @param array<string, mixed> $a */
    public static function fromArray(array $a): self
    {
        return new self(
            self::str($a, 'token'), self::str($a, 'url'), self::str($a, 'room'), self::str($a, 'identity'),
            self::str($a, 'role'), self::str($a, 'service', 'rooms'), self::date($a, 'expires_at'),
            is_array($a['agent'] ?? null) ? Agent::fromArray($a['agent']) : null,
        );
    }

    /** @return array{token: string, url: string} what the app needs to join */
    public function forClient(): array
    {
        return ['token' => $this->token, 'url' => $this->url];
    }
}
