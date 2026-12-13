<?php

declare(strict_types=1);

namespace PiShift\Live\Tests;

use PiShift\Live\Data\Live;
use PiShift\Live\Data\WebhookEvent;
use PiShift\Live\Exceptions\ConflictException;
use PiShift\Live\Exceptions\ForbiddenException;
use PiShift\Live\Exceptions\NotFoundException;
use PiShift\Live\Exceptions\RateLimitException;
use PiShift\Live\Webhook;
use Symfony\Component\Yaml\Yaml;

final class LivesTest extends TestCase
{
    private const ID = '01kc4m8yq5r2t7v9w3x6z8a1b0';

    private const JOIN = ['token' => 'jwt', 'url' => 'wss://media.test', 'room' => 'live_'.self::ID, 'identity' => 'teacher-3', 'role' => 'host', 'expires_at' => '2026-12-20T20:00:00+00:00'];

    /** @return array<string, mixed> */
    private static function live(string $state = 'waiting', array $extra = []): array
    {
        return [
            'id' => self::ID, 'room' => 'live_'.self::ID, 'state' => $state, 'end_reason' => null,
            'host' => ['identity' => 'teacher-3', 'name' => 'Amina'], 'title' => 'Maths revision', 'metadata' => ['course' => 7],
            'chat' => true, 'viewers' => 12, 'peak_viewers' => 30, 'total_viewers' => 41, 'duration_seconds' => null,
            'created_at' => '2026-12-20T18:00:00+00:00', 'started_at' => null, 'ended_at' => null,
            ...$extra,
        ];
    }

    public function test_start_sends_the_live_and_returns_it_with_the_hosts_join(): void
    {
        $live = $this->client(self::json(201, ['data' => self::live(), 'join' => self::JOIN]));

        $started = $live->lives->start(['identity' => 'teacher-3', 'name' => 'Amina'], title: 'Maths revision', metadata: ['course' => 7], chat: false, ttl: 3600, idempotencyKey: 'lesson-9');

        $request = $this->lastRequest();
        self::assertSame('POST', $request->getMethod());
        self::assertSame('https://live.test/api/v1/lives', (string) $request->getUri());
        self::assertSame('lesson-9', $request->getHeaderLine('Idempotency-Key'));
        self::assertSame('application/json', $request->getHeaderLine('Content-Type'));
        self::assertSame([
            'host' => ['identity' => 'teacher-3', 'name' => 'Amina'], 'title' => 'Maths revision',
            'metadata' => ['course' => 7], 'chat' => false, 'ttl' => 3600,
        ], $this->lastBody());

        self::assertSame(self::ID, $started->live->id);
        self::assertSame(Live::WAITING, $started->live->state);
        self::assertTrue($started->live->isOpen());
        self::assertSame('teacher-3', $started->live->host);
        self::assertSame('Amina', $started->live->hostName);
        self::assertSame(['course' => 7], $started->live->metadata);
        self::assertSame(41, $started->live->totalViewers);
        self::assertNull($started->live->durationSeconds);
        self::assertSame('2026-12-20T18:00:00+00:00', $started->live->createdAt?->format(DATE_ATOM));
        self::assertSame(['token' => 'jwt', 'url' => 'wss://media.test'], $started->forClient());
        self::assertSame('host', $started->join?->role);
        self::assertSame('live_streaming', $started->join->service);
    }

    public function test_start_without_options_sends_only_what_is_set(): void
    {
        $live = $this->client(self::json(200, ['data' => self::live('live', ['metadata' => null]), 'join' => null]));

        $started = $live->lives->start(['identity' => 'teacher-3']);

        self::assertSame(['host' => ['identity' => 'teacher-3'], 'chat' => true], $this->lastBody());
        self::assertFalse($this->lastRequest()->hasHeader('Idempotency-Key'));
        self::assertNull($started->join);
        self::assertNull($started->forClient());
        self::assertNull($started->live->metadata);
    }

    public function test_join_returns_a_viewers_way_in(): void
    {
        $live = $this->client(self::json(200, ['data' => self::live('live'), 'join' => [...self::JOIN, 'identity' => 'student-42', 'role' => 'viewer']]));

        $joined = $live->lives->join(self::ID, 'student-42', name: 'Yacine', ttl: 600);

        self::assertSame('POST', $this->lastRequest()->getMethod());
        self::assertSame('https://live.test/api/v1/lives/'.self::ID.'/join', (string) $this->lastRequest()->getUri());
        self::assertSame(['identity' => 'student-42', 'name' => 'Yacine', 'ttl' => 600], $this->lastBody());
        self::assertSame('viewer', $joined->join?->role);
        self::assertSame('student-42', $joined->join->identity);
    }

    public function test_get_and_end(): void
    {
        $live = $this->client(
            self::json(200, ['data' => self::live('live')]),
            self::json(200, ['data' => self::live('ended', ['end_reason' => 'ended', 'duration_seconds' => 754, 'ended_at' => '2026-12-20T18:12:54+00:00'])]),
        );

        self::assertSame(Live::LIVE, $live->lives->get(self::ID)->state);
        self::assertSame('GET', $this->lastRequest()->getMethod());
        self::assertSame('https://live.test/api/v1/lives/'.self::ID, (string) $this->lastRequest()->getUri());

        $ended = $live->lives->end(self::ID);
        self::assertSame('POST', $this->lastRequest()->getMethod());
        self::assertSame('https://live.test/api/v1/lives/'.self::ID.'/end', (string) $this->lastRequest()->getUri());
        self::assertSame('', (string) $this->lastRequest()->getBody());
        self::assertSame('ended', $ended->endReason);
        self::assertSame(754, $ended->durationSeconds);
        self::assertFalse($ended->isOpen());
    }

    public function test_list_sends_filters_and_pages(): void
    {
        $live = $this->client(self::json(200, ['data' => [self::live()], 'meta' => ['current_page' => 2, 'per_page' => 10, 'total' => 21, 'last_page' => 3]]));

        $page = $live->lives->list(state: 'open', host: 'teacher-3', from: '2026-12-01', to: '2026-12-31', page: 2, perPage: 10);

        self::assertSame('https://live.test/api/v1/lives?state=open&host=teacher-3&from=2026-12-01&to=2026-12-31&page=2&per_page=10', (string) $this->lastRequest()->getUri());
        self::assertCount(1, $page->lives);
        self::assertSame(2, $page->currentPage);
        self::assertSame(21, $page->total);
        self::assertTrue($page->hasMore());
    }

    public function test_api_errors_become_exceptions(): void
    {
        $live = $this->client(
            self::json(409, ['error' => ['code' => 'host_already_live', 'message' => 'teacher-3 is already live.']]),
            self::json(403, ['error' => ['code' => 'service_disabled', 'message' => 'Off.']]),
            self::json(429, ['error' => ['code' => 'room_full', 'message' => 'Full.']]),
            self::json(404, ['error' => ['code' => 'not_found', 'message' => 'No such live.']]),
        );

        try {
            $live->lives->start(['identity' => 'teacher-3']);
            self::fail('expected a conflict');
        } catch (ConflictException $e) {
            self::assertSame('host_already_live', $e->errorCode);
        }

        try {
            $live->lives->list();
            self::fail('expected forbidden');
        } catch (ForbiddenException $e) {
            self::assertSame('service_disabled', $e->errorCode);
        }

        try {
            $live->lives->join(self::ID, 'student-42');
            self::fail('expected a rate limit');
        } catch (RateLimitException $e) {
            self::assertSame('room_full', $e->errorCode);
        }

        $this->expectException(NotFoundException::class);
        $live->lives->get(self::ID);
    }

    public function test_every_documented_live_webhook_parses_into_a_typed_event(): void
    {
        $spec = Yaml::parseFile(__DIR__.'/Fixtures/openapi.yaml');
        $events = array_filter(array_keys($spec['webhooks']), fn (string $e) => str_starts_with($e, 'live.'));
        self::assertCount(2, $events);

        foreach ($events as $name) {
            $example = $spec['webhooks'][$name]['post']['requestBody']['content']['application/json']['example'];
            $body = json_encode($example, JSON_THROW_ON_ERROR);
            $t = time();
            $event = Webhook::verify($body, "t={$t},v1=".hash_hmac('sha256', "{$t}.{$body}", 'whsec_x'), 'whsec_x');

            self::assertSame($name, $event->event);
            self::assertTrue($event->isLive(), $name);
            self::assertNotNull($event->live, $name);
            self::assertSame($example['live']['id'], $event->live->id, $name);
            self::assertSame($example['live']['room'], $event->room, $name);
            self::assertNull($event->stage, $name);
            self::assertNull($event->call, $name);
        }

        $ended = WebhookEvent::fromArray($spec['webhooks']['live.ended']['post']['requestBody']['content']['application/json']['example']);
        self::assertSame(WebhookEvent::LIVE_ENDED, $ended->event);
        self::assertSame('ended', $ended->live?->endReason);
        self::assertSame(214, $ended->live->peakViewers);
        self::assertSame(380, $ended->live->totalViewers);
    }
}
