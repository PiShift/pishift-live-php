<?php

declare(strict_types=1);

namespace PiShift\Live\Resources;

use PiShift\Live\Data\Participant;
use PiShift\Live\Data\Room;

final class Rooms extends Resource
{
    /** @return list<Room> the project's live rooms */
    public function list(): array
    {
        return array_map(fn ($r) => Room::fromArray(is_array($r) ? $r : []), array_values(self::data($this->http->request('GET', '/api/v1/rooms'))));
    }

    /** Closes the room and disconnects everyone. */
    public function delete(string $room): void
    {
        $this->http->request('DELETE', '/api/v1/rooms/'.self::segment($room));
    }

    /** Sets the room's metadata; every participant receives it live. */
    public function updateMetadata(string $room, ?string $metadata): Room
    {
        return Room::fromArray(self::data($this->http->request('PATCH', '/api/v1/rooms/'.self::segment($room), body: ['metadata' => $metadata])));
    }

    /**
     * Sends a data message to everyone in the room, or only to some identities.
     *
     * @param  list<string>|null  $identities
     */
    public function sendData(string $room, string $payload, ?string $topic = null, ?array $identities = null): void
    {
        $body = array_filter(['payload' => $payload, 'topic' => $topic, 'identities' => $identities], fn ($v) => $v !== null);
        $this->http->request('POST', '/api/v1/rooms/'.self::segment($room).'/data', body: $body);
    }

    /** @return list<Participant> people connected now */
    public function participants(string $room): array
    {
        $data = self::data($this->http->request('GET', '/api/v1/rooms/'.self::segment($room).'/participants'));

        return array_map(fn ($p) => Participant::fromArray(is_array($p) ? $p : []), array_values($data));
    }

    /** Disconnects someone; stop issuing them tokens too. */
    public function removeParticipant(string $room, string $identity): void
    {
        $this->http->request('DELETE', $this->participantPath($room, $identity));
    }

    /** Moves someone to another of the project's roles; the permissions apply live. */
    public function updateRole(string $room, string $identity, string $role): Participant
    {
        return Participant::fromArray(self::data($this->http->request('PUT', $this->participantPath($room, $identity).'/role', body: ['role' => $role])));
    }

    /** Mutes or unmutes one of someone's tracks. */
    public function mute(string $room, string $identity, string $trackSid, bool $muted = true): bool
    {
        $data = self::data($this->http->request('POST', $this->participantPath($room, $identity).'/mute', body: ['track_sid' => $trackSid, 'muted' => $muted]));

        return (bool) ($data['muted'] ?? $muted);
    }

    private function participantPath(string $room, string $identity): string
    {
        return '/api/v1/rooms/'.self::segment($room).'/participants/'.self::segment($identity);
    }
}
