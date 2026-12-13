<?php

declare(strict_types=1);

namespace PiShift\Live\Tests;

use PiShift\Live\Data\AudioRoom;
use PiShift\Live\Data\WebhookEvent;
use PiShift\Live\Exceptions\ConflictException;
use PiShift\Live\Exceptions\ForbiddenException;
use PiShift\Live\Exceptions\NotFoundException;
use PiShift\Live\Exceptions\RateLimitException;
use PiShift\Live\Exceptions\ValidationException;
use PiShift\Live\Webhook;
use Symfony\Component\Yaml\Yaml;

final class AudioRoomsTest extends TestCase
{
    private const ID = '01kc4q2m8n3p5r7t9v1w3x5z7a';

    private const JOIN = ['token' => 'jwt', 'url' => 'wss://media.test', 'room' => 'audio_'.self::ID, 'identity' => 'teacher-3', 'role' => 'host', 'expires_at' => '2026-12-20T20:00:00+00:00'];

    /** @return array<string, mixed> */
    private static function room(string $state = 'waiting', array $extra = []): array
    {
        return [
            'id' => self::ID, 'room' => 'audio_'.self::ID, 'state' => $state, 'close_reason' => null,
            'host' => ['identity' => 'teacher-3', 'name' => 'Amina'], 'title' => 'Friday circle', 'metadata' => null,
            'chat' => true, 'seats' => 6, 'locked_seats' => [5, 6], 'speakers' => 2, 'listeners' => 40,
            'peak_speakers' => 3, 'peak_listeners' => 55, 'duration_seconds' => null,
            'created_at' => '2026-12-20T18:00:00+00:00', 'opened_at' => null, 'closed_at' => null,
            ...$extra,
        ];
    }

    public function test_open_sends_the_room_and_returns_it_with_the_hosts_join(): void
    {
        $live = $this->client(self::json(201, ['data' => self::room(), 'join' => self::JOIN]));

        $opened = $live->audioRooms->open(['identity' => 'teacher-3', 'name' => 'Amina'], title: 'Friday circle', metadata: ['circle' => 1], chat: false, seats: 6, ttl: 7200, idempotencyKey: 'circle-1');

        $request = $this->lastRequest();
        self::assertSame('POST', $request->getMethod());
        self::assertSame('https://live.test/api/v1/audio-rooms', (string) $request->getUri());
        self::assertSame('circle-1', $request->getHeaderLine('Idempotency-Key'));
        self::assertSame([
            'host' => ['identity' => 'teacher-3', 'name' => 'Amina'], 'title' => 'Friday circle',
            'metadata' => ['circle' => 1], 'chat' => false, 'seats' => 6, 'ttl' => 7200,
        ], $this->lastBody());

        self::assertSame(self::ID, $opened->audioRoom->id);
        self::assertSame('audio_'.self::ID, $opened->audioRoom->room);
        self::assertSame(AudioRoom::WAITING, $opened->audioRoom->state);
        self::assertTrue($opened->audioRoom->isActive());
        self::assertSame('teacher-3', $opened->audioRoom->host);
        self::assertSame(6, $opened->audioRoom->seats);
        self::assertSame([5, 6], $opened->audioRoom->lockedSeats);
        self::assertSame(40, $opened->audioRoom->listeners);
        self::assertSame(55, $opened->audioRoom->peakListeners);
        self::assertSame(['token' => 'jwt', 'url' => 'wss://media.test'], $opened->forClient());
        self::assertSame('audio_rooms', $opened->join?->service);
    }

    public function test_open_without_options_sends_only_what_is_set(): void
    {
        $live = $this->client(self::json(200, ['data' => self::room('open'), 'join' => null]));

        $opened = $live->audioRooms->open(['identity' => 'teacher-3']);

        self::assertSame(['host' => ['identity' => 'teacher-3'], 'chat' => true], $this->lastBody());
        self::assertFalse($this->lastRequest()->hasHeader('Idempotency-Key'));
        self::assertNull($opened->forClient());
    }

    public function test_join_returns_a_listeners_way_in(): void
    {
        $live = $this->client(self::json(200, ['data' => self::room('open'), 'join' => [...self::JOIN, 'identity' => 'student-42', 'role' => 'listener']]));

        $joined = $live->audioRooms->join(self::ID, 'student-42', 'Aicha', 900);

        self::assertSame('https://live.test/api/v1/audio-rooms/'.self::ID.'/join', (string) $this->lastRequest()->getUri());
        self::assertSame(['identity' => 'student-42', 'name' => 'Aicha', 'ttl' => 900], $this->lastBody());
        self::assertSame('listener', $joined->join?->role);
    }

    public function test_mute_sends_the_state_and_returns_it(): void
    {
        $live = $this->client(
            self::json(200, ['data' => ['identity' => 'student-42', 'track_sid' => 'TR_1', 'muted' => true]]),
            self::json(200, ['data' => ['identity' => 'student-42', 'track_sid' => 'TR_1', 'muted' => false]]),
        );

        self::assertTrue($live->audioRooms->mute(self::ID, 'student-42'));
        self::assertSame('POST', $this->lastRequest()->getMethod());
        self::assertSame('https://live.test/api/v1/audio-rooms/'.self::ID.'/speakers/student-42/mute', (string) $this->lastRequest()->getUri());
        self::assertSame(['muted' => true], $this->lastBody());

        self::assertFalse($live->audioRooms->mute(self::ID, 'student-42', muted: false));
        self::assertSame(['muted' => false], $this->lastBody());
    }

    public function test_get_and_close(): void
    {
        $live = $this->client(
            self::json(200, ['data' => self::room('open')]),
            self::json(200, ['data' => self::room('closed', ['close_reason' => 'closed', 'seats' => null, 'duration_seconds' => 2710])]),
        );

        self::assertSame(AudioRoom::OPEN, $live->audioRooms->get(self::ID)->state);
        self::assertSame('GET', $this->lastRequest()->getMethod());
        self::assertSame('https://live.test/api/v1/audio-rooms/'.self::ID, (string) $this->lastRequest()->getUri());

        $closed = $live->audioRooms->close(self::ID);
        self::assertSame('POST', $this->lastRequest()->getMethod());
        self::assertSame('https://live.test/api/v1/audio-rooms/'.self::ID.'/close', (string) $this->lastRequest()->getUri());
        self::assertSame('closed', $closed->closeReason);
        self::assertNull($closed->seats);
        self::assertSame(2710, $closed->durationSeconds);
        self::assertFalse($closed->isActive());
    }

    public function test_list_sends_filters_and_pages(): void
    {
        $live = $this->client(self::json(200, ['data' => [self::room(), self::room('open')], 'meta' => ['current_page' => 1, 'per_page' => 50, 'total' => 2, 'last_page' => 1]]));

        $page = $live->audioRooms->list(state: 'active', host: 'teacher-3');

        self::assertSame('https://live.test/api/v1/audio-rooms?state=active&host=teacher-3&page=1&per_page=50', (string) $this->lastRequest()->getUri());
        self::assertCount(2, $page->audioRooms);
        self::assertFalse($page->hasMore());
    }

    public function test_api_errors_become_exceptions(): void
    {
        $live = $this->client(
            self::json(409, ['error' => ['code' => 'host_already_hosting', 'message' => 'Already hosting.']]),
            self::json(409, ['error' => ['code' => 'no_microphone', 'message' => 'No microphone.']]),
            self::json(429, ['error' => ['code' => 'too_many_rooms', 'message' => 'Too many.']]),
            self::json(422, ['error' => ['code' => 'validation_failed', 'message' => 'Bad.', 'fields' => ['seats' => ['Max 50.']]]]),
            self::json(403, ['error' => ['code' => 'service_disabled', 'message' => 'Off.']]),
            self::json(404, ['error' => ['code' => 'not_in_room', 'message' => 'Not here.']]),
        );

        foreach ([
            [fn () => $live->audioRooms->open(['identity' => 'teacher-3']), ConflictException::class, 'host_already_hosting'],
            [fn () => $live->audioRooms->mute(self::ID, 'student-42'), ConflictException::class, 'no_microphone'],
            [fn () => $live->audioRooms->join(self::ID, 'student-42'), RateLimitException::class, 'too_many_rooms'],
            [fn () => $live->audioRooms->open(['identity' => 'teacher-3'], seats: 99), ValidationException::class, 'validation_failed'],
            [fn () => $live->audioRooms->list(), ForbiddenException::class, 'service_disabled'],
            [fn () => $live->audioRooms->mute(self::ID, 'ghost'), NotFoundException::class, 'not_in_room'],
        ] as [$call, $class, $code]) {
            try {
                $call();
                self::fail("expected {$class}");
            } catch (\PiShift\Live\Exceptions\PiShiftLiveException $e) {
                self::assertInstanceOf($class, $e);
                self::assertSame($code, $e->errorCode);
            }
        }
    }

    public function test_every_documented_audio_room_webhook_parses_into_a_typed_event(): void
    {
        $spec = Yaml::parseFile(__DIR__.'/Fixtures/openapi.yaml');
        $events = array_filter(array_keys($spec['webhooks']), fn (string $e) => str_starts_with($e, 'audio_room.'));
        self::assertCount(2, $events);

        foreach ($events as $name) {
            $example = $spec['webhooks'][$name]['post']['requestBody']['content']['application/json']['example'];
            $body = json_encode($example, JSON_THROW_ON_ERROR);
            $t = time();
            $event = Webhook::verify($body, "t={$t},v1=".hash_hmac('sha256', "{$t}.{$body}", 'whsec_x'), 'whsec_x');

            self::assertSame($name, $event->event);
            self::assertTrue($event->isAudioRoom(), $name);
            self::assertFalse($event->isLive(), $name);
            self::assertNotNull($event->audioRoom, $name);
            self::assertSame($example['audio_room']['id'], $event->audioRoom->id, $name);
            self::assertSame($example['audio_room']['room'], $event->room, $name);
        }

        $closed = WebhookEvent::fromArray($spec['webhooks']['audio_room.closed']['post']['requestBody']['content']['application/json']['example']);
        self::assertSame(WebhookEvent::AUDIO_ROOM_CLOSED, $closed->event);
        self::assertSame('closed', $closed->audioRoom?->closeReason);
        self::assertSame(140, $closed->audioRoom->peakListeners);
    }
}
