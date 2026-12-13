<?php

declare(strict_types=1);

namespace PiShift\Live;

use PiShift\Live\Data\WebhookEvent;
use PiShift\Live\Exceptions\InvalidSignatureException;

/**
 * Verifies webhooks from PiShift Live. Pass the raw body exactly as received:
 *
 *   $event = Webhook::verify(file_get_contents('php://input'), $_SERVER['HTTP_X_PISHIFT_SIGNATURE'] ?? '', $secret);
 *
 * The header is "t=<unix seconds>,v1=<hex HMAC-SHA256 of "{t}.{body}">".
 */
final class Webhook
{
    /** Seconds a signature stays valid; older deliveries are refused as replays. */
    public const TOLERANCE = 300;

    /**
     * @param  string  $secret  the project's webhook secret (whsec_…)
     *
     * @throws InvalidSignatureException
     */
    public static function verify(string $body, string $signatureHeader, string $secret, int $tolerance = self::TOLERANCE, ?int $now = null): WebhookEvent
    {
        if ($secret === '') {
            throw new InvalidSignatureException('No webhook secret configured.', 'invalid_signature');
        }

        $timestamp = null;
        $signatures = [];
        foreach (explode(',', $signatureHeader) as $part) {
            [$key, $value] = array_pad(explode('=', trim($part), 2), 2, '');
            if ($key === 't' && ctype_digit($value)) {
                $timestamp = (int) $value;
            } elseif ($key === 'v1' && $value !== '') {
                $signatures[] = $value;
            }
        }

        if ($timestamp === null || $signatures === []) {
            throw new InvalidSignatureException('The X-PiShift-Signature header is missing or malformed.', 'invalid_signature');
        }

        if (abs(($now ?? time()) - $timestamp) > $tolerance) {
            throw new InvalidSignatureException('The webhook timestamp is too old.', 'timestamp_expired');
        }

        $expected = self::sign($body, $timestamp, $secret);
        $valid = array_filter($signatures, fn (string $s) => hash_equals($expected, $s));

        if ($valid === []) {
            throw new InvalidSignatureException('The webhook signature does not match.', 'invalid_signature');
        }

        $data = json_decode($body, true);

        if (! is_array($data)) {
            throw new InvalidSignatureException('The webhook body is not JSON.', 'invalid_body');
        }

        return WebhookEvent::fromArray($data);
    }

    /** The hex signature for a body (what PiShift Live puts in v1). */
    public static function sign(string $body, int $timestamp, string $secret): string
    {
        return hash_hmac('sha256', "{$timestamp}.{$body}", $secret);
    }
}
