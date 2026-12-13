<?php

declare(strict_types=1);

namespace PiShift\Live\Resources;

use PiShift\Live\Data\Call;
use PiShift\Live\Data\CallJoin;
use PiShift\Live\Data\CallPage;

/**
 * Voice and video calls: ring people, and act for them.
 *
 *   $started = $live->calls->start(['identity' => 'user-17', 'name' => 'Amina'], [['identity' => 'user-42']], video: true);
 *   return $started->forClient(); // the caller's app joins the call room with this
 *
 * Callees learn of the call from the call.ringing webhook (send its push payload
 * to their phones); when one answers, accept() gives their app its join token.
 */
final class Calls extends Resource
{
    /**
     * Starts ringing the callees. Retrying with the same idempotency key returns
     * the first call instead of ringing again.
     *
     * @param  array{identity: string, name?: string|null}  $caller
     * @param  list<array{identity: string, name?: string|null}>  $callees  1 to 7 people
     * @param  array<string, mixed>|null  $metadata  your own data, up to 4 KB of JSON
     * @param  int|null  $ringTimeout  seconds to ring, 10 to 120 (default 45)
     * @param  int|null  $ttl  seconds the caller's join token is valid
     */
    public function start(array $caller, array $callees, bool $video = false, ?array $metadata = null, ?int $ringTimeout = null, ?int $ttl = null, ?string $idempotencyKey = null): CallJoin
    {
        $body = array_filter([
            'caller' => $caller,
            'callees' => $callees,
            'video' => $video,
            'metadata' => $metadata,
            'ring_timeout' => $ringTimeout,
            'ttl' => $ttl,
        ], fn ($v) => $v !== null);

        $response = $this->http->request('POST', '/api/v1/calls', body: $body, headers: $idempotencyKey === null ? [] : ['Idempotency-Key' => $idempotencyKey]);

        return CallJoin::fromArray($response ?? []);
    }

    /** A callee answers; their app joins with the returned token. */
    public function accept(string $callId, string $identity): CallJoin
    {
        return CallJoin::fromArray($this->act($callId, 'accept', $identity) ?? []);
    }

    /** A callee says no. A 1:1 call ends as declined. */
    public function decline(string $callId, string $identity): Call
    {
        return $this->call($this->act($callId, 'decline', $identity));
    }

    /** A callee's app says they are already busy (e.g. in a phone call). */
    public function busy(string $callId, string $identity): Call
    {
        return $this->call($this->act($callId, 'busy', $identity));
    }

    /** The caller gives up before anyone answers. */
    public function cancel(string $callId, string $identity): Call
    {
        return $this->call($this->act($callId, 'cancel', $identity));
    }

    /** Someone hangs up: ends the call for everyone (or cancels it while ringing). */
    public function end(string $callId, string $identity): Call
    {
        return $this->call($this->act($callId, 'end', $identity));
    }

    /** One call, with its events. */
    public function get(string $callId): Call
    {
        return $this->call($this->http->request('GET', '/api/v1/calls/'.self::segment($callId)));
    }

    /**
     * Calls, newest first.
     *
     * @param  string|null  $state  a state, or "live" (ringing or talking) or "ended" (over)
     * @param  string|null  $identity  only calls this person was in
     * @param  string|null  $from  first UTC day, Y-m-d
     * @param  string|null  $to  last UTC day, Y-m-d
     */
    public function list(?string $state = null, ?string $identity = null, ?string $from = null, ?string $to = null, int $page = 1, int $perPage = 50): CallPage
    {
        $response = $this->http->request('GET', '/api/v1/calls', [
            'state' => $state, 'identity' => $identity, 'from' => $from, 'to' => $to, 'page' => $page, 'per_page' => $perPage,
        ]);

        return CallPage::fromArray($response ?? []);
    }

    /** @return array<string, mixed>|null */
    private function act(string $callId, string $action, string $identity): ?array
    {
        return $this->http->request('POST', '/api/v1/calls/'.self::segment($callId).'/'.$action, body: ['identity' => $identity]);
    }

    /** @param array<string, mixed>|null $response */
    private function call(?array $response): Call
    {
        return Call::fromArray(self::data($response));
    }
}
