<?php

declare(strict_types=1);

namespace PiShift\Live\Data;

use DateTimeImmutable;

/** One step in a call's history, numbered by seq. */
final class CallEvent extends Data
{
    /**
     * @param  string  $type  ringing, accepted, declined, busy, missed, cancelled, joined, left, ended or failed
     * @param  string  $state  the call's state after this event
     * @param  array<string, mixed>  $data  e.g. reason
     */
    public function __construct(
        public readonly int $seq,
        public readonly string $type,
        public readonly ?string $identity,
        public readonly string $state,
        public readonly array $data,
        public readonly ?DateTimeImmutable $at,
    ) {}

    /** @param array<string, mixed> $a */
    public static function fromArray(array $a): self
    {
        return new self(
            self::int($a, 'seq'), self::str($a, 'type'), self::nstr($a, 'identity'), self::str($a, 'state'),
            self::arr($a, 'data'), self::date($a, 'at'),
        );
    }
}
