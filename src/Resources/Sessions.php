<?php

declare(strict_types=1);

namespace PiShift\Live\Resources;

use PiShift\Live\Data\RoomSession;
use PiShift\Live\Data\SessionPage;

final class Sessions extends Resource
{
    /**
     * Room sessions, newest first.
     *
     * @param  string|null  $status  "live" or "ended"
     * @param  string|null  $from  first UTC day, Y-m-d
     * @param  string|null  $to  last UTC day, Y-m-d
     */
    public function list(?string $room = null, ?string $status = null, ?string $from = null, ?string $to = null, int $page = 1, int $perPage = 50): SessionPage
    {
        $response = $this->http->request('GET', '/api/v1/sessions', [
            'room' => $room, 'status' => $status, 'from' => $from, 'to' => $to, 'page' => $page, 'per_page' => $perPage,
        ]);

        return SessionPage::fromArray($response ?? []);
    }

    /** One session with every participant's time, leave reason and quality. */
    public function get(int $id): RoomSession
    {
        return RoomSession::fromArray(self::data($this->http->request('GET', '/api/v1/sessions/'.$id)));
    }
}
