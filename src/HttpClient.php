<?php

declare(strict_types=1);

namespace PiShift\Live;

use GuzzleHttp\Client as Guzzle;
use GuzzleHttp\Psr7\HttpFactory;
use PiShift\Live\Exceptions\AuthenticationException;
use PiShift\Live\Exceptions\ConflictException;
use PiShift\Live\Exceptions\ConnectionException;
use PiShift\Live\Exceptions\ForbiddenException;
use PiShift\Live\Exceptions\NotFoundException;
use PiShift\Live\Exceptions\PiShiftLiveException;
use PiShift\Live\Exceptions\QuotaException;
use PiShift\Live\Exceptions\RateLimitException;
use PiShift\Live\Exceptions\ServerException;
use PiShift\Live\Exceptions\ValidationException;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamFactoryInterface;

/** Sends authenticated JSON requests and turns API errors into typed exceptions. */
final class HttpClient
{
    public const VERSION = '1.2.0';

    private ClientInterface $http;

    private RequestFactoryInterface $requests;

    private StreamFactoryInterface $streams;

    public function __construct(
        private readonly string $apiKey,
        private readonly string $baseUrl = Client::DEFAULT_URL,
        ?ClientInterface $http = null,
        ?RequestFactoryInterface $requests = null,
        ?StreamFactoryInterface $streams = null,
        float $timeout = 10.0,
    ) {
        if ($apiKey === '') {
            throw new \InvalidArgumentException('A PiShift Live API key is required.');
        }

        $factory = new HttpFactory;
        $this->http = $http ?? new Guzzle(['timeout' => $timeout, 'connect_timeout' => min(5.0, $timeout), 'http_errors' => false]);
        $this->requests = $requests ?? $factory;
        $this->streams = $streams ?? $factory;
    }

    /**
     * @param  array<string, scalar|null>  $query
     * @param  array<string, mixed>|null  $body
     * @param  array<string, string>  $headers  extra headers, e.g. Idempotency-Key
     * @return array<string, mixed>|null the decoded JSON, null for 204
     */
    public function request(string $method, string $path, array $query = [], ?array $body = null, array $headers = []): ?array
    {
        $query = array_filter($query, fn ($v) => $v !== null && $v !== '');
        $url = rtrim($this->baseUrl, '/').$path.($query === [] ? '' : '?'.http_build_query($query));

        $request = $this->requests->createRequest($method, $url)
            ->withHeader('Authorization', 'Bearer '.$this->apiKey)
            ->withHeader('Accept', 'application/json')
            ->withHeader('User-Agent', 'pishift-live-php/'.self::VERSION);

        foreach ($headers as $name => $value) {
            $request = $request->withHeader($name, $value);
        }

        if ($body !== null) {
            $json = json_encode($body, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            $request = $request->withHeader('Content-Type', 'application/json')->withBody($this->streams->createStream($json));
        }

        try {
            $response = $this->http->sendRequest($request);
        } catch (ClientExceptionInterface $e) {
            throw new ConnectionException('Could not reach PiShift Live: '.$e->getMessage(), 'connection_failed', 0, [], $e);
        }

        return $this->decode($response);
    }

    /** @return array<string, mixed>|null */
    private function decode(ResponseInterface $response): ?array
    {
        $status = $response->getStatusCode();
        $raw = (string) $response->getBody();
        $json = $raw === '' ? null : json_decode($raw, true);

        if ($status >= 200 && $status < 300) {
            return is_array($json) ? $json : null;
        }

        $error = is_array($json) && is_array($json['error'] ?? null) ? $json['error'] : [];
        $code = is_string($error['code'] ?? null) ? $error['code'] : 'http_'.$status;
        $message = is_string($error['message'] ?? null) ? $error['message'] : "PiShift Live returned HTTP {$status}.";
        /** @var array<string, list<string>> $fields */
        $fields = is_array($error['fields'] ?? null) ? $error['fields'] : [];

        $class = match (true) {
            $status === 401 => AuthenticationException::class,
            $status === 402 => QuotaException::class,
            $status === 403 => ForbiddenException::class,
            $status === 404 => NotFoundException::class,
            $status === 409 => ConflictException::class,
            $status === 422 => ValidationException::class,
            $status === 429 => RateLimitException::class,
            $status >= 500 => ServerException::class,
            default => PiShiftLiveException::class,
        };

        throw new $class($message, $code, $status, $fields);
    }
}
