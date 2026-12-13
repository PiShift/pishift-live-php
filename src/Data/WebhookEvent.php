<?php

declare(strict_types=1);

namespace PiShift\Live\Data;

use DateTimeImmutable;

/** A verified webhook from PiShift Live (room_started, participant_joined, call.ringing, …). */
final class WebhookEvent extends Data
{
    public const CALL_RINGING = 'call.ringing';

    public const CALL_ACCEPTED = 'call.accepted';

    public const CALL_DECLINED = 'call.declined';

    public const CALL_BUSY = 'call.busy';

    public const CALL_MISSED = 'call.missed';

    public const CALL_CANCELLED = 'call.cancelled';

    public const CALL_ENDED = 'call.ended';

    public const CALL_FAILED = 'call.failed';

    /**
     * @param  array<string, mixed>|null  $participant  identity, name, sid, role, attributes, disconnect_reason
     * @param  array<string, mixed>|null  $track  sid, type, source, muted
     * @param  array<string, mixed>  $raw  the whole decoded body
     * @param  Call|null  $call  call events: the call after this change
     * @param  CallPush|null  $push  call events that ring or stop phones: the push to send
     * @param  int|null  $seq  call events: the event's number in the call (ignore lower ones you have seen)
     * @param  string|null  $actor  call events: who did it (null for PiShift Live itself)
     * @param  string|null  $reason  call events: why, e.g. no_answer or ended_by_participant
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
        public readonly ?Call $call = null,
        public readonly ?CallPush $push = null,
        public readonly ?int $seq = null,
        public readonly ?string $actor = null,
        public readonly ?string $reason = null,
    ) {}

    /** Who the event is about: the participant for room events, who acted for call events. */
    public function identity(): ?string
    {
        if ($this->isCall()) {
            return $this->actor;
        }

        return is_string($this->participant['identity'] ?? null) ? $this->participant['identity'] : null;
    }

    public function isCall(): bool
    {
        return str_starts_with($this->event, 'call.');
    }

    /** @param array<string, mixed> $a */
    public static function fromArray(array $a): self
    {
        $room = self::arr($a, 'room');
        $isCall = str_starts_with(self::str($a, 'event'), 'call.');

        return new self(
            self::str($a, 'id'), self::str($a, 'event'), self::date($a, 'created_at'), self::str($a, 'project'),
            self::nstr($room, 'name'), self::nstr($room, 'sid'),
            is_array($a['participant'] ?? null) ? $a['participant'] : null,
            is_array($a['track'] ?? null) ? $a['track'] : null,
            $a,
            $isCall && is_array($a['call'] ?? null) ? Call::fromArray($a['call']) : null,
            $isCall && is_array($a['push'] ?? null) ? CallPush::fromArray($a['push']) : null,
            $isCall ? self::int($a, 'seq') : null,
            $isCall ? self::nstr($a, 'identity') : null,
            $isCall ? self::nstr($a, 'reason') : null,
        );
    }
}
