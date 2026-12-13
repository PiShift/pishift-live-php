<?php

declare(strict_types=1);

namespace PiShift\Live\Data;

/**
 * A ready push for the phones, on call.ringing (ring) and on call.accepted,
 * call.cancelled and call.missed (stop ringing). Send it with your own FCM
 * and APNs credentials to every device of each identity in $to.
 */
final class CallPush extends Data
{
    /**
     * @param  list<string>  $to  identities whose devices get it
     * @param  array<string, string>  $data  the call details, as strings
     * @param  array<string, mixed>  $fcm  FCM HTTP v1 message fields to merge in (add the token)
     * @param  array<string, mixed>  $apns  APNs request headers and payload
     */
    public function __construct(
        public readonly array $to,
        public readonly array $data,
        public readonly array $fcm,
        public readonly array $apns,
    ) {}

    /** Ringing goes as a VoIP push (for CallKit); stopping as a background push. */
    public function isVoip(): bool
    {
        $headers = is_array($this->apns['headers'] ?? null) ? $this->apns['headers'] : [];

        return ($headers['apns-push-type'] ?? null) === 'voip';
    }

    /** @param array<string, mixed> $a */
    public static function fromArray(array $a): self
    {
        return new self(
            array_values(array_filter(self::arr($a, 'to'), 'is_string')),
            array_map('strval', array_filter(self::arr($a, 'data'), 'is_scalar')),
            self::arr($a, 'fcm'),
            self::arr($a, 'apns'),
        );
    }
}
