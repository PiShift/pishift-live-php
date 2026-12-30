<?php

declare(strict_types=1);

namespace PiShift\Live\Data;

use DateTimeImmutable;

/**
 * A verified webhook from PiShift Live (room_started, participant_joined,
 * call.ringing, stage.joined, live.started, audio_room.closed, meeting.ended, …) or an agent's
 * question to your actions URL (agent.action).
 */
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

    public const STAGE_HAND_RAISED = 'stage.hand_raised';

    public const STAGE_HAND_LOWERED = 'stage.hand_lowered';

    public const STAGE_INVITED = 'stage.invited';

    public const STAGE_INVITE_REFUSED = 'stage.invite_refused';

    public const STAGE_INVITE_CANCELLED = 'stage.invite_cancelled';

    public const STAGE_JOINED = 'stage.joined';

    public const STAGE_LEFT = 'stage.left';

    public const LIVE_STARTED = 'live.started';

    public const LIVE_ENDED = 'live.ended';

    public const AUDIO_ROOM_OPENED = 'audio_room.opened';

    public const AUDIO_ROOM_CLOSED = 'audio_room.closed';

    public const MEETING_STARTED = 'meeting.started';

    public const MEETING_ENDED = 'meeting.ended';

    public const MEETING_PARTICIPANT_WAITING = 'meeting.participant_waiting';

    public const MEETING_PARTICIPANT_ADMITTED = 'meeting.participant_admitted';

    public const MEETING_PARTICIPANT_DENIED = 'meeting.participant_denied';

    public const AGENT_STARTED = 'agent.started';

    public const AGENT_ACTION = 'agent.action';

    public const AGENT_HANDOVER = 'agent.handover';

    public const AGENT_ENDED = 'agent.ended';

    public const AGENT_TRANSCRIPT = 'agent.transcript';

    /**
     * @param  string|null  $room  the room's name: from the room for room events, the stage's room for stage
     *                             events, and the live's, audio room's, meeting's or agent's room for theirs
     * @param  array<string, mixed>|null  $participant  room events: identity, name, sid, role, attributes, disconnect_reason;
     *                                                  meeting participant events: as in $meetingParticipant
     * @param  array<string, mixed>|null  $track  sid, type, source, muted
     * @param  array<string, mixed>  $raw  the whole decoded body
     * @param  Call|null  $call  call events: the call after this change
     * @param  CallPush|null  $push  call events that ring or stop phones: the push to send
     * @param  int|null  $seq  call events: the event's number in the call (ignore lower ones you have seen)
     * @param  string|null  $actor  call events: who did it (null for PiShift Live itself)
     * @param  string|null  $reason  call events: why, e.g. no_answer or ended_by_participant; stage events: as in $stage;
     *                               agent.handover: why the agent asks for a person, in its own words
     * @param  StageChange|null  $stage  stage events: who moved, on which seat, by whom and why
     * @param  Live|null  $live  live events: the live after this change
     * @param  AudioRoom|null  $audioRoom  audio room events: the room after this change
     * @param  Meeting|null  $meeting  meeting events: the meeting after this change
     * @param  MeetingParticipant|null  $meetingParticipant  meeting participant events: who asked to join, and the decision
     * @param  Agent|null  $agent  agent events: the agent after this change
     * @param  string|null  $action  agent.action: the action's name; answer with JSON within 6 seconds
     * @param  array<string, string|int|float|bool>  $arguments  agent.action: what the person said, so check it against identity()
     * @param  AgentTranscript|null  $transcript  agent.transcript: what was said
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
        public readonly ?StageChange $stage = null,
        public readonly ?Live $live = null,
        public readonly ?AudioRoom $audioRoom = null,
        public readonly ?Meeting $meeting = null,
        public readonly ?MeetingParticipant $meetingParticipant = null,
        public readonly ?Agent $agent = null,
        public readonly ?string $action = null,
        public readonly array $arguments = [],
        public readonly ?AgentTranscript $transcript = null,
    ) {}

    /**
     * Who the event is about: the participant for room and meeting participant
     * events, who acted for call events, who moved for stage events,
     * who the agent talks to for agent events (null when that isn't sure).
     */
    public function identity(): ?string
    {
        if ($this->isCall()) {
            return $this->actor;
        }

        if ($this->stage !== null) {
            return $this->stage->identity;
        }

        return is_string($this->participant['identity'] ?? null) ? $this->participant['identity'] : null;
    }

    public function isCall(): bool
    {
        return str_starts_with($this->event, 'call.');
    }

    public function isStage(): bool
    {
        return str_starts_with($this->event, 'stage.');
    }

    /** A live.* event (live streams), not to be confused with Call::isLive(). */
    public function isLive(): bool
    {
        return str_starts_with($this->event, 'live.');
    }

    public function isAudioRoom(): bool
    {
        return str_starts_with($this->event, 'audio_room.');
    }

    public function isMeeting(): bool
    {
        return str_starts_with($this->event, 'meeting.');
    }

    public function isAgent(): bool
    {
        return str_starts_with($this->event, 'agent.');
    }

    /** @param array<string, mixed> $a */
    public static function fromArray(array $a): self
    {
        $name = self::str($a, 'event');
        $isCall = str_starts_with($name, 'call.');
        $isStage = str_starts_with($name, 'stage.');
        $room = self::arr($a, 'room');

        $live = str_starts_with($name, 'live.') && is_array($a['live'] ?? null) ? Live::fromArray($a['live']) : null;
        $audioRoom = str_starts_with($name, 'audio_room.') && is_array($a['audio_room'] ?? null) ? AudioRoom::fromArray($a['audio_room']) : null;
        $meeting = str_starts_with($name, 'meeting.') && is_array($a['meeting'] ?? null) ? Meeting::fromArray($a['meeting']) : null;
        $agent = str_starts_with($name, 'agent.') && is_array($a['agent'] ?? null) ? Agent::fromArray($a['agent']) : null;
        $stage = $isStage ? StageChange::fromArray($a) : null;

        return new self(
            self::str($a, 'id'), $name, self::date($a, 'created_at'), self::str($a, 'project'),
            ($stage ?? $live ?? $audioRoom ?? $meeting ?? $agent)->room ?? self::nstr($room, 'name'),
            self::nstr($room, 'sid'),
            is_array($a['participant'] ?? null) ? $a['participant'] : null,
            is_array($a['track'] ?? null) ? $a['track'] : null,
            $a,
            $isCall && is_array($a['call'] ?? null) ? Call::fromArray($a['call']) : null,
            $isCall && is_array($a['push'] ?? null) ? CallPush::fromArray($a['push']) : null,
            $isCall ? self::int($a, 'seq') : null,
            $isCall ? self::nstr($a, 'identity') : null,
            $isCall || $isStage || $agent !== null ? self::nstr($a, 'reason') : null,
            $stage,
            $live,
            $audioRoom,
            $meeting,
            $meeting !== null && is_array($a['participant'] ?? null) ? MeetingParticipant::fromArray($a['participant']) : null,
            $agent,
            $agent !== null ? self::nstr($a, 'action') : null,
            $agent !== null ? array_filter(self::arr($a, 'arguments'), 'is_scalar') : [],
            $name === self::AGENT_TRANSCRIPT ? AgentTranscript::fromArray($a) : null,
        );
    }
}
