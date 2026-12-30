# pishift/live-php

Server library for [PiShift Live](https://api.live.pishift.co): give your app's users participant tokens, manage live rooms, calls, stages, lives, audio rooms, meetings and voice agents, read session history and usage, and verify webhooks. PHP 8.2+, any framework; Laravel gets a service provider, a facade and a webhook middleware.

## Install

```bash
composer require pishift/live-php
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

### Stage

A room's stage says who may publish (on stage) and who only watches or listens (the audience). Lives and audio rooms run on it, through their `room`; it works on any of the project's rooms.

```php
$live->stage->update('class-17', ['seats' => 4, 'sources' => ['microphone']]); // only the keys you pass change
$live->stage->update('class-17', ['seats' => null]);  // an open stage, no numbered seats

$stage = $live->stage->get('class-17');                // Stage: onStage, invited, hands (in order), seats, lockedSeats, sources
foreach ($stage->hands as $hand) { /* $hand->identity, $hand->handRaisedAt */ }

$live->stage->invite('class-17', 'student-42', seat: 2); // their app asks them (stage.invited)
$live->stage->bring('class-17', 'student-42');           // up now, on the lowest free seat; moves someone already up
$live->stage->sendBack('class-17', 'student-42');        // back to the audience, or takes an invitation back
$live->stage->lowerHand('class-17', 'student-43');
$live->stage->lockSeat('class-17', 4);
$live->stage->unlockSeat('class-17', 4);
```

Raising a hand, accepting or refusing an invitation and stepping down (`/api/v1/stage/...`) are called by the participant's **app** with its own participant token, not with the project's API key, so they are not in this server library. The app calls them directly, or your backend acts for the person with the methods above.

### Lives

One host broadcasting to an audience:

```php
$started = $live->lives->start(
    host: ['identity' => 'teacher-3', 'name' => 'Amina'],
    title: 'Maths revision',
    chat: true,                 // viewers may send data messages
    idempotencyKey: $requestId, // a retry returns the same live
);
return $started->forClient();   // the host's app goes on air with this

return $live->lives->join($liveId, 'student-42', name: 'Yacine')->forClient(); // a viewer

$live->stage->bring($started->live->room, 'student-42'); // a co-host, on the live's room
$live->lives->get($liveId);      // state (waiting, live, ended), viewers, peak and total viewers
$live->lives->end($liveId);
$page = $live->lives->list(state: 'open', host: 'teacher-3');
```

### Audio rooms

Audio only: a host, speakers on numbered seats and listeners.

```php
$opened = $live->audioRooms->open(['identity' => 'teacher-3'], title: 'Friday circle', seats: 6, idempotencyKey: $requestId);
return $opened->forClient(); // the host's microphone

return $live->audioRooms->join($roomId, 'student-42')->forClient(); // a listener

$live->stage->bring($opened->audioRoom->room, 'student-42'); // a speaker (microphone only here)
$live->audioRooms->mute($roomId, 'student-42');              // they can unmute; send them back to take the microphone
$live->audioRooms->get($roomId);   // seats, locked seats, speakers, listeners, peaks
$live->audioRooms->close($roomId);
$page = $live->audioRooms->list(state: 'active');
```

### Meetings

Scheduled meetings and classes with an optional passcode, a lobby and host controls. People may join from 15 minutes before the start until an hour after the planned end.

```php
$meeting = $live->meetings->schedule(
    host: ['identity' => 'teacher-1', 'name' => 'Ustadh Ali'],
    title: 'Tajweed, lesson 4',
    startsAt: new DateTimeImmutable('2026-12-20 10:00', new DateTimeZone('UTC')),
    durationMinutes: 45,
    passcode: '4821',
    lobby: true,
    idempotencyKey: $requestId,
);

$joined = $live->meetings->join($meeting->id, 'student-42', name: 'Aicha', passcode: $code);
$joined->isWaiting();          // in the lobby until the host admits them
return $joined->forClient();

$live->meetings->participants($meeting->id, status: 'waiting'); // the lobby
$live->meetings->admit($meeting->id, 'student-42');
$live->meetings->deny($meeting->id, 'student-43');
$live->meetings->mute($meeting->id, 'student-42');
$live->meetings->muteAll($meeting->id);
$live->meetings->removeParticipant($meeting->id, 'student-44');

$live->meetings->update($meeting->id, ['screen_share' => 'host', 'passcode' => null]); // only the keys you pass; null clears
$live->meetings->cancel($meeting->id); // before it starts
$live->meetings->end($meeting->id);    // for everyone
$page = $live->meetings->list(state: 'open', from: '2026-12-20');
```

### Voice agents

An agent you described in the console joins a room, talks with one person, and asks your backend for what it doesn't know:

```php
// The agent joins when the customer does
$token = $live->tokens->create('support-8841', 'customer-42', 'speaker', agent: 'support');
return $token->forClient();

$agent = $live->agents->start('support-8841', 'support'); // or into a room that is already open
$live->agents->stop('support-8841', $agent->id);          // the people stay
$live->agents->list('support-8841');
```

Its questions arrive at your **actions URL**, signed like a webhook. Answer with JSON within 6 seconds:

```php
$event = Webhook::verify(file_get_contents('php://input'), $_SERVER['HTTP_X_PISHIFT_SIGNATURE'] ?? '', getenv('PISHIFT_LIVE_WEBHOOK_SECRET'));

if ($event->action === 'order_status') {
    // identity() is who is really in the room; the arguments are only what they said
    $order = $orders->find($event->arguments['order_number'], customer: $event->identity());
    if ($order === null) {
        http_response_code(404);
        exit(json_encode(['error' => 'No order has this number']));
    }
    echo json_encode(['status' => $order->status]);
}
```

### Errors

Every API error throws a `PiShift\Live\Exceptions\PiShiftLiveException` with `errorCode` (the API's code), `status` and, for validation, `fields`:

| Exception | Status | Typical codes |
|---|---|---|
| `AuthenticationException` | 401 | `unauthenticated` |
| `QuotaException` | 402 | `quota_exceeded`, `subscription_inactive` |
| `ForbiddenException` | 403 | `service_disabled`, `not_in_call`, `not_caller`, `wrong_passcode`, `not_allowed` |
| `NotFoundException` | 404 | `not_found`, `not_in_room` |
| `ConflictException` | 409 | `service_mismatch`, `invalid_transition`, `idempotency_conflict`, `seat_taken`, `stage_full`, `host_already_live`, `meeting_over` |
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

### Stage, live, audio room, meeting and agent webhooks

Each family has typed fields on `WebhookEvent`, and a constant per event (`WebhookEvent::STAGE_JOINED`, `WebhookEvent::MEETING_PARTICIPANT_WAITING`, …):

| Events | Field | Helper |
|---|---|---|
| `stage.hand_raised`, `stage.hand_lowered`, `stage.invited`, `stage.invite_refused`, `stage.invite_cancelled`, `stage.joined`, `stage.left` | `$event->stage` (`StageChange`: `room`, `identity`, `seat`, `by`, `reason`) | `isStage()` |
| `live.started`, `live.ended` | `$event->live` (`Live`) | `isLive()` |
| `audio_room.opened`, `audio_room.closed` | `$event->audioRoom` (`AudioRoom`) | `isAudioRoom()` |
| `meeting.started`, `meeting.ended`, `meeting.participant_waiting`, `meeting.participant_admitted`, `meeting.participant_denied` | `$event->meeting` (`Meeting`) and, for participant events, `$event->meetingParticipant` | `isMeeting()` |
| `agent.started`, `agent.handover`, `agent.ended`, `agent.transcript` | `$event->agent` (`Agent`), `$event->reason` on a handover, `$event->transcript` (`summary`, `messages`) | `isAgent()` |

`$event->room` is the room's name for all of them, and `$event->identity()` is who moved (stage), who asked to join (meeting participant events) or who the agent talks to (agent events).

```php
match ($event->event) {
    WebhookEvent::STAGE_HAND_RAISED => notifyHost($event->room, $event->identity()),
    WebhookEvent::STAGE_JOINED => $event->stage->byApp() ? null : thank($event->identity()),
    WebhookEvent::MEETING_PARTICIPANT_WAITING => showInLobby($event->meeting->id, $event->meetingParticipant),
    WebhookEvent::LIVE_ENDED => saveStats($event->live->id, $event->live->totalViewers),
    default => null,
};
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

`OpenApiCoverageTest` fails when the API gains an operation this library has no method for. Operations called with a participant token (quality reports, a participant's own stage actions) are deliberately left out, and recordings are not covered yet.

## License

MIT. See [LICENSE](LICENSE).
