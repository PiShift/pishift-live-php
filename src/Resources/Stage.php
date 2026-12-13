<?php

declare(strict_types=1);

namespace PiShift\Live\Resources;

use PiShift\Live\Data\Stage as StageData;
use PiShift\Live\Data\StageMember;

/**
 * A room's stage, run from your backend: who may publish (on stage) and who
 * only watches or listens (the audience). Lives and audio rooms use it on
 * their room; it works on any of the project's rooms.
 *
 *   $live->stage->update('class-17', ['seats' => 4, 'sources' => ['microphone']]);
 *   $live->stage->bring('class-17', 'student-42');   // up now, on the lowest free seat
 *   $live->stage->sendBack('class-17', 'student-42');
 *
 * Raising a hand, answering an invitation and stepping down are done by the
 * participant's app with its own participant token, not from here.
 */
final class Stage extends Resource
{
    /** Who is on stage, who is invited, and raised hands in the order they went up. */
    public function get(string $room): StageData
    {
        return $this->stage($this->http->request('GET', $this->path($room)));
    }

    /**
     * Changes the stage's seats and what people on it may publish. Only the
     * keys you pass change.
     *
     * @param  array{seats?: int|null, sources?: list<string>}  $changes  seats: 1 to 50, or null for an open stage;
     *                                                                   sources: microphone, camera, screen_share
     */
    public function update(string $room, array $changes): StageData
    {
        return $this->stage($this->http->request('PATCH', $this->path($room), body: $changes));
    }

    /** Nobody can be invited to or brought to a locked seat; a taken seat must be emptied first. */
    public function lockSeat(string $room, int $seat): StageData
    {
        return $this->stage($this->http->request('POST', $this->path($room).'/seats/'.$seat.'/lock'));
    }

    public function unlockSeat(string $room, int $seat): StageData
    {
        return $this->stage($this->http->request('DELETE', $this->path($room).'/seats/'.$seat.'/lock'));
    }

    /**
     * Invites someone in the room to the stage; their app asks them to accept
     * or refuse (the stage.invited webhook). Their seat is kept meanwhile.
     *
     * @param  int|null  $seat  on a stage with seats; the lowest free seat when null
     */
    public function invite(string $room, string $identity, ?int $seat = null): StageMember
    {
        return $this->member($this->http->request('POST', $this->memberPath($room, $identity).'/invite', body: $seat === null ? null : ['seat' => $seat]));
    }

    /**
     * Brings someone on stage now; their raised hand goes down. For someone
     * already up, moves them to $seat.
     *
     * @param  int|null  $seat  on a stage with seats; the lowest free seat when null
     */
    public function bring(string $room, string $identity, ?int $seat = null): StageMember
    {
        return $this->member($this->http->request('POST', $this->memberPath($room, $identity).'/bring', body: $seat === null ? null : ['seat' => $seat]));
    }

    /** Sends someone back to the audience (or takes back their invitation); their seat is freed. */
    public function sendBack(string $room, string $identity): StageMember
    {
        return $this->member($this->http->request('POST', $this->memberPath($room, $identity).'/send-back'));
    }

    /** Lowers someone's hand; nothing happens if it isn't up. */
    public function lowerHand(string $room, string $identity): StageMember
    {
        return $this->member($this->http->request('DELETE', $this->memberPath($room, $identity).'/hand'));
    }

    private function path(string $room): string
    {
        return '/api/v1/rooms/'.self::segment($room).'/stage';
    }

    private function memberPath(string $room, string $identity): string
    {
        return $this->path($room).'/'.self::segment($identity);
    }

    /** @param array<string, mixed>|null $response */
    private function stage(?array $response): StageData
    {
        return StageData::fromArray(self::data($response));
    }

    /** @param array<string, mixed>|null $response */
    private function member(?array $response): StageMember
    {
        return StageMember::fromArray(self::data($response));
    }
}
