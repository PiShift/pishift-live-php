<?php

declare(strict_types=1);

namespace PiShift\Live\Data;

use DateTimeImmutable;

/** One person in one room, from joining to leaving. */
final class ParticipantSession extends Data
{
    /** @param array<string, mixed>|null $quality grade, samples, rtt_ms, jitter_ms, packet_loss, relay_share, reconnects */
    public function __construct(
        public readonly string $identity,
        public readonly ?string $role,
        public readonly ?DateTimeImmutable $joinedAt,
        public readonly ?DateTimeImmutable $leftAt,
        public readonly int $durationSeconds,
        public readonly ?string $disconnectReason,
        public readonly bool $publishedAudio,
        public readonly bool $publishedVideo,
        public readonly ?array $quality,
    ) {}

    public function qualityGrade(): ?string
    {
        return is_string($this->quality['grade'] ?? null) ? $this->quality['grade'] : null;
    }

    /** @param array<string, mixed> $a */
    public static function fromArray(array $a): self
    {
        return new self(
            self::str($a, 'identity'), self::nstr($a, 'role'), self::date($a, 'joined_at'), self::date($a, 'left_at'),
            self::int($a, 'duration_seconds'), self::nstr($a, 'disconnect_reason'),
            self::bool($a, 'published_audio'), self::bool($a, 'published_video'),
            is_array($a['quality'] ?? null) ? $a['quality'] : null,
        );
    }
}
