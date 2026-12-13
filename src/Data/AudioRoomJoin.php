<?php

declare(strict_types=1);

namespace PiShift\Live\Data;

/**
 * An audio room and, for the person who opened or joined it, what their app
 * needs to connect: the host gets the microphone, anyone else listens.
 */
final class AudioRoomJoin extends Data
{
    public function __construct(
        public readonly AudioRoom $audioRoom,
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
            AudioRoom::fromArray(self::arr($a, 'data')),
            $join === [] ? null : Token::fromArray([...$join, 'service' => 'audio_rooms']),
        );
    }
}
