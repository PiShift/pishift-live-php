<?php

declare(strict_types=1);

namespace PiShift\Live\Resources;

use PiShift\Live\Data\AudioRoom;
use PiShift\Live\Data\AudioRoomJoin;
use PiShift\Live\Data\AudioRoomPage;

/**
 * Audio-only rooms: a host, speakers on numbered seats and listeners.
 *
 *   $opened = $live->audioRooms->open(['identity' => 'teacher-3'], title: 'Friday circle', seats: 6);
 *   return $opened->forClient(); // the host's app connects with this
 *
 * Listeners raise hands and come up through $live->stage on the room's
 * $audioRoom->room, which only ever grants the microphone here.
 */
final class AudioRooms extends Resource
{
    /**
     * Opens an audio room; it is waiting until the host connects, then open
     * (the audio_room.opened webhook). A host has one room open at a time.
     * Retrying with the same idempotency key returns the first room.
     *
     * @param  array{identity: string, name?: string|null}  $host
     * @param  array<string, mixed>|null  $metadata  your own data, up to 4 KB of JSON
     * @param  bool  $chat  whether listeners may send data messages (chat, reactions)
     * @param  int|null  $seats  seats for speakers besides the host, 1 to 50 (default 8)
     * @param  int|null  $ttl  seconds the host's token is valid, 60 to 21600
     */
    public function open(array $host, ?string $title = null, ?array $metadata = null, bool $chat = true, ?int $seats = null, ?int $ttl = null, ?string $idempotencyKey = null): AudioRoomJoin
    {
        $body = array_filter([
            'host' => $host,
            'title' => $title,
            'metadata' => $metadata,
            'chat' => $chat,
            'seats' => $seats,
            'ttl' => $ttl,
        ], fn ($v) => $v !== null);

        $response = $this->http->request('POST', '/api/v1/audio-rooms', body: $body, headers: $idempotencyKey === null ? [] : ['Idempotency-Key' => $idempotencyKey]);

        return AudioRoomJoin::fromArray($response ?? []);
    }

    /** One audio room, with its seats and counts. */
    public function get(string $audioRoomId): AudioRoom
    {
        return $this->audioRoom($this->http->request('GET', '/api/v1/audio-rooms/'.self::segment($audioRoomId)));
    }

    /**
     * A way in: the host gets their microphone; anyone else listens until
     * brought on stage.
     *
     * @param  int|null  $ttl  seconds the token is valid, 60 to 21600
     */
    public function join(string $audioRoomId, string $identity, ?string $name = null, ?int $ttl = null): AudioRoomJoin
    {
        $body = array_filter(['identity' => $identity, 'name' => $name, 'ttl' => $ttl], fn ($v) => $v !== null);

        return AudioRoomJoin::fromArray($this->http->request('POST', '/api/v1/audio-rooms/'.self::segment($audioRoomId).'/join', body: $body) ?? []);
    }

    /**
     * Mutes (or unmutes) someone's microphone. They can unmute themselves while
     * on stage; send them back to the audience to take the microphone away.
     *
     * @return bool whether the microphone is muted now
     */
    public function mute(string $audioRoomId, string $identity, bool $muted = true): bool
    {
        $data = self::data($this->http->request('POST', '/api/v1/audio-rooms/'.self::segment($audioRoomId).'/speakers/'.self::segment($identity).'/mute', body: ['muted' => $muted]));

        return (bool) ($data['muted'] ?? $muted);
    }

    /** Closes the room for everyone (audio_room.closed). Closing a closed room changes nothing. */
    public function close(string $audioRoomId): AudioRoom
    {
        return $this->audioRoom($this->http->request('POST', '/api/v1/audio-rooms/'.self::segment($audioRoomId).'/close'));
    }

    /**
     * Audio rooms, newest first.
     *
     * @param  string|null  $state  waiting, open, closed, or "active" (waiting or open)
     * @param  string|null  $host  only this host's rooms
     * @param  string|null  $from  first UTC day, Y-m-d
     * @param  string|null  $to  last UTC day, Y-m-d
     */
    public function list(?string $state = null, ?string $host = null, ?string $from = null, ?string $to = null, int $page = 1, int $perPage = 50): AudioRoomPage
    {
        $response = $this->http->request('GET', '/api/v1/audio-rooms', [
            'state' => $state, 'host' => $host, 'from' => $from, 'to' => $to, 'page' => $page, 'per_page' => $perPage,
        ]);

        return AudioRoomPage::fromArray($response ?? []);
    }

    /** @param array<string, mixed>|null $response */
    private function audioRoom(?array $response): AudioRoom
    {
        return AudioRoom::fromArray(self::data($response));
    }
}
