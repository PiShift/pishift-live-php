<?php

declare(strict_types=1);

namespace PiShift\Live\Tests;

use PiShift\Live\Data\Stage;
use PiShift\Live\Data\StageChange;
use PiShift\Live\Data\StageMember;
use PiShift\Live\Data\WebhookEvent;
use PiShift\Live\Exceptions\ConflictException;
use PiShift\Live\Exceptions\NotFoundException;
use PiShift\Live\Exceptions\ServerException;
use PiShift\Live\Exceptions\ValidationException;
use PiShift\Live\Webhook;
use Symfony\Component\Yaml\Yaml;

final class StageTest extends TestCase
{
    /** @return array<string, mixed> */
    private static function member(string $identity = 'amina-7', string $status = 'on_stage', ?int $seat = 2, ?string $hand = null): array
    {
        return [
            'identity' => $identity, 'status' => $status, 'seat' => $seat, 'hand_raised_at' => $hand,
            'invited_at' => null, 'on_stage_at' => $status === 'on_stage' ? '2026-12-20T10:00:03.410Z' : null,
        ];
    }

    /** @return array<string, mixed> */
    private static function stage(): array
    {
        return [
            'room' => 'live-1', 'seats' => 4, 'locked_seats' => [4], 'sources' => ['microphone', 'camera'],
            'on_stage' => [self::member()],
            'invited' => [self::member('yacine-2', 'invited', 1)],
            'hands' => [self::member('sara-5', 'audience', null, '2026-12-20T10:00:01+00:00')],
        ];
    }

    public function test_get_returns_the_typed_stage(): void
    {
        $live = $this->client(self::json(200, ['data' => self::stage()]));

        $stage = $live->stage->get('live-1');

        self::assertSame('GET', $this->lastRequest()->getMethod());
        self::assertSame('https://live.test/api/v1/rooms/live-1/stage', (string) $this->lastRequest()->getUri());
        self::assertSame('Bearer plk_test_key', $this->lastRequest()->getHeaderLine('Authorization'));
        self::assertSame('live-1', $stage->room);
        self::assertSame(4, $stage->seats);
        self::assertSame([4], $stage->lockedSeats);
        self::assertSame([Stage::MICROPHONE, Stage::CAMERA], $stage->sources);
        self::assertTrue($stage->onStage[0]->isOnStage());
        self::assertSame(2, $stage->onStage[0]->seat);
        self::assertSame('2026-12-20T10:00:03+00:00', $stage->onStage[0]->onStageAt?->format(DATE_ATOM));
        self::assertSame(StageMember::INVITED, $stage->member('yacine-2')?->status);
        self::assertTrue($stage->member('sara-5')?->hasHandRaised());
        self::assertNull($stage->member('nobody'));
    }

    public function test_an_unused_stage_is_open(): void
    {
        $live = $this->client(self::json(200, ['data' => ['room' => 'r', 'seats' => null, 'locked_seats' => [], 'sources' => ['microphone', 'camera'], 'on_stage' => [], 'invited' => [], 'hands' => []]]));

        $stage = $live->stage->get('r');

        self::assertNull($stage->seats);
        self::assertSame([], $stage->onStage);
    }

    public function test_update_sends_only_the_given_keys_and_null_opens_the_stage(): void
    {
        $live = $this->client(self::json(200, ['data' => self::stage()]), self::json(200, ['data' => self::stage()]));

        $live->stage->update('live 1', ['seats' => 8, 'sources' => ['microphone']]);
        self::assertSame('PATCH', $this->lastRequest()->getMethod());
        self::assertSame('https://live.test/api/v1/rooms/live%201/stage', (string) $this->lastRequest()->getUri());
        self::assertSame(['seats' => 8, 'sources' => ['microphone']], $this->lastBody());

        $live->stage->update('live-1', ['seats' => null]);
        self::assertSame('{"seats":null}', (string) $this->lastRequest()->getBody());
    }

    public function test_seats_lock_and_unlock(): void
    {
        $live = $this->client(self::json(200, ['data' => self::stage()]), self::json(200, ['data' => self::stage()]));

        self::assertSame([4], $live->stage->lockSeat('live-1', 4)->lockedSeats);
        self::assertSame('POST', $this->lastRequest()->getMethod());
        self::assertSame('https://live.test/api/v1/rooms/live-1/stage/seats/4/lock', (string) $this->lastRequest()->getUri());

        $live->stage->unlockSeat('live-1', 4);
        self::assertSame('DELETE', $this->lastRequest()->getMethod());
        self::assertSame('https://live.test/api/v1/rooms/live-1/stage/seats/4/lock', (string) $this->lastRequest()->getUri());
    }

    public function test_invite_and_bring_send_the_seat_only_when_given(): void
    {
        $live = $this->client(
            self::json(200, ['data' => self::member('amina-7', 'invited', 2)]),
            self::json(200, ['data' => self::member('amina-7', 'invited', 1)]),
            self::json(200, ['data' => self::member()]),
            self::json(200, ['data' => self::member('amina-7', 'on_stage', 1)]),
        );

        $invited = $live->stage->invite('live-1', 'amina-7', seat: 2);
        self::assertSame('POST', $this->lastRequest()->getMethod());
        self::assertSame('https://live.test/api/v1/rooms/live-1/stage/amina-7/invite', (string) $this->lastRequest()->getUri());
        self::assertSame(['seat' => 2], $this->lastBody());
        self::assertSame(StageMember::INVITED, $invited->status);

        $live->stage->invite('live-1', 'amina-7');
        self::assertSame('', (string) $this->lastRequest()->getBody());
        self::assertFalse($this->lastRequest()->hasHeader('Content-Type'));

        $brought = $live->stage->bring('live-1', 'amina-7', 2);
        self::assertSame('https://live.test/api/v1/rooms/live-1/stage/amina-7/bring', (string) $this->lastRequest()->getUri());
        self::assertSame(['seat' => 2], $this->lastBody());
        self::assertTrue($brought->isOnStage());

        $live->stage->bring('live-1', 'amina-7');
        self::assertSame('', (string) $this->lastRequest()->getBody());
    }

    public function test_send_back_and_lower_hand(): void
    {
        $live = $this->client(
            self::json(200, ['data' => self::member('amina-7', 'audience', null)]),
            self::json(200, ['data' => self::member('sara-5', 'audience', null)]),
        );

        $back = $live->stage->sendBack('live-1', 'amina-7');
        self::assertSame('POST', $this->lastRequest()->getMethod());
        self::assertSame('https://live.test/api/v1/rooms/live-1/stage/amina-7/send-back', (string) $this->lastRequest()->getUri());
        self::assertSame(StageMember::AUDIENCE, $back->status);
        self::assertNull($back->seat);

        $lowered = $live->stage->lowerHand('live-1', 'sara-5');
        self::assertSame('DELETE', $this->lastRequest()->getMethod());
        self::assertSame('https://live.test/api/v1/rooms/live-1/stage/sara-5/hand', (string) $this->lastRequest()->getUri());
        self::assertFalse($lowered->hasHandRaised());
    }

    public function test_api_errors_become_exceptions(): void
    {
        $live = $this->client(
            self::json(409, ['error' => ['code' => 'seat_taken', 'message' => 'Seat 2 is taken.']]),
            self::json(404, ['error' => ['code' => 'not_in_room', 'message' => 'amina-7 is not in the room.']]),
            self::json(422, ['error' => ['code' => 'validation_failed', 'message' => 'Bad seats.', 'fields' => ['seats' => ['Too many.']]]]),
            self::json(503, ['error' => ['code' => 'media_unavailable', 'message' => 'Down.']]),
        );

        try {
            $live->stage->bring('live-1', 'amina-7', 2);
            self::fail('expected a conflict');
        } catch (ConflictException $e) {
            self::assertSame('seat_taken', $e->errorCode);
        }

        try {
            $live->stage->invite('live-1', 'amina-7');
            self::fail('expected not found');
        } catch (NotFoundException $e) {
            self::assertSame('not_in_room', $e->errorCode);
        }

        try {
            $live->stage->update('live-1', ['seats' => 99]);
            self::fail('expected a validation error');
        } catch (ValidationException $e) {
            self::assertSame(['seats' => ['Too many.']], $e->fields);
        }

        $this->expectException(ServerException::class);
        $live->stage->sendBack('live-1', 'amina-7');
    }

    public function test_every_documented_stage_webhook_parses_into_a_typed_event(): void
    {
        $spec = Yaml::parseFile(__DIR__.'/Fixtures/openapi.yaml');
        $events = array_filter(array_keys($spec['webhooks']), fn (string $e) => str_starts_with($e, 'stage.'));
        self::assertCount(7, $events);

        foreach ($events as $name) {
            $example = $spec['webhooks'][$name]['post']['requestBody']['content']['application/json']['example'];
            $body = json_encode($example, JSON_THROW_ON_ERROR);
            $t = time();
            $event = Webhook::verify($body, "t={$t},v1=".hash_hmac('sha256', "{$t}.{$body}", 'whsec_x'), 'whsec_x');

            self::assertSame($name, $event->event);
            self::assertTrue($event->isStage(), $name);
            self::assertFalse($event->isCall(), $name);
            self::assertNotNull($event->stage, $name);
            self::assertSame($example['room'], $event->room, $name);
            self::assertSame($example['room'], $event->stage->room, $name);
            self::assertSame($example['identity'], $event->identity(), $name);
            self::assertSame($example['seat'], $event->stage->seat, $name);
            self::assertSame($example['by'], $event->stage->by, $name);
            self::assertSame($example['reason'], $event->stage->reason, $name);
            self::assertSame($example['reason'], $event->reason, $name);
            self::assertNull($event->call, $name);
            self::assertNull($event->live, $name);
        }
    }

    public function test_a_stage_webhook_says_whether_the_app_or_the_participant_did_it(): void
    {
        $spec = Yaml::parseFile(__DIR__.'/Fixtures/openapi.yaml');
        $invited = WebhookEvent::fromArray($spec['webhooks']['stage.invited']['post']['requestBody']['content']['application/json']['example']);
        $raised = WebhookEvent::fromArray($spec['webhooks']['stage.hand_raised']['post']['requestBody']['content']['application/json']['example']);

        self::assertSame(WebhookEvent::STAGE_INVITED, $invited->event);
        self::assertTrue($invited->stage?->byApp());
        self::assertSame(StageChange::BY_APP, $invited->stage->by);
        self::assertSame(2, $invited->stage->seat);
        self::assertSame(WebhookEvent::STAGE_HAND_RAISED, $raised->event);
        self::assertFalse($raised->stage?->byApp());
    }
}
