<?php

declare(strict_types=1);

namespace PiShift\Live\Tests;

use PiShift\Live\Data\Call;
use PiShift\Live\Data\WebhookEvent;
use PiShift\Live\Exceptions\ConflictException;
use PiShift\Live\Exceptions\NotFoundException;
use PiShift\Live\Webhook;
use Symfony\Component\Yaml\Yaml;

final class CallsTest extends TestCase
{
    private const ID = '01kc4m8yq5r2t7v9w3x6z8a1b0';

    /** @return array<string, mixed> */
    private static function call(string $state = 'ringing', array $extra = []): array
    {
        return [
            'id' => self::ID, 'state' => $state, 'end_reason' => null, 'video' => true, 'room' => 'call_'.self::ID,
            'caller' => 'user-17', 'answered_by' => null, 'metadata' => ['topic' => 'Homework'], 'ring_timeout_seconds' => 45,
            'ring_expires_at' => '2026-12-13T14:00:45+00:00', 'seq' => 1,
            'participants' => [
                ['identity' => 'user-17', 'name' => 'Amina', 'is_caller' => true, 'status' => 'accepted', 'responded_at' => null, 'joined_at' => null, 'left_at' => null],
                ['identity' => 'user-42', 'name' => null, 'is_caller' => false, 'status' => 'ringing', 'responded_at' => null, 'joined_at' => null, 'left_at' => null],
            ],
            'created_at' => '2026-12-13T14:00:00+00:00', 'accepted_at' => null, 'ended_at' => null,
            ...$extra,
        ];
    }

    private const JOIN = ['token' => 'jwt', 'url' => 'wss://media.test', 'room' => 'call_'.self::ID, 'identity' => 'user-17', 'expires_at' => '2026-12-13T20:00:00+00:00'];

    public function test_start_sends_the_call_and_returns_it_with_the_callers_join(): void
    {
        $live = $this->client(self::json(201, ['data' => self::call(), 'join' => self::JOIN]));

        $started = $live->calls->start(['identity' => 'user-17', 'name' => 'Amina'], [['identity' => 'user-42']], video: true, metadata: ['topic' => 'Homework'], ringTimeout: 30, idempotencyKey: 'order-9');

        $request = $this->lastRequest();
        self::assertSame('POST', $request->getMethod());
        self::assertSame('https://live.test/api/v1/calls', (string) $request->getUri());
        self::assertSame('order-9', $request->getHeaderLine('Idempotency-Key'));
        self::assertSame([
            'caller' => ['identity' => 'user-17', 'name' => 'Amina'], 'callees' => [['identity' => 'user-42']],
            'video' => true, 'metadata' => ['topic' => 'Homework'], 'ring_timeout' => 30,
        ], $this->lastBody());

        self::assertSame(self::ID, $started->call->id);
        self::assertSame(Call::RINGING, $started->call->state);
        self::assertTrue($started->call->isLive());
        self::assertSame('Amina', $started->call->participant('user-17')?->name);
        self::assertSame(['user-42'], array_map(fn ($p) => $p->identity, $started->call->callees()));
        self::assertSame(['topic' => 'Homework'], $started->call->metadata);
        self::assertSame('2026-12-13T14:00:45+00:00', $started->call->ringExpiresAt?->format(DATE_ATOM));
        self::assertSame(['token' => 'jwt', 'url' => 'wss://media.test'], $started->forClient());
        self::assertSame('calls', $started->join?->service);
        self::assertNull($started->call->events);
    }

    public function test_start_without_options_sends_only_what_is_set_and_no_idempotency_header(): void
    {
        $live = $this->client(self::json(201, ['data' => self::call('busy'), 'join' => null]));

        $started = $live->calls->start(['identity' => 'a'], [['identity' => 'b']]);

        self::assertSame(['caller' => ['identity' => 'a'], 'callees' => [['identity' => 'b']], 'video' => false], $this->lastBody());
        self::assertFalse($this->lastRequest()->hasHeader('Idempotency-Key'));
        self::assertNull($started->join);
        self::assertNull($started->forClient());
        self::assertFalse($started->call->isLive());
    }

    public function test_accept_returns_the_callees_join(): void
    {
        $live = $this->client(self::json(200, ['data' => self::call('accepted', ['answered_by' => 'user-42']), 'join' => [...self::JOIN, 'identity' => 'user-42']]));

        $accepted = $live->calls->accept(self::ID, 'user-42');

        self::assertSame('https://live.test/api/v1/calls/'.self::ID.'/accept', (string) $this->lastRequest()->getUri());
        self::assertSame(['identity' => 'user-42'], $this->lastBody());
        self::assertSame('user-42', $accepted->call->answeredBy);
        self::assertSame('user-42', $accepted->join?->identity);
    }

    public function test_the_other_actions_post_the_identity_and_return_the_call(): void
    {
        $live = $this->client(
            self::json(200, ['data' => self::call('declined', ['end_reason' => 'declined']), 'join' => null]),
            self::json(200, ['data' => self::call('busy'), 'join' => null]),
            self::json(200, ['data' => self::call('cancelled'), 'join' => null]),
            self::json(200, ['data' => self::call('ended', ['end_reason' => 'ended_by_participant']), 'join' => null]),
        );

        foreach (['decline' => 'declined', 'busy' => 'busy', 'cancel' => 'cancelled', 'end' => 'ended'] as $action => $state) {
            $call = $live->calls->{$action}(self::ID, 'user-42');
            self::assertSame('https://live.test/api/v1/calls/'.self::ID.'/'.$action, (string) $this->lastRequest()->getUri());
            self::assertSame(['identity' => 'user-42'], $this->lastBody());
            self::assertSame($state, $call->state);
        }
    }

    public function test_get_returns_the_call_with_its_events(): void
    {
        $live = $this->client(self::json(200, ['data' => self::call('missed', [
            'end_reason' => 'no_answer',
            'events' => [
                ['seq' => 1, 'type' => 'ringing', 'identity' => 'user-17', 'state' => 'ringing', 'data' => ['callees' => ['user-42']], 'at' => '2026-12-13T14:00:00+00:00'],
                ['seq' => 2, 'type' => 'missed', 'identity' => null, 'state' => 'missed', 'data' => ['reason' => 'no_answer'], 'at' => '2026-12-13T14:00:45+00:00'],
            ],
        ])]));

        $call = $live->calls->get(self::ID);

        self::assertSame('GET', $this->lastRequest()->getMethod());
        self::assertSame('no_answer', $call->endReason);
        self::assertCount(2, $call->events ?? []);
        self::assertNull($call->events[1]->identity);
        self::assertSame(['reason' => 'no_answer'], $call->events[1]->data);
    }

    public function test_list_sends_filters_and_pages(): void
    {
        $live = $this->client(self::json(200, ['data' => [self::call()], 'meta' => ['current_page' => 1, 'per_page' => 20, 'total' => 21, 'last_page' => 2]]));

        $page = $live->calls->list(state: 'live', identity: 'user-42', from: '2026-12-01', perPage: 20);

        self::assertSame('https://live.test/api/v1/calls?state=live&identity=user-42&from=2026-12-01&page=1&per_page=20', (string) $this->lastRequest()->getUri());
        self::assertCount(1, $page->calls);
        self::assertTrue($page->hasMore());
    }

    public function test_api_errors_become_exceptions(): void
    {
        $live = $this->client(
            self::json(409, ['error' => ['code' => 'invalid_transition', 'message' => 'The call is already over.']]),
            self::json(404, ['error' => ['code' => 'not_found', 'message' => 'No such call.']]),
        );

        try {
            $live->calls->accept(self::ID, 'user-42');
            self::fail('expected a conflict');
        } catch (ConflictException $e) {
            self::assertSame('invalid_transition', $e->errorCode);
        }

        $this->expectException(NotFoundException::class);
        $live->calls->get(self::ID);
    }

    public function test_every_documented_call_webhook_parses_into_a_typed_event(): void
    {
        $spec = Yaml::parseFile(__DIR__.'/Fixtures/openapi.yaml');
        $events = array_filter(array_keys($spec['webhooks']), fn (string $e) => str_starts_with($e, 'call.'));
        self::assertCount(8, $events);

        foreach ($events as $name) {
            $body = json_encode($spec['webhooks'][$name]['post']['requestBody']['content']['application/json']['example'], JSON_THROW_ON_ERROR);
            $t = time();
            $event = Webhook::verify($body, "t={$t},v1=".hash_hmac('sha256', "{$t}.{$body}", 'whsec_x'), 'whsec_x');

            self::assertTrue($event->isCall(), $name);
            self::assertSame($name, $event->event);
            self::assertNotNull($event->call, $name);
            self::assertSame($event->call->seq, $event->seq, $name);
            self::assertSame($event->actor, $event->identity(), $name);
        }
    }

    public function test_a_ringing_webhook_carries_a_voip_push_for_the_callees(): void
    {
        $spec = Yaml::parseFile(__DIR__.'/Fixtures/openapi.yaml');
        $example = $spec['webhooks']['call.ringing']['post']['requestBody']['content']['application/json']['example'];
        $event = WebhookEvent::fromArray($example);

        self::assertSame(WebhookEvent::CALL_RINGING, $event->event);
        self::assertSame(['user-42'], $event->push?->to);
        self::assertTrue($event->push->isVoip());
        self::assertSame('pishift.call', $event->push->data['type']);
        self::assertSame('high', $event->push->fcm['android']['priority']);

        $stop = WebhookEvent::fromArray($spec['webhooks']['call.accepted']['post']['requestBody']['content']['application/json']['example']);
        self::assertFalse($stop->push?->isVoip());

        $ended = WebhookEvent::fromArray($spec['webhooks']['call.ended']['post']['requestBody']['content']['application/json']['example']);
        self::assertNull($ended->push);
        self::assertSame('ended_by_participant', $ended->reason);
    }

    public function test_room_events_have_no_call_fields(): void
    {
        $event = WebhookEvent::fromArray(['event' => 'participant_joined', 'room' => ['name' => 'r'], 'participant' => ['identity' => 'p']]);

        self::assertFalse($event->isCall());
        self::assertNull($event->call);
        self::assertNull($event->seq);
        self::assertSame('p', $event->identity());
    }
}
