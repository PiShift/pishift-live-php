<?php

declare(strict_types=1);

namespace PiShift\Live\Resources;

use PiShift\Live\Data\Token;

final class Tokens extends Resource
{
    /**
     * A short-lived token for one person in one room. What they may do comes
     * only from the project's role.
     *
     * @param  array<string, mixed>|null  $metadata  any JSON object other participants can read
     * @param  int|null  $ttl  seconds the token is valid for joining (60–21600)
     * @param  string|null  $service  "rooms" (default) or "calls"
     * @param  string|null  $agent  a voice agent's key: it joins the room when this person does
     */
    public function create(
        string $room,
        string $identity,
        string $role,
        ?string $name = null,
        ?array $metadata = null,
        ?int $ttl = null,
        ?string $service = null,
        ?string $agent = null,
    ): Token {
        $body = array_filter([
            'room' => $room,
            'identity' => $identity,
            'role' => $role,
            'name' => $name,
            'metadata' => $metadata,
            'ttl' => $ttl,
            'service' => $service,
            'agent' => $agent,
        ], fn ($v) => $v !== null);

        return Token::fromArray(self::data($this->http->request('POST', '/api/v1/tokens', body: $body)));
    }
}
