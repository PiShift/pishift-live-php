<?php

declare(strict_types=1);

namespace PiShift\Live\Tests;

use GuzzleHttp\Client as Guzzle;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase as Base;
use PiShift\Live\Client;
use Psr\Http\Message\RequestInterface;

abstract class TestCase extends Base
{
    /** @var list<array{request: RequestInterface}> */
    protected array $history = [];

    protected MockHandler $mock;

    /** A client whose HTTP calls answer from the queue, recording each request. */
    protected function client(Response ...$responses): Client
    {
        $this->history = [];
        $this->mock = new MockHandler($responses);
        $stack = HandlerStack::create($this->mock);
        $stack->push(Middleware::history($this->history));

        return new Client('plk_test_key', 'https://live.test', new Guzzle(['handler' => $stack, 'http_errors' => false]));
    }

    /** @param array<string, mixed>|null $body */
    protected static function json(int $status, ?array $body): Response
    {
        return new Response($status, ['Content-Type' => 'application/json'], $body === null ? '' : json_encode($body, JSON_THROW_ON_ERROR));
    }

    protected function lastRequest(): RequestInterface
    {
        return $this->history[array_key_last($this->history)]['request'];
    }

    /** @return array<string, mixed> */
    protected function lastBody(): array
    {
        return json_decode((string) $this->lastRequest()->getBody(), true, flags: JSON_THROW_ON_ERROR);
    }
}
