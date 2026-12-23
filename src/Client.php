<?php

declare(strict_types=1);

namespace PiShift\Live;

use PiShift\Live\Data\Project;
use PiShift\Live\Data\Subscription;
use PiShift\Live\Resources\Agents;
use PiShift\Live\Resources\AudioRooms;
use PiShift\Live\Resources\Calls;
use PiShift\Live\Resources\Lives;
use PiShift\Live\Resources\Meetings;
use PiShift\Live\Resources\Rooms;
use PiShift\Live\Resources\Sessions;
use PiShift\Live\Resources\Stage;
use PiShift\Live\Resources\Tokens;
use PiShift\Live\Resources\Usage;
use Psr\Http\Client\ClientInterface;

/**
 * PiShift Live from a PHP backend:
 *
 *   $live = new Client(getenv('PISHIFT_LIVE_KEY'));
 *   $token = $live->tokens->create('class-17', 'student-42', 'viewer');
 *   return $token->forClient(); // ['token' => …, 'url' => …] for the app
 */
final class Client
{
    public const DEFAULT_URL = 'https://api.live.pishift.co';

    public readonly Tokens $tokens;

    public readonly Rooms $rooms;

    public readonly Sessions $sessions;

    public readonly Usage $usage;

    public readonly Calls $calls;

    public readonly Stage $stage;

    public readonly Lives $lives;

    public readonly AudioRooms $audioRooms;

    public readonly Meetings $meetings;

    public readonly Agents $agents;

    private readonly HttpClient $http;

    /**
     * @param  string  $apiKey  the project's API key (plk_…); server-side only
     * @param  ClientInterface|null  $http  any PSR-18 client (defaults to Guzzle)
     */
    public function __construct(string $apiKey, string $baseUrl = self::DEFAULT_URL, ?ClientInterface $http = null, float $timeout = 10.0)
    {
        $this->http = new HttpClient($apiKey, $baseUrl, $http, timeout: $timeout);
        $this->tokens = new Tokens($this->http);
        $this->rooms = new Rooms($this->http);
        $this->sessions = new Sessions($this->http);
        $this->usage = new Usage($this->http);
        $this->calls = new Calls($this->http);
        $this->stage = new Stage($this->http);
        $this->lives = new Lives($this->http);
        $this->audioRooms = new AudioRooms($this->http);
        $this->meetings = new Meetings($this->http);
        $this->agents = new Agents($this->http);
    }

    /** The project this key belongs to, with its services, roles and limits. */
    public function project(): Project
    {
        $response = $this->http->request('GET', '/api/v1/project');

        return Project::fromArray(is_array($response['data'] ?? null) ? $response['data'] : []);
    }

    /** The project's plan and this month's usage, or null without a subscription. */
    public function subscription(): ?Subscription
    {
        $response = $this->http->request('GET', '/api/v1/subscription');

        return is_array($response['data'] ?? null) ? Subscription::fromArray($response['data']) : null;
    }
}
