<?php

/**
 * End-to-end check against a running PiShift Live:
 *   PISHIFT_LIVE_URL=… PISHIFT_LIVE_KEY=plk_… php examples/smoke.php
 */

declare(strict_types=1);

require __DIR__.'/../vendor/autoload.php';

use PiShift\Live\Client;
use PiShift\Live\Exceptions\NotFoundException;
use PiShift\Live\Exceptions\ValidationException;

$live = new Client((string) getenv('PISHIFT_LIVE_KEY'), (string) (getenv('PISHIFT_LIVE_URL') ?: Client::DEFAULT_URL));
$room = 'smoke-'.bin2hex(random_bytes(3));
$ok = fn (string $what) => print("ok  {$what}\n");

$project = $live->project();
$ok("project {$project->slug}: services ".implode(',', array_keys($project->services)).', roles '.implode(',', array_keys($project->roles)));

$token = $live->tokens->create($room, 'smoke-host', 'host', name: 'Smoke', ttl: 600);
$ok("token for {$token->room} ({$token->service}), expires {$token->expiresAt?->format(DATE_ATOM)}");

$rooms = array_map(fn ($r) => $r->name, $live->rooms->list());
in_array($room, $rooms, true) || throw new RuntimeException("room {$room} not listed");
$ok('room listed among '.count($rooms));

$updated = $live->rooms->updateMetadata($room, '{"topic":"smoke"}');
$updated->metadata === '{"topic":"smoke"}' || throw new RuntimeException('metadata not set');
$ok('metadata set');

$ok('participants now: '.count($live->rooms->participants($room)));

try {
    $live->tokens->create($room, 'x', 'no-such-role');
} catch (ValidationException $e) {
    $ok("unknown role refused ({$e->errorCode})");
}

$live->rooms->delete($room);
$ok('room closed');

try {
    $live->rooms->participants('never-'.bin2hex(random_bytes(3)));
    $ok('missing room: empty list');
} catch (NotFoundException $e) {
    $ok("missing room: {$e->errorCode}");
}

$usage = $live->usage->get();
$ok("usage {$usage->from}..{$usage->to}: {$usage->participantMinutes} min");
$page = $live->sessions->list(perPage: 5);
$ok("sessions: {$page->total}");
$sub = $live->subscription();
$ok('subscription: '.($sub ? "{$sub->planName} ({$sub->status})" : 'none'));
echo "all good\n";
