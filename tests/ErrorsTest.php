<?php

declare(strict_types=1);

namespace PiShift\Live\Tests;

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request;
use PHPUnit\Framework\Attributes\DataProvider;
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

final class ErrorsTest extends TestCase
{
    /** @return iterable<string, array{int, string, class-string<PiShiftLiveException>}> */
    public static function statuses(): iterable
    {
        yield 'auth' => [401, 'unauthenticated', AuthenticationException::class];
        yield 'quota' => [402, 'quota_exceeded', QuotaException::class];
        yield 'forbidden' => [403, 'service_disabled', ForbiddenException::class];
        yield 'not found' => [404, 'not_found', NotFoundException::class];
        yield 'conflict' => [409, 'service_mismatch', ConflictException::class];
        yield 'rate limit' => [429, 'room_full', RateLimitException::class];
        yield 'server' => [503, 'media_unavailable', ServerException::class];
    }

    /** @param class-string<PiShiftLiveException> $class */
    #[DataProvider('statuses')]
    public function test_api_errors_become_typed_exceptions(int $status, string $code, string $class): void
    {
        $live = $this->client(self::json($status, ['error' => ['code' => $code, 'message' => 'Nope.']]));

        try {
            $live->rooms->list();
            self::fail('No exception thrown');
        } catch (PiShiftLiveException $e) {
            self::assertInstanceOf($class, $e);
            self::assertSame($code, $e->errorCode);
            self::assertSame($status, $e->status);
            self::assertSame('Nope.', $e->getMessage());
        }
    }

    public function test_validation_errors_carry_the_fields(): void
    {
        $live = $this->client(self::json(422, ['error' => ['code' => 'validation_failed', 'message' => 'The room field is required.', 'fields' => ['room' => ['The room field is required.']]]]));

        try {
            $live->tokens->create('', 'u', 'viewer');
            self::fail('No exception thrown');
        } catch (ValidationException $e) {
            self::assertSame(['room' => ['The room field is required.']], $e->fields);
        }
    }

    public function test_a_non_json_error_still_throws_with_the_status(): void
    {
        $live = $this->client(new \GuzzleHttp\Psr7\Response(502, [], '<html>Bad gateway</html>'));

        $this->expectException(ServerException::class);
        $this->expectExceptionMessage('PiShift Live returned HTTP 502.');

        $live->rooms->list();
    }

    public function test_network_failures_become_connection_exceptions(): void
    {
        $live = $this->client();
        $this->mock->append(new ConnectException('timed out', new Request('GET', '/')));

        $this->expectException(ConnectionException::class);

        $live->rooms->list();
    }
}
