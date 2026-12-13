<?php

declare(strict_types=1);

namespace PiShift\Live\Data;

use DateTimeImmutable;

/** A verified webhook from PiShift Live (room_started, participant_joined, …). */
final class WebhookEvent extends Data
{
    /**
     * @param  array<string, mixed>|null  $participant  identity, name, sid, role, attributes, disconnect_reason
     * @param  array<string, mixed>|null  $track  sid, type, source, muted
     * @param  array<string, mixed>  $raw  the whole decoded body
     */
    public function __construct(
        public readonly string $id,
        public readonly string $event,
        public readonly ?DateTimeImmutable $createdAt,
        public readonly string $project,
        public readonly ?string $room,
        public readonly ?string $roomSid,
        public readonly ?array $participant,
        public readonly ?array $track,
        public readonly array $raw,
    ) {}

    public function identity(): ?string
    {
        return is_string($this->participant['identity'] ?? null) ? $this->participant['identity'] : null;
    }

    /** @param array<string, mixed> $a */
    public static function fromArray(array $a): self
    {
        $room = self::arr($a, 'room');

        return new self(
            self::str($a, 'id'), self::str($a, 'event'), self::date($a, 'created_at'), self::str($a, 'project'),
            self::nstr($room, 'name'), self::nstr($room, 'sid'),
            is_array($a['participant'] ?? null) ? $a['participant'] : null,
            is_array($a['track'] ?? null) ? $a['track'] : null,
            $a,
        );
    }
}
