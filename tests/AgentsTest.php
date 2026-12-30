<?php

declare(strict_types=1);

namespace PiShift\Live\Tests;

use PiShift\Live\Data\Agent;
use PiShift\Live\Data\WebhookEvent;
use PiShift\Live\Exceptions\ConflictException;
use PiShift\Live\Exceptions\RateLimitException;
use PiShift\Live\Exceptions\ServerException;
use PiShift\Live\Exceptions\ValidationException;
use PiShift\Live\Webhook;
use Symfony\Component\Yaml\Yaml;

final class AgentsTest extends TestCase
{
    private const ID = '01kc4q1m2n3b4v5c6x7z8a9s0d';

    /** @return array<string, mixed> */
    private static function agent(string $status = 'starting', array $extra = []): array
    {
        return [
            'id' => self::ID, 'agent' => 'support', 'room' => 'support-8841', 'status' => $status, 'identity' => null,
            'end_reason' => null, 'error' => null, 'created_at' => '2026-12-24T09:00:00+00:00',
            'started_at' => null, 'handed_over_at' => null, 'ended_at' => null, ...$extra,
        ];
    }

    public function test_a_token_asks_for_an_agent_and_says_how_it_is(): void
    {
        $live = $this->client(self::json(201, ['data' => [
            'token' => 'jwt', 'url' => 'wss://media.test', 'room' => 'support-8841', 'identity' => 'customer-42',
            'role' => 'speaker', 'service' => 'rooms', 'expires_at' => '2026-12-24T10:00:00+00:00', 'agent' => self::agent('waiting'),
        ]]));

        $token = $live->tokens->create('support-8841', 'customer-42', 'speaker', agent: 'support');

        self::assertSame(['room' => 'support-8841', 'identity' => 'customer-42', 'role' => 'speaker', 'agent' => 'support'], $this->lastBody());
        self::assertSame(Agent::WAITING, $token->agent?->status);
        self::assertSame(['token' => 'jwt', 'url' => 'wss://media.test'], $token->forClient());
    }

    public function test_start_stop_and_list(): void
    {
        $live = $this->client(
            self::json(201, ['data' => self::agent()]),
            self::json(200, ['data' => self::agent('ended', ['end_reason' => 'removed', 'ended_at' => '2026-12-24T09:05:00+00:00'])]),
            self::json(200, ['data' => [self::agent('active', ['identity' => 'agent-AJ_1'])]]),
        );

        $agent = $live->agents->start('support/8841', 'support');
        self::assertSame('POST https://live.test/api/v1/rooms/support%2F8841/agents', $this->lastRequest()->getMethod().' '.$this->lastRequest()->getUri());
        self::assertSame(['agent' => 'support'], $this->lastBody());
        self::assertTrue($agent->isOpen());

        $gone = $live->agents->stop('support-8841', $agent->id);
        self::assertSame('DELETE https://live.test/api/v1/rooms/support-8841/agents/'.self::ID, $this->lastRequest()->getMethod().' '.$this->lastRequest()->getUri());
        self::assertFalse($gone->isOpen());
        self::assertSame('removed', $gone->endReason);

        $agents = $live->agents->list('support-8841');
        self::assertSame('GET', $this->lastRequest()->getMethod());
        self::assertSame(['agent-AJ_1'], array_map(fn (Agent $a) => $a->identity, $agents));
    }

    public function test_refusals_are_typed(): void
    {
        foreach ([
            [409, 'agent_already_in_room', ConflictException::class],
            [422, 'unknown_agent', ValidationException::class],
            [429, 'too_many_agents', RateLimitException::class],
            [503, 'agent_unavailable', ServerException::class],
        ] as [$status, $code, $class]) {
            try {
                $this->client(self::json($status, ['error' => ['code' => $code, 'message' => 'No.']]))->agents->start('r', 'support');
                self::fail($code);
            } catch (\PiShift\Live\Exceptions\PiShiftLiveException $e) {
                self::assertInstanceOf($class, $e);
                self::assertSame($code, $e->errorCode);
            }
        }
    }

    public function test_usage_counts_agent_minutes_apart(): void
    {
        $usage = $this->client(self::json(200, ['data' => ['totals' => ['participant_minutes' => 10, 'agent_minutes' => 4.5]]]))->usage->get();

        self::assertSame([10.0, 4.5], [$usage->participantMinutes, $usage->agentMinutes]);
    }

    public function test_an_action_says_who_asks_and_what_they_said(): void
    {
        $event = self::deliver('agent.action');

        self::assertTrue($event->isAgent());
        self::assertSame('order_status', $event->action);
        self::assertSame(['order_number' => '4512'], $event->arguments);
        self::assertSame('customer-42', $event->identity());
        self::assertSame('support-8841', $event->room);
        self::assertNull($event->transcript);

        self::assertNull(self::deliver('agent.action', ['participant' => null])->identity());
    }

    public function test_every_agent_webhook_carries_its_agent(): void
    {
        foreach ([WebhookEvent::AGENT_STARTED, WebhookEvent::AGENT_HANDOVER, WebhookEvent::AGENT_ENDED, WebhookEvent::AGENT_TRANSCRIPT] as $name) {
            $event = self::deliver($name);
            self::assertSame($name, $event->event);
            self::assertSame(self::ID, $event->agent?->id, $name);
        }

        self::assertNotNull(self::deliver('agent.handover')->reason);

        $transcript = self::deliver('agent.transcript')->transcript;
        self::assertNotNull($transcript?->summary);
        self::assertContains($transcript->messages[0]['role'], ['agent', 'person']);
        self::assertFalse($transcript->messages[0]['interrupted']);
    }

    /** @param array<string, mixed> $with */
    private static function deliver(string $name, array $with = []): WebhookEvent
    {
        $spec = Yaml::parseFile(__DIR__.'/Fixtures/openapi.yaml');
        $body = json_encode([...$spec['webhooks'][$name]['post']['requestBody']['content']['application/json']['example'], ...$with], JSON_THROW_ON_ERROR);
        $t = time();

        return Webhook::verify($body, "t={$t},v1=".hash_hmac('sha256', "{$t}.{$body}", 'whsec_x'), 'whsec_x');
    }
}
