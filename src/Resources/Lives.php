<?php

declare(strict_types=1);

namespace PiShift\Live\Resources;

use PiShift\Live\Data\Live;
use PiShift\Live\Data\LiveJoin;
use PiShift\Live\Data\LivePage;

/**
 * Live streams: one host broadcasting to an audience.
 *
 *   $started = $live->lives->start(['identity' => 'teacher-3', 'name' => 'Amina'], title: 'Maths revision');
 *   return $started->forClient(); // the host's app goes on air with this
 *
 *   return $live->lives->join($liveId, 'student-42')->forClient(); // a viewer
 *
 * Viewers come on stage as co-hosts through $live->stage on the live's room.
 */
final class Lives extends Resource
{
    /**
     * Creates a live; it is waiting until the host connects, then live (the
     * live.started webhook). A host has one open live at a time. Retrying with
     * the same idempotency key returns the first live.
     *
     * @param  array{identity: string, name?: string|null}  $host
     * @param  array<string, mixed>|null  $metadata  your own data, up to 4 KB of JSON
     * @param  bool  $chat  whether viewers may send data messages (chat, reactions)
     * @param  int|null  $ttl  seconds the host's token is valid, 60 to 21600
     */
    public function start(array $host, ?string $title = null, ?array $metadata = null, bool $chat = true, ?int $ttl = null, ?string $idempotencyKey = null): LiveJoin
    {
        $body = array_filter([
            'host' => $host,
            'title' => $title,
            'metadata' => $metadata,
            'chat' => $chat,
            'ttl' => $ttl,
        ], fn ($v) => $v !== null);

        $response = $this->http->request('POST', '/api/v1/lives', body: $body, headers: $idempotencyKey === null ? [] : ['Idempotency-Key' => $idempotencyKey]);

        return LiveJoin::fromArray($response ?? []);
    }

    /** One live, with its viewer counts. */
    public function get(string $liveId): Live
    {
        return $this->live($this->http->request('GET', '/api/v1/lives/'.self::segment($liveId)));
    }

    /**
     * A way in: the host gets publishing rights again; anyone else watches
     * (and chats if the live allows).
     *
     * @param  int|null  $ttl  seconds the token is valid, 60 to 21600
     */
    public function join(string $liveId, string $identity, ?string $name = null, ?int $ttl = null): LiveJoin
    {
        $body = array_filter(['identity' => $identity, 'name' => $name, 'ttl' => $ttl], fn ($v) => $v !== null);

        return LiveJoin::fromArray($this->http->request('POST', '/api/v1/lives/'.self::segment($liveId).'/join', body: $body) ?? []);
    }

    /** Ends the live for everyone (live.ended). Ending an ended live changes nothing. */
    public function end(string $liveId): Live
    {
        return $this->live($this->http->request('POST', '/api/v1/lives/'.self::segment($liveId).'/end'));
    }

    /**
     * Lives, newest first.
     *
     * @param  string|null  $state  waiting, live, ended, or "open" (waiting or on air)
     * @param  string|null  $host  only this host's lives
     * @param  string|null  $from  first UTC day, Y-m-d
     * @param  string|null  $to  last UTC day, Y-m-d
     */
    public function list(?string $state = null, ?string $host = null, ?string $from = null, ?string $to = null, int $page = 1, int $perPage = 50): LivePage
    {
        $response = $this->http->request('GET', '/api/v1/lives', [
            'state' => $state, 'host' => $host, 'from' => $from, 'to' => $to, 'page' => $page, 'per_page' => $perPage,
        ]);

        return LivePage::fromArray($response ?? []);
    }

    /** @param array<string, mixed>|null $response */
    private function live(?array $response): Live
    {
        return Live::fromArray(self::data($response));
    }
}
