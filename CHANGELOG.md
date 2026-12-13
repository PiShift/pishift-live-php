# Changelog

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
