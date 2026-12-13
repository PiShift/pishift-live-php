# pishift/live-php

Server library for [PiShift Live](https://api.live.pishift.co): give your app's users participant tokens, manage live rooms, read session history and usage, and verify webhooks. PHP 8.2+, any framework; Laravel gets a service provider, a facade and a webhook middleware.

## Install

The package is in PiShift's private GitHub. Add the repository, then require it:

```bash
composer config repositories.pishift-live vcs https://github.com/PiShift/pishift-live-php
composer require pishift/live-php:^1.0
```

## Use

```php
use PiShift\Live\Client;

$live = new Client(getenv('PISHIFT_LIVE_KEY')); // the project's API key (plk_…), server-side only

// A token for one person in one room; what they may do comes from the project's role.
$token = $live->tokens->create(room: 'class-17', identity: 'student-42', role: 'viewer', name: 'Aicha');

return response()->json($token->forClient()); // ['token' => …, 'url' => …] for the app
```

The app joins with the token using the PiShift Flutter SDK or any LiveKit client SDK. Never send the API key to an app.

### Rooms

```php
$live->rooms->list();                                     // list<Room>
$live->rooms->participants('class-17');                   // list<Participant>
$live->rooms->updateRole('class-17', 'student-42', 'speaker'); // permissions change live
$live->rooms->mute('class-17', 'student-42', $trackSid);
$live->rooms->sendData('class-17', json_encode(['type' => 'quiz']), topic: 'quiz');
$live->rooms->updateMetadata('class-17', '{"topic":"Fractions"}');
$live->rooms->removeParticipant('class-17', 'student-42');
$live->rooms->delete('class-17');                         // closes it for everyone
```

### Sessions, usage and the project

```php
$page = $live->sessions->list(room: 'class-17', status: 'ended', from: '2026-12-01');
$session = $live->sessions->get($page->sessions[0]->id); // with each participant's time, leave reason and quality

$usage = $live->usage->get('2026-12-01', '2026-12-31');
$usage->participantMinutes;
$usage->minutesFor('calls');

$live->project();      // services, roles, limits
$live->subscription(); // plan and this month's minutes, or null
```

### Calls

Voice and video calls between your users. Start one from your backend; the caller's app joins with the returned token while the callees' phones ring:

```php
$started = $live->calls->start(
    caller: ['identity' => 'user-17', 'name' => 'Amina'],
    callees: [['identity' => 'user-42']],
    video: true,
    idempotencyKey: $requestId, // a retry returns the same call instead of ringing twice
);
return $started->forClient(); // ['token' => …, 'url' => …] for the caller's app

// When a callee taps Answer (or Decline) in your app:
$answered = $live->calls->accept($callId, 'user-42');
return $answered->forClient();
$live->calls->decline($callId, 'user-42');

$live->calls->busy($callId, 'user-42');   // their app knows they are busy
$live->calls->cancel($callId, 'user-17'); // the caller gives up while it rings
$live->calls->end($callId, 'user-17');    // hang up for everyone

$call = $live->calls->get($callId);       // state, people, and every event
$page = $live->calls->list(state: 'live', identity: 'user-42');
```

A call rings for 45 seconds by default (`ringTimeout`, 10 to 120), then ends as `missed`.

### Errors

Every API error throws a `PiShift\Live\Exceptions\PiShiftLiveException` with `errorCode` (the API's code), `status` and, for validation, `fields`:

| Exception | Status | Typical codes |
|---|---|---|
| `AuthenticationException` | 401 | `unauthenticated` |
| `QuotaException` | 402 | `quota_exceeded`, `subscription_inactive` |
| `ForbiddenException` | 403 | `service_disabled`, `not_in_call`, `not_caller` |
| `NotFoundException` | 404 | `not_found` |
| `ConflictException` | 409 | `service_mismatch`, `invalid_transition`, `idempotency_conflict` |
| `ValidationException` | 422 | `validation_failed`, `unknown_role`, `service_unavailable` |
| `RateLimitException` | 429 | `room_full`, `too_many_rooms`, `too_many_requests` |
| `ServerException` | 5xx | `media_unavailable` |
| `ConnectionException` | — | network error or timeout |

```php
try {
    $token = $live->tokens->create('class-17', 'student-42', 'viewer');
} catch (\PiShift\Live\Exceptions\RateLimitException $e) {
    if ($e->errorCode === 'room_full') { /* tell the user */ }
}
```

## Webhooks

PiShift Live signs every webhook with the project's webhook secret (`whsec_…`). Verify with the **raw** body:

```php
use PiShift\Live\Webhook;
use PiShift\Live\Exceptions\InvalidSignatureException;

try {
    $event = Webhook::verify(file_get_contents('php://input'), $_SERVER['HTTP_X_PISHIFT_SIGNATURE'] ?? '', getenv('PISHIFT_LIVE_WEBHOOK_SECRET'));
} catch (InvalidSignatureException $e) {
    http_response_code(401);
    exit;
}

match ($event->event) {
    'participant_joined' => onJoined($event->room, $event->identity()),
    'room_finished' => onFinished($event->room),
    default => null,
};
```

Signatures older than 5 minutes are refused (replays). Use `$event->id` to ignore duplicates: deliveries are retried until your endpoint answers 2xx.

### Call webhooks

`call.ringing`, `call.accepted`, `call.declined`, `call.busy`, `call.missed`, `call.cancelled`, `call.ended` and `call.failed` arrive right after the change, with the call in `$event->call`. Those that should ring or stop a phone carry `$event->push`: send it to every device of each identity in `$push->to` with your own FCM and APNs credentials.

```php
if ($event->isCall()) {
    if ($event->seq <= ($lastSeenSeq[$event->call->id] ?? 0)) {
        return; // stale or duplicate
    }

    if ($push = $event->push) {
        foreach ($push->to as $identity) {
            foreach (devicesOf($identity) as $device) {
                $device->isIos()
                    ? $apns->send($device->token, $push->apns['headers'], $push->apns['payload'], voip: $push->isVoip())
                    : $fcm->send(['token' => $device->token, ...$push->fcm]);
            }
        }
    }
}
```

## Laravel

The service provider is discovered automatically. Set:

```dotenv
PISHIFT_LIVE_KEY=plk_…
PISHIFT_LIVE_WEBHOOK_SECRET=whsec_…
```

```php
use PiShift\Live\Client;
use PiShift\Live\Laravel\VerifyPiShiftWebhook;

Route::post('/live/token', fn (Request $r, Client $live) => $live->tokens->create("class-{$r->class}", (string) $r->user()->id, 'viewer')->forClient());

Route::post('/webhooks/pishift-live', function (Request $request) {
    $event = $request->attributes->get('pishift_event'); // PiShift\Live\Data\WebhookEvent
    // …
    return response()->noContent();
})->middleware(VerifyPiShiftWebhook::class)->withoutMiddleware(VerifyCsrfToken::class);
```

Publish the config with `php artisan vendor:publish --tag=pishift-live-config`.

## Development

```bash
composer install
composer check          # PHPStan level 8 + PHPUnit
composer sync-openapi   # refresh tests/Fixtures/openapi.yaml from the API
PISHIFT_LIVE_URL=… PISHIFT_LIVE_KEY=… php examples/smoke.php   # end-to-end against a server
```

`OpenApiCoverageTest` fails when the API gains an operation this library has no method for.
