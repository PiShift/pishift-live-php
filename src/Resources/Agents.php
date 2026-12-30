<?php

declare(strict_types=1);

namespace PiShift\Live\Resources;

use PiShift\Live\Data\Agent;

/**
 * Voice agents in rooms. You describe an agent in the console and name it here
 * by its key.
 *
 *   $token = $live->tokens->create('support-8841', 'customer-42', 'speaker', agent: 'support'); // joins with the person
 *   $agent = $live->agents->start('support-8841', 'support');                                   // or into an open room
 *   $live->agents->stop('support-8841', $agent->id);
 */
final class Agents extends Resource
{
    /**
     * The room's latest 50 agents, newest first, those that left included.
     *
     * @return list<Agent>
     */
    public function list(string $room): array
    {
        $response = $this->http->request('GET', $this->path($room));

        return array_map(Agent::fromArray(...), array_values(self::data($response)));
    }

    /**
     * Sends an agent into a room that is already open. It is "starting" for a
     * second or two, then "active" (the agent.started webhook).
     *
     * @param  string  $agent  the agent's key in the console, e.g. "support"
     */
    public function start(string $room, string $agent): Agent
    {
        return Agent::fromArray(self::data($this->http->request('POST', $this->path($room), body: ['agent' => $agent])));
    }

    /**
     * Takes an agent out; the people stay. Doing it again changes nothing.
     *
     * @param  string  $agentId  the agent's `id` in this room, not its key
     */
    public function stop(string $room, string $agentId): Agent
    {
        return Agent::fromArray(self::data($this->http->request('DELETE', $this->path($room).'/'.self::segment($agentId))));
    }

    private function path(string $room): string
    {
        return '/api/v1/rooms/'.self::segment($room).'/agents';
    }
}
