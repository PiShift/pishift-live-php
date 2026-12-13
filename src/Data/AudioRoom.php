<?php

declare(strict_types=1);

namespace PiShift\Live\Data;

use DateTimeImmutable;

/** An audio-only room: a host, speakers on numbered seats (the room's stage) and listeners. */
final class AudioRoom extends Data
{
    public const WAITING = 'waiting';

    public const OPEN = 'open';

    public const CLOSED = 'closed';

    /**
     * @param  string  $room  the room's name, for the stage API (hands, seats, speakers) and the rooms API
     * @param  string  $state  waiting (for the host to connect), open or closed
     * @param  string|null  $closeReason  closed (through the API), room_closed or host_never_joined
     * @param  string  $host  the host's identity
     * @param  array<string, mixed>|null  $metadata  your own data, as sent
     * @param  bool  $chat  whether listeners may send data messages
     * @param  int|null  $seats  seats for speakers besides the host (null once closed)
     * @param  list<int>  $lockedSeats
     * @param  int  $speakers  connected now and speaking (the host and whoever is on stage)
     * @param  int|null  $durationSeconds  open time, from the host first connecting
     */
    public function __construct(
        public readonly string $id,
        public readonly string $room,
        public readonly string $state,
        public readonly ?string $closeReason,
        public readonly string $host,
        public readonly ?string $hostName,
        public readonly ?string $title,
        public readonly ?array $metadata,
        public readonly bool $chat,
        public readonly ?int $seats,
        public readonly array $lockedSeats,
        public readonly int $speakers,
        public readonly int $listeners,
        public readonly int $peakSpeakers,
        public readonly int $peakListeners,
        public readonly ?int $durationSeconds,
        public readonly ?DateTimeImmutable $createdAt,
        public readonly ?DateTimeImmutable $openedAt,
        public readonly ?DateTimeImmutable $closedAt,
    ) {}

    /** Waiting or open: not closed yet. */
    public function isActive(): bool
    {
        return $this->state === self::WAITING || $this->state === self::OPEN;
    }

    /** @param array<string, mixed> $a */
    public static function fromArray(array $a): self
    {
        $host = self::arr($a, 'host');

        return new self(
            self::str($a, 'id'), self::str($a, 'room'), self::str($a, 'state'), self::nstr($a, 'close_reason'),
            self::str($host, 'identity'), self::nstr($host, 'name'), self::nstr($a, 'title'), self::narr($a, 'metadata'),
            self::bool($a, 'chat'), self::nint($a, 'seats'), self::ints($a, 'locked_seats'),
            self::int($a, 'speakers'), self::int($a, 'listeners'), self::int($a, 'peak_speakers'), self::int($a, 'peak_listeners'),
            self::nint($a, 'duration_seconds'), self::date($a, 'created_at'), self::date($a, 'opened_at'), self::date($a, 'closed_at'),
        );
    }
}
