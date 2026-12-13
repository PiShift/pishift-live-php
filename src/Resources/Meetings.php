<?php

declare(strict_types=1);

namespace PiShift\Live\Resources;

use DateTimeInterface;
use PiShift\Live\Data\Meeting;
use PiShift\Live\Data\MeetingJoin;
use PiShift\Live\Data\MeetingPage;
use PiShift\Live\Data\MeetingParticipant;

/**
 * Scheduled meetings and classes, each in its own room, with an optional
 * passcode, a lobby and host controls.
 *
 *   $meeting = $live->meetings->schedule(['identity' => 'teacher-1'], title: 'Tajweed, lesson 4', startsAt: '2026-12-20T10:00:00Z', lobby: true);
 *   return $live->meetings->join($meeting->id, 'student-42', passcode: $code)->forClient();
 *
 * Anyone may join from 15 minutes before the start until an hour after the
 * planned end; the host may join early too.
 */
final class Meetings extends Resource
{
    /**
     * Schedules a meeting. Retrying with the same idempotency key returns the
     * first meeting.
     *
     * @param  array{identity: string, name?: string|null}  $host
     * @param  DateTimeInterface|string|null  $startsAt  defaults to now; within a day ago and a year ahead
     * @param  int|null  $durationMinutes  5 to 1440 (default 60)
     * @param  string|null  $passcode  4 to 64 characters, stored hashed; everyone but the host must send it to join
     * @param  bool  $lobby  people other than the host wait until the host admits them
     * @param  string|null  $screenShare  everyone (default) or host
     * @param  array<string, mixed>|null  $metadata  your own data, up to 4 KB of JSON
     */
    public function schedule(
        array $host,
        ?string $title = null,
        DateTimeInterface|string|null $startsAt = null,
        ?int $durationMinutes = null,
        ?string $passcode = null,
        bool $lobby = false,
        ?string $screenShare = null,
        ?array $metadata = null,
        ?string $idempotencyKey = null,
    ): Meeting {
        $body = array_filter([
            'host' => $host,
            'title' => $title,
            'starts_at' => self::time($startsAt),
            'duration_minutes' => $durationMinutes,
            'passcode' => $passcode,
            'lobby' => $lobby,
            'screen_share' => $screenShare,
            'metadata' => $metadata,
        ], fn ($v) => $v !== null);

        $response = $this->http->request('POST', '/api/v1/meetings', body: $body, headers: $idempotencyKey === null ? [] : ['Idempotency-Key' => $idempotencyKey]);

        return $this->meeting($response);
    }

    /** One meeting. */
    public function get(string $meetingId): Meeting
    {
        return $this->meeting($this->http->request('GET', $this->path($meetingId)));
    }

    /**
     * Changes a meeting's settings; only the keys you pass change, and null
     * clears a value (e.g. 'passcode' => null removes the passcode). A live
     * meeting cannot be moved; turning the lobby off admits everyone waiting.
     *
     * @param  array{title?: string|null, starts_at?: DateTimeInterface|string|null, duration_minutes?: int|null, passcode?: string|null, lobby?: bool, screen_share?: string, metadata?: array<string, mixed>|null}  $changes
     */
    public function update(string $meetingId, array $changes): Meeting
    {
        if (array_key_exists('starts_at', $changes)) {
            $changes['starts_at'] = self::time($changes['starts_at']);
        }

        return $this->meeting($this->http->request('PATCH', $this->path($meetingId), body: $changes));
    }

    /** Cancels a meeting that has not started (end a live one instead). */
    public function cancel(string $meetingId): Meeting
    {
        return $this->meeting($this->http->request('POST', $this->path($meetingId).'/cancel'));
    }

    /**
     * A way in. The host gets camera, microphone and screen share; others need
     * the passcode (if any) and the meeting's window, and with the lobby on
     * wait until admitted (MeetingJoin::isWaiting()).
     *
     * @param  int|null  $ttl  seconds the token is valid, 60 to 21600
     */
    public function join(string $meetingId, string $identity, ?string $name = null, ?string $passcode = null, ?int $ttl = null): MeetingJoin
    {
        $body = array_filter(['identity' => $identity, 'name' => $name, 'passcode' => $passcode, 'ttl' => $ttl], fn ($v) => $v !== null);

        return MeetingJoin::fromArray($this->http->request('POST', $this->path($meetingId).'/join', body: $body) ?? []);
    }

    /** Disconnects everyone and ends the meeting (meeting.ended). Ending an ended meeting changes nothing. */
    public function end(string $meetingId): Meeting
    {
        return $this->meeting($this->http->request('POST', $this->path($meetingId).'/end'));
    }

    /**
     * Mutes every microphone but the host's; people may unmute themselves.
     *
     * @return int how many people were muted
     */
    public function muteAll(string $meetingId): int
    {
        $data = self::data($this->http->request('POST', $this->path($meetingId).'/mute-all'));

        return is_numeric($data['muted_participants'] ?? null) ? (int) $data['muted_participants'] : 0;
    }

    /**
     * Everyone but the host who asked to join, oldest first.
     *
     * @param  string|null  $status  waiting (the lobby), admitted, denied or removed
     * @return list<MeetingParticipant>
     */
    public function participants(string $meetingId, ?string $status = null): array
    {
        $data = self::data($this->http->request('GET', $this->path($meetingId).'/participants', ['status' => $status]));

        return array_map(fn ($p) => MeetingParticipant::fromArray(is_array($p) ? $p : []), array_values($data));
    }

    /** Admits someone from the lobby; they see, hear and speak at once. */
    public function admit(string $meetingId, string $identity): MeetingParticipant
    {
        return $this->participant($this->http->request('POST', $this->participantPath($meetingId, $identity).'/admit'));
    }

    /** Turns someone away: disconnects them and refuses their later joins. */
    public function deny(string $meetingId, string $identity): MeetingParticipant
    {
        return $this->participant($this->http->request('POST', $this->participantPath($meetingId, $identity).'/deny'));
    }

    /**
     * Mutes someone's microphone; they may unmute themselves.
     *
     * @return int how many of their tracks were muted
     */
    public function mute(string $meetingId, string $identity): int
    {
        $data = self::data($this->http->request('POST', $this->participantPath($meetingId, $identity).'/mute'));

        return is_numeric($data['muted_tracks'] ?? null) ? (int) $data['muted_tracks'] : 0;
    }

    /** Disconnects someone; they cannot join this meeting again. */
    public function removeParticipant(string $meetingId, string $identity): void
    {
        $this->http->request('DELETE', $this->participantPath($meetingId, $identity));
    }

    /**
     * Meetings, soonest first.
     *
     * @param  string|null  $state  scheduled, live, ended, cancelled, or "open" (scheduled or live)
     * @param  string|null  $host  only this host's meetings
     * @param  string|null  $from  starting on or after this UTC day, Y-m-d
     * @param  string|null  $to  starting on or before this UTC day, Y-m-d
     */
    public function list(?string $state = null, ?string $host = null, ?string $from = null, ?string $to = null, int $page = 1, int $perPage = 50): MeetingPage
    {
        $response = $this->http->request('GET', '/api/v1/meetings', [
            'state' => $state, 'host' => $host, 'from' => $from, 'to' => $to, 'page' => $page, 'per_page' => $perPage,
        ]);

        return MeetingPage::fromArray($response ?? []);
    }

    private function path(string $meetingId): string
    {
        return '/api/v1/meetings/'.self::segment($meetingId);
    }

    private function participantPath(string $meetingId, string $identity): string
    {
        return $this->path($meetingId).'/participants/'.self::segment($identity);
    }

    private static function time(mixed $value): ?string
    {
        return match (true) {
            $value instanceof DateTimeInterface => $value->format(DateTimeInterface::ATOM),
            is_string($value) => $value,
            default => null,
        };
    }

    /** @param array<string, mixed>|null $response */
    private function meeting(?array $response): Meeting
    {
        return Meeting::fromArray(self::data($response));
    }

    /** @param array<string, mixed>|null $response */
    private function participant(?array $response): MeetingParticipant
    {
        return MeetingParticipant::fromArray(self::data($response));
    }
}
