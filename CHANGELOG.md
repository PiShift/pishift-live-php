# Changelog

## 1.3.0 - unreleased

- Voice agents: `$live->agents->start()`, `stop()` and `list()`, returning typed `Agent` objects; `$live->tokens->create(…, agent: 'support')` has an agent join with the person (`$token->agent`).
- Typed webhooks for `agent.*`: `WebhookEvent` now has `agent`, `action`, `arguments` and `transcript` (`AgentTranscript`), a constant per event and `isAgent()`. `Webhook::verify()` also checks the `agent.action` requests to your actions URL.
- `Usage::$agentMinutes`.

## 1.2.0 - 2026-12-13

- Stage: `$live->stage->get()`, `update()`, `lockSeat()`, `unlockSeat()`, `invite()`, `bring()`, `sendBack()` and `lowerHand()`, returning typed `Stage` and `StageMember` objects. The participant-token endpoints (`/api/v1/stage/...`) are left to participants' apps.
- Lives: `$live->lives->start()` (with an idempotency key), `get()`, `join()`, `end()` and `list()`, returning `Live`, `LiveJoin` and `LivePage`.
- Audio rooms: `$live->audioRooms->open()` (with an idempotency key), `get()`, `join()`, `mute()`, `close()` and `list()`, returning `AudioRoom`, `AudioRoomJoin` and `AudioRoomPage`.
- Meetings: `$live->meetings->schedule()` (with an idempotency key), `get()`, `update()`, `cancel()`, `join()`, `end()`, `muteAll()`, `participants()`, `admit()`, `deny()`, `mute()`, `removeParticipant()` and `list()`, returning `Meeting`, `MeetingJoin`, `MeetingParticipant` and `MeetingPage`.
- Typed webhooks for `stage.*`, `live.*`, `audio_room.*` and `meeting.*`: `WebhookEvent` now has `stage` (`StageChange`), `live`, `audioRoom`, `meeting` and `meetingParticipant`, a constant per event, `isStage()`, `isLive()`, `isAudioRoom()` and `isMeeting()`; `room` is filled in for these events too.

## 1.1.0 - 2026-12-13

- Calls: `$live->calls->start()` (with an idempotency key), `accept()`, `decline()`, `busy()`, `cancel()`, `end()`, `get()` and `list()`, returning typed `Call`, `CallJoin` and `CallPage` objects.
- Typed call webhooks: `WebhookEvent` now has `call`, `push` (`CallPush`, with FCM and APNs fields), `seq`, `actor` and `reason` for `call.*` events, and `isCall()`.

## 1.0.1 - 2026-12-13

- Installs next to Guzzle 8 and `guzzlehttp/psr7` 3 (Laravel 13): the psr7 requirement is now `^2.6 || ^3.0`.

## 1.0.0 - 2026-12-13

- Tokens, rooms (list, close, metadata, data messages, participants, roles, mute), sessions, usage, project and subscription.
- Typed responses and exceptions.
- Webhook verification (HMAC-SHA256 with timestamp tolerance).
- Laravel service provider, facade and webhook middleware.
