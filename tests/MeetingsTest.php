<?php

declare(strict_types=1);

namespace PiShift\Live\Tests;

use DateTimeImmutable;
use PiShift\Live\Data\Meeting;
use PiShift\Live\Data\MeetingParticipant;
use PiShift\Live\Data\WebhookEvent;
use PiShift\Live\Exceptions\ConflictException;
use PiShift\Live\Exceptions\ForbiddenException;
use PiShift\Live\Exceptions\NotFoundException;
use PiShift\Live\Exceptions\RateLimitException;
use PiShift\Live\Exceptions\ValidationException;
use PiShift\Live\Webhook;
use Symfony\Component\Yaml\Yaml;

final class MeetingsTest extends TestCase
{
    private const ID = '01kc7m3q9x2v4b6n8p0r2t4w6y';

    private const JOIN = ['token' => 'jwt', 'url' => 'wss://media.test', 'room' => 'meeting_'.self::ID, 'identity' => 'student-42', 'role' => 'waiting', 'expires_at' => '2026-12-20T12:00:00+00:00'];

    /** @return array<string, mixed> */
    private static function meeting(string $state = 'scheduled', array $extra = []): array
    {
        return [
            'id' => self::ID, 'room' => 'meeting_'.self::ID, 'title' => 'Tajweed, lesson 4', 'state' => $state, 'end_reason' => null,
            'host' => ['identity' => 'teacher-1', 'name' => 'Ustadh Ali'], 'starts_at' => '2026-12-20T10:00:00+00:00', 'duration_minutes' => 45,
            'join_opens_at' => '2026-12-20T09:45:00+00:00', 'join_closes_at' => '2026-12-20T11:45:00+00:00', 'has_passcode' => true,
            'lobby' => true, 'screen_share' => 'everyone', 'metadata' => null, 'participants' => 0, 'peak_participants' => 0,
            'duration_seconds' => 0, 'created_at' => '2026-12-18T08:00:00+00:00', 'started_at' => null, 'ended_at' => null,
            ...$extra,
        ];
    }

    /** @return array<string, mixed> */
    private static function participant(string $status = 'waiting'): array
    {
        return ['identity' => 'student-42', 'name' => 'Aicha', 'status' => $status, 'asked_at' => '2026-12-20T09:59:30+00:00', 'decided_at' => $status === 'waiting' ? null : '2026-12-20T10:00:05+00:00'];
    }

    public function test_schedule_sends_the_meeting_and_returns_it(): void
    {
        $live = $this->client(self::json(201, ['data' => self::meeting()]));

        $meeting = $live->meetings->schedule(
            ['identity' => 'teacher-1', 'name' => 'Ustadh Ali'],
            title: 'Tajweed, lesson 4',
            startsAt: new DateTimeImmutable('2026-12-20T10:00:00Z'),
            durationMinutes: 45,
            passcode: '4821',
            lobby: true,
            screenShare: 'host',
            metadata: ['course' => 'tajweed'],
            idempotencyKey: 'lesson-4',
        );

        $request = $this->lastRequest();
        self::assertSame('POST', $request->getMethod());
        self::assertSame('https://live.test/api/v1/meetings', (string) $request->getUri());
        self::assertSame('lesson-4', $request->getHeaderLine('Idempotency-Key'));
        self::assertSame([
            'host' => ['identity' => 'teacher-1', 'name' => 'Ustadh Ali'], 'title' => 'Tajweed, lesson 4',
            'starts_at' => '2026-12-20T10:00:00+00:00', 'duration_minutes' => 45, 'passcode' => '4821',
            'lobby' => true, 'screen_share' => 'host', 'metadata' => ['course' => 'tajweed'],
        ], $this->lastBody());

        self::assertSame(self::ID, $meeting->id);
        self::assertSame('meeting_'.self::ID, $meeting->room);
        self::assertSame(Meeting::SCHEDULED, $meeting->state);
        self::assertTrue($meeting->isOpen());
        self::assertSame('teacher-1', $meeting->host);
        self::assertSame('Ustadh Ali', $meeting->hostName);
        self::assertSame(45, $meeting->durationMinutes);
        self::assertTrue($meeting->hasPasscode);
        self::assertTrue($meeting->lobby);
        self::assertSame('2026-12-20T09:45:00+00:00', $meeting->joinOpensAt?->format(DATE_ATOM));
        self::assertSame('2026-12-20T11:45:00+00:00', $meeting->joinClosesAt?->format(DATE_ATOM));
    }

    public function test_schedule_without_options_sends_only_what_is_set(): void
    {
        $live = $this->client(self::json(200, ['data' => self::meeting()]));

        $live->meetings->schedule(['identity' => 'teacher-1'], startsAt: '2026-12-20T10:00:00Z');

        self::assertSame(['host' => ['identity' => 'teacher-1'], 'starts_at' => '2026-12-20T10:00:00Z', 'lobby' => false], $this->lastBody());
        self::assertFalse($this->lastRequest()->hasHeader('Idempotency-Key'));
    }

    public function test_update_sends_only_the_given_keys_and_null_clears(): void
    {
        $live = $this->client(self::json(200, ['data' => self::meeting('scheduled', ['has_passcode' => false, 'screen_share' => 'host'])]));

        $meeting = $live->meetings->update(self::ID, ['passcode' => null, 'screen_share' => 'host', 'starts_at' => new DateTimeImmutable('2026-12-21T09:00:00+01:00')]);

        self::assertSame('PATCH', $this->lastRequest()->getMethod());
        self::assertSame('https://live.test/api/v1/meetings/'.self::ID, (string) $this->lastRequest()->getUri());
        self::assertSame(['passcode' => null, 'screen_share' => 'host', 'starts_at' => '2026-12-21T09:00:00+01:00'], $this->lastBody());
        self::assertFalse($meeting->hasPasscode);
        self::assertSame('host', $meeting->screenShare);
    }

    public function test_join_returns_the_way_in_and_says_when_it_waits_in_the_lobby(): void
    {
        $live = $this->client(
            self::json(200, ['data' => self::meeting('live'), 'join' => self::JOIN]),
            self::json(200, ['data' => self::meeting('live'), 'join' => [...self::JOIN, 'identity' => 'teacher-1', 'role' => 'host']]),
        );

        $joined = $live->meetings->join(self::ID, 'student-42', name: 'Aicha', passcode: '4821', ttl: 3600);

        self::assertSame('POST', $this->lastRequest()->getMethod());
        self::assertSame('https://live.test/api/v1/meetings/'.self::ID.'/join', (string) $this->lastRequest()->getUri());
        self::assertSame(['identity' => 'student-42', 'name' => 'Aicha', 'passcode' => '4821', 'ttl' => 3600], $this->lastBody());
        self::assertTrue($joined->isWaiting());
        self::assertSame('meetings', $joined->join->service);
        self::assertSame(['token' => 'jwt', 'url' => 'wss://media.test'], $joined->forClient());

        $host = $live->meetings->join(self::ID, 'teacher-1');
        self::assertSame(['identity' => 'teacher-1'], $this->lastBody());
        self::assertFalse($host->isWaiting());
    }

    public function test_get_cancel_and_end(): void
    {
        $live = $this->client(
            self::json(200, ['data' => self::meeting()]),
            self::json(200, ['data' => self::meeting('cancelled', ['end_reason' => 'cancelled'])]),
            self::json(200, ['data' => self::meeting('ended', ['end_reason' => 'ended', 'duration_seconds' => 2808, 'peak_participants' => 18])]),
        );

        $live->meetings->get(self::ID);
        self::assertSame('GET', $this->lastRequest()->getMethod());
        self::assertSame('https://live.test/api/v1/meetings/'.self::ID, (string) $this->lastRequest()->getUri());

        $cancelled = $live->meetings->cancel(self::ID);
        self::assertSame('POST', $this->lastRequest()->getMethod());
        self::assertSame('https://live.test/api/v1/meetings/'.self::ID.'/cancel', (string) $this->lastRequest()->getUri());
        self::assertSame(Meeting::CANCELLED, $cancelled->state);
        self::assertFalse($cancelled->isOpen());

        $ended = $live->meetings->end(self::ID);
        self::assertSame('https://live.test/api/v1/meetings/'.self::ID.'/end', (string) $this->lastRequest()->getUri());
        self::assertSame(2808, $ended->durationSeconds);
        self::assertSame(18, $ended->peakParticipants);
    }

    public function test_host_controls(): void
    {
        $live = $this->client(
            self::json(200, ['data' => ['muted_participants' => 7]]),
            self::json(200, ['data' => ['identity' => 'student-42', 'muted_tracks' => 1]]),
            self::json(200, ['data' => self::participant('admitted')]),
            self::json(200, ['data' => self::participant('denied')]),
            self::json(200, ['data' => ['identity' => 'student-42', 'status' => 'removed']]),
        );

        self::assertSame(7, $live->meetings->muteAll(self::ID));
        self::assertSame('POST', $this->lastRequest()->getMethod());
        self::assertSame('https://live.test/api/v1/meetings/'.self::ID.'/mute-all', (string) $this->lastRequest()->getUri());

        self::assertSame(1, $live->meetings->mute(self::ID, 'student-42'));
        self::assertSame('https://live.test/api/v1/meetings/'.self::ID.'/participants/student-42/mute', (string) $this->lastRequest()->getUri());

        $admitted = $live->meetings->admit(self::ID, 'student-42');
        self::assertSame('https://live.test/api/v1/meetings/'.self::ID.'/participants/student-42/admit', (string) $this->lastRequest()->getUri());
        self::assertSame(MeetingParticipant::ADMITTED, $admitted->status);
        self::assertSame('2026-12-20T10:00:05+00:00', $admitted->decidedAt?->format(DATE_ATOM));

        $denied = $live->meetings->deny(self::ID, 'student-42');
        self::assertSame('https://live.test/api/v1/meetings/'.self::ID.'/participants/student-42/deny', (string) $this->lastRequest()->getUri());
        self::assertSame(MeetingParticipant::DENIED, $denied->status);

        $live->meetings->removeParticipant(self::ID, 'student-42');
        self::assertSame('DELETE', $this->lastRequest()->getMethod());
        self::assertSame('https://live.test/api/v1/meetings/'.self::ID.'/participants/student-42', (string) $this->lastRequest()->getUri());
    }

    public function test_participants_filters_by_status(): void
    {
        $live = $this->client(self::json(200, ['data' => [self::participant(), self::participant()]]), self::json(200, ['data' => []]));

        $waiting = $live->meetings->participants(self::ID, 'waiting');

        self::assertSame('GET', $this->lastRequest()->getMethod());
        self::assertSame('https://live.test/api/v1/meetings/'.self::ID.'/participants?status=waiting', (string) $this->lastRequest()->getUri());
        self::assertCount(2, $waiting);
        self::assertTrue($waiting[0]->isWaiting());
        self::assertSame('Aicha', $waiting[0]->name);
        self::assertNull($waiting[0]->decidedAt);

        self::assertSame([], $live->meetings->participants(self::ID));
        self::assertSame('https://live.test/api/v1/meetings/'.self::ID.'/participants', (string) $this->lastRequest()->getUri());
    }

    public function test_list_sends_filters_and_pages(): void
    {
        $live = $this->client(self::json(200, ['data' => [self::meeting()], 'meta' => ['current_page' => 1, 'per_page' => 1, 'total' => 3, 'last_page' => 3]]));

        $page = $live->meetings->list(state: 'open', host: 'teacher-1', from: '2026-12-20', perPage: 1);

        self::assertSame('https://live.test/api/v1/meetings?state=open&host=teacher-1&from=2026-12-20&page=1&per_page=1', (string) $this->lastRequest()->getUri());
        self::assertCount(1, $page->meetings);
        self::assertSame(3, $page->lastPage);
        self::assertTrue($page->hasMore());
    }

    public function test_api_errors_become_exceptions(): void
    {
        $live = $this->client(
            self::json(403, ['error' => ['code' => 'wrong_passcode', 'message' => 'Wrong passcode.']]),
            self::json(409, ['error' => ['code' => 'meeting_not_open', 'message' => 'Too early.']]),
            self::json(409, ['error' => ['code' => 'meeting_started', 'message' => 'Started.']]),
            self::json(409, ['error' => ['code' => 'cannot_remove_host', 'message' => 'Host.']]),
            self::json(404, ['error' => ['code' => 'not_found', 'message' => 'Has not asked.']]),
            self::json(422, ['error' => ['code' => 'validation_failed', 'message' => 'Bad.', 'fields' => ['duration_minutes' => ['Min 5.']]]]),
            self::json(429, ['error' => ['code' => 'room_full', 'message' => 'Full.']]),
        );

        foreach ([
            [fn () => $live->meetings->join(self::ID, 'student-42', passcode: '0000'), ForbiddenException::class, 'wrong_passcode'],
            [fn () => $live->meetings->join(self::ID, 'student-42'), ConflictException::class, 'meeting_not_open'],
            [fn () => $live->meetings->cancel(self::ID), ConflictException::class, 'meeting_started'],
            [fn () => $live->meetings->removeParticipant(self::ID, 'teacher-1'), ConflictException::class, 'cannot_remove_host'],
            [fn () => $live->meetings->admit(self::ID, 'ghost'), NotFoundException::class, 'not_found'],
            [fn () => $live->meetings->update(self::ID, ['duration_minutes' => 1]), ValidationException::class, 'validation_failed'],
            [fn () => $live->meetings->join(self::ID, 'student-43'), RateLimitException::class, 'room_full'],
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

    public function test_every_documented_meeting_webhook_parses_into_a_typed_event(): void
    {
        $spec = Yaml::parseFile(__DIR__.'/Fixtures/openapi.yaml');
        $events = array_filter(array_keys($spec['webhooks']), fn (string $e) => str_starts_with($e, 'meeting.'));
        self::assertCount(5, $events);

        foreach ($events as $name) {
            $example = $spec['webhooks'][$name]['post']['requestBody']['content']['application/json']['example'];
            $body = json_encode($example, JSON_THROW_ON_ERROR);
            $t = time();
            $event = Webhook::verify($body, "t={$t},v1=".hash_hmac('sha256', "{$t}.{$body}", 'whsec_x'), 'whsec_x');

            self::assertSame($name, $event->event);
            self::assertTrue($event->isMeeting(), $name);
            self::assertNotNull($event->meeting, $name);
            self::assertSame($example['meeting']['id'], $event->meeting->id, $name);
            self::assertSame($example['meeting']['room'], $event->room, $name);

            if (str_starts_with($name, 'meeting.participant_')) {
                self::assertNotNull($event->meetingParticipant, $name);
                self::assertSame(substr($name, strlen('meeting.participant_')), $event->meetingParticipant->status, $name);
                self::assertSame($example['participant']['identity'], $event->identity(), $name);
            } else {
                self::assertNull($event->meetingParticipant, $name);
                self::assertNull($event->identity(), $name);
            }
        }

        $ended = WebhookEvent::fromArray($spec['webhooks']['meeting.ended']['post']['requestBody']['content']['application/json']['example']);
        self::assertSame(WebhookEvent::MEETING_ENDED, $ended->event);
        self::assertSame('ended', $ended->meeting?->endReason);
        self::assertSame(18, $ended->meeting->peakParticipants);

        $waiting = WebhookEvent::fromArray($spec['webhooks']['meeting.participant_waiting']['post']['requestBody']['content']['application/json']['example']);
        self::assertSame(WebhookEvent::MEETING_PARTICIPANT_WAITING, $waiting->event);
        self::assertTrue($waiting->meetingParticipant?->isWaiting());
    }

    public function test_room_and_call_events_have_none_of_the_service_fields(): void
    {
        $room = WebhookEvent::fromArray(['event' => 'participant_joined', 'room' => ['name' => 'r', 'sid' => 'RM_1'], 'participant' => ['identity' => 'p']]);

        self::assertSame('r', $room->room);
        self::assertSame('RM_1', $room->roomSid);
        self::assertNull($room->stage);
        self::assertNull($room->live);
        self::assertNull($room->audioRoom);
        self::assertNull($room->meeting);
        self::assertNull($room->meetingParticipant);
        self::assertNull($room->reason);
        self::assertFalse($room->isStage() || $room->isLive() || $room->isAudioRoom() || $room->isMeeting());
    }
}
