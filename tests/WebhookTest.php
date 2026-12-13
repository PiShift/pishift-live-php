<?php

declare(strict_types=1);

namespace PiShift\Live\Tests;

use Illuminate\Config\Repository;
use Illuminate\Http\Request;
use PHPUnit\Framework\TestCase;
use PiShift\Live\Data\WebhookEvent;
use PiShift\Live\Exceptions\InvalidSignatureException;
use PiShift\Live\Laravel\VerifyPiShiftWebhook;
use PiShift\Live\Webhook;

final class WebhookTest extends TestCase
{
    private const SECRET = 'whsec_test';

    private const BODY = '{"id":"EV_1","event":"participant_joined","created_at":"2026-12-13T13:01:00Z","project":"acme","room":{"name":"class-17","sid":"RM_1"},"participant":{"identity":"student-42","sid":"PA_1","role":"viewer"}}';

    private static function header(int $t, string $secret = self::SECRET, string $body = self::BODY): string
    {
        return "t={$t},v1=".hash_hmac('sha256', "{$t}.{$body}", $secret);
    }

    public function test_a_valid_signature_returns_the_event(): void
    {
        $event = Webhook::verify(self::BODY, self::header(1000), self::SECRET, now: 1100);

        self::assertSame('participant_joined', $event->event);
        self::assertSame('class-17', $event->room);
        self::assertSame('student-42', $event->identity());
        self::assertSame('acme', $event->project);
    }

    public function test_it_matches_what_the_server_signs(): void
    {
        // Same algorithm as pishift-live's WebhookSigner: HMAC-SHA256 of "{t}.{body}".
        self::assertSame(hash_hmac('sha256', '1000.'.self::BODY, self::SECRET), Webhook::sign(self::BODY, 1000, self::SECRET));
    }

    public function test_one_of_several_signatures_may_match(): void
    {
        $header = 't=1000,v1=deadbeef,'.explode(',', self::header(1000))[1];

        self::assertSame('EV_1', Webhook::verify(self::BODY, $header, self::SECRET, now: 1000)->id);
    }

    /** @return iterable<string, array{string, string, int, string}> */
    public static function invalid(): iterable
    {
        yield 'wrong secret' => [self::BODY, self::header(1000, 'whsec_other'), 1000, 'invalid_signature'];
        yield 'tampered body' => [str_replace('viewer', 'host', self::BODY), self::header(1000), 1000, 'invalid_signature'];
        yield 'too old' => [self::BODY, self::header(1000), 1000 + 301, 'timestamp_expired'];
        yield 'from the future' => [self::BODY, self::header(2000), 1000, 'timestamp_expired'];
        yield 'missing header' => [self::BODY, '', 1000, 'invalid_signature'];
        yield 'no v1' => [self::BODY, 't=1000', 1000, 'invalid_signature'];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('invalid')]
    public function test_bad_signatures_are_refused(string $body, string $header, int $now, string $code): void
    {
        try {
            Webhook::verify($body, $header, self::SECRET, now: $now);
            self::fail('No exception thrown');
        } catch (InvalidSignatureException $e) {
            self::assertSame($code, $e->errorCode);
        }
    }

    public function test_an_empty_secret_is_refused(): void
    {
        $this->expectException(InvalidSignatureException::class);

        Webhook::verify(self::BODY, self::header(1000, ''), '', now: 1000);
    }

    public function test_the_laravel_middleware_passes_signed_requests_and_refuses_others(): void
    {
        $middleware = new VerifyPiShiftWebhook(new Repository(['pishift-live' => ['webhook_secret' => self::SECRET]]));

        $signed = Request::create('/webhooks/pishift', 'POST', server: ['HTTP_X_PISHIFT_SIGNATURE' => self::header(time())], content: self::BODY);
        $response = $middleware->handle($signed, function (Request $r) {
            self::assertInstanceOf(WebhookEvent::class, $r->attributes->get('pishift_event'));

            return new \Illuminate\Http\Response('ok');
        });
        self::assertSame(200, $response->getStatusCode());

        $forged = Request::create('/webhooks/pishift', 'POST', server: ['HTTP_X_PISHIFT_SIGNATURE' => self::header(time(), 'whsec_other')], content: self::BODY);
        $response = $middleware->handle($forged, fn () => self::fail('Forged request passed'));
        self::assertSame(401, $response->getStatusCode());
    }
}
