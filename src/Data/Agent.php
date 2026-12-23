<?php

declare(strict_types=1);

namespace PiShift\Live\Data;

use DateTimeImmutable;

/** A voice agent in one room. */
final class Agent extends Data
{
    public const WAITING = 'waiting';

    public const STARTING = 'starting';

    public const ACTIVE = 'active';

    public const ENDED = 'ended';

    public const FAILED = 'failed';

    /**
     * @param  string  $id  this agent in this room; its participant has it as the attribute agent_id
     * @param  string  $agent  the agent's key in the console, e.g. "support"
     * @param  string  $status  waiting (for someone to join), starting, active, ended or failed (never got in)
     * @param  string|null  $identity  its identity in the room, once there
     * @param  string|null  $endReason  removed, handed_over, room_closed or left
     * @param  string|null  $error  why it failed
     * @param  DateTimeImmutable|null  $handedOverAt  when it asked for a person
     */
    public function __construct(
        public readonly string $id,
        public readonly string $agent,
        public readonly string $room,
        public readonly string $status,
        public readonly ?string $identity,
        public readonly ?string $endReason,
        public readonly ?string $error,
        public readonly ?DateTimeImmutable $createdAt,
        public readonly ?DateTimeImmutable $startedAt,
        public readonly ?DateTimeImmutable $handedOverAt,
        public readonly ?DateTimeImmutable $endedAt,
    ) {}

    /** On its way or in the room: not gone yet. */
    public function isOpen(): bool
    {
        return in_array($this->status, [self::WAITING, self::STARTING, self::ACTIVE], true);
    }

    /** @param array<string, mixed> $a */
    public static function fromArray(array $a): self
    {
        return new self(
            self::str($a, 'id'), self::str($a, 'agent'), self::str($a, 'room'), self::str($a, 'status'),
            self::nstr($a, 'identity'), self::nstr($a, 'end_reason'), self::nstr($a, 'error'),
            self::date($a, 'created_at'), self::date($a, 'started_at'), self::date($a, 'handed_over_at'), self::date($a, 'ended_at'),
        );
    }
}
