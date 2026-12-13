<?php

declare(strict_types=1);

namespace PiShift\Live\Data;

use DateTimeImmutable;

/** Someone connected to a room now. */
final class Participant extends Data
{
    /**
     * @param  list<string>  $canPublishSources
     * @param  list<Track>  $tracks
     */
    public function __construct(
        public readonly string $identity,
        public readonly ?string $name,
        public readonly ?string $role,
        public readonly ?string $state,
        public readonly string $metadata,
        public readonly ?DateTimeImmutable $joinedAt,
        public readonly bool $canPublish,
        public readonly array $canPublishSources,
        public readonly array $tracks,
    ) {}

    /** @param array<string, mixed> $a */
    public static function fromArray(array $a): self
    {
        return new self(
            self::str($a, 'identity'), self::nstr($a, 'name'), self::nstr($a, 'role'), self::nstr($a, 'state'),
            self::str($a, 'metadata'), self::date($a, 'joined_at'), self::bool($a, 'can_publish'),
            array_values(array_map('strval', self::arr($a, 'can_publish_sources'))),
            self::list($a, 'tracks', Track::fromArray(...)),
        );
    }
}
