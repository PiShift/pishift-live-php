<?php

declare(strict_types=1);

namespace PiShift\Live\Data;

use DateTimeImmutable;

/** A live stream: one host broadcasting to viewers, with co-hosts on the room's stage. */
final class Live extends Data
{
    public const WAITING = 'waiting';

    public const LIVE = 'live';

    public const ENDED = 'ended';

    /**
     * @param  string  $room  the live's room, for the stage API (co-hosts) and the rooms API
     * @param  string  $state  waiting (for the host to connect), live (on air) or ended
     * @param  string|null  $endReason  ended (through the API), room_closed or host_never_joined
     * @param  string  $host  the host's identity
     * @param  array<string, mixed>|null  $metadata  your own data, as sent
     * @param  bool  $chat  whether viewers may send data messages
     * @param  int  $viewers  connected now, the host not counted
     * @param  int  $totalViewers  different people who watched
     * @param  int|null  $durationSeconds  on air, from the host first connecting
     */
    public function __construct(
        public readonly string $id,
        public readonly string $room,
        public readonly string $state,
        public readonly ?string $endReason,
        public readonly string $host,
        public readonly ?string $hostName,
        public readonly ?string $title,
        public readonly ?array $metadata,
        public readonly bool $chat,
        public readonly int $viewers,
        public readonly int $peakViewers,
        public readonly int $totalViewers,
        public readonly ?int $durationSeconds,
        public readonly ?DateTimeImmutable $createdAt,
        public readonly ?DateTimeImmutable $startedAt,
        public readonly ?DateTimeImmutable $endedAt,
    ) {}

    /** Waiting or on air: not over yet. */
    public function isOpen(): bool
    {
        return $this->state === self::WAITING || $this->state === self::LIVE;
    }

    /** @param array<string, mixed> $a */
    public static function fromArray(array $a): self
    {
        $host = self::arr($a, 'host');

        return new self(
            self::str($a, 'id'), self::str($a, 'room'), self::str($a, 'state'), self::nstr($a, 'end_reason'),
            self::str($host, 'identity'), self::nstr($host, 'name'), self::nstr($a, 'title'), self::narr($a, 'metadata'),
            self::bool($a, 'chat'), self::int($a, 'viewers'), self::int($a, 'peak_viewers'), self::int($a, 'total_viewers'),
            self::nint($a, 'duration_seconds'), self::date($a, 'created_at'), self::date($a, 'started_at'), self::date($a, 'ended_at'),
        );
    }
}
