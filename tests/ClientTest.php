<?php

declare(strict_types=1);

namespace PiShift\Live\Tests;

use PiShift\Live\Client;

final class ClientTest extends TestCase
{
    public function test_tokens_create_sends_the_request_and_returns_a_typed_token(): void
    {
        $live = $this->client(self::json(201, ['data' => [
            'token' => 'jwt', 'url' => 'wss://live.test', 'room' => 'class-17', 'identity' => 'student-42',
            'role' => 'viewer', 'service' => 'rooms', 'expires_at' => '2026-12-13T14:00:00+00:00',
        ]]));

        $token = $live->tokens->create('class-17', 'student-42', 'viewer', name: 'Aicha', metadata: ['grade' => '3AS'], ttl: 600);

        $request = $this->lastRequest();
        self::assertSame('POST', $request->getMethod());
        self::assertSame('https://live.test/api/v1/tokens', (string) $request->getUri());
        self::assertSame('Bearer plk_test_key', $request->getHeaderLine('Authorization'));
        self::assertSame('application/json', $request->getHeaderLine('Accept'));
        self::assertStringStartsWith('pishift-live-php/', $request->getHeaderLine('User-Agent'));
        self::assertSame(['room' => 'class-17', 'identity' => 'student-42', 'role' => 'viewer', 'name' => 'Aicha', 'metadata' => ['grade' => '3AS'], 'ttl' => 600], $this->lastBody());

        self::assertSame('jwt', $token->token);
        self::assertSame('rooms', $token->service);
        self::assertSame('2026-12-13T14:00:00+00:00', $token->expiresAt?->format(DATE_ATOM));
        self::assertSame(['token' => 'jwt', 'url' => 'wss://live.test'], $token->forClient());
    }

    public function test_a_calls_token_sends_the_service(): void
    {
        $live = $this->client(self::json(201, ['data' => ['token' => 'jwt', 'service' => 'calls']]));

        self::assertSame('calls', $live->tokens->create('call-1', 'u1', 'caller', service: 'calls')->service);
        self::assertSame('calls', $this->lastBody()['service']);
    }

    public function test_rooms_methods_hit_the_right_endpoints_with_encoded_names(): void
    {
        $room = ['name' => 'class 17', 'sid' => 'RM_1', 'participants' => 3, 'publishers' => 1, 'max_participants' => 50, 'metadata' => '', 'recording' => false, 'created_at' => '2026-12-13T13:00:00+00:00'];
        $participant = ['identity' => 'a@b', 'name' => 'A', 'role' => 'speaker', 'state' => 'ACTIVE', 'metadata' => '', 'joined_at' => null, 'can_publish' => true, 'can_publish_sources' => ['microphone'], 'tracks' => [['sid' => 'TR_1', 'type' => 'audio', 'source' => 'microphone', 'muted' => false]]];

        $live = $this->client(
            self::json(200, ['data' => [$room]]),
            self::json(204, null),
            self::json(200, ['data' => $room]),
            self::json(204, null),
            self::json(200, ['data' => [$participant]]),
            self::json(204, null),
            self::json(200, ['data' => $participant]),
            self::json(200, ['data' => ['track_sid' => 'TR_1', 'muted' => true]]),
        );

        $rooms = $live->rooms->list();
        self::assertSame('class 17', $rooms[0]->name);
        self::assertSame(3, $rooms[0]->participants);

        $live->rooms->delete('class 17');
        self::assertSame(['DELETE', '/api/v1/rooms/class%2017'], [$this->lastRequest()->getMethod(), $this->lastRequest()->getUri()->getPath()]);

        $live->rooms->updateMetadata('class 17', '{"topic":"x"}');
        self::assertSame(['metadata' => '{"topic":"x"}'], $this->lastBody());

        $live->rooms->sendData('class 17', 'hello', 'chat', ['a@b']);
        self::assertSame(['payload' => 'hello', 'topic' => 'chat', 'identities' => ['a@b']], $this->lastBody());

        $people = $live->rooms->participants('class 17');
        self::assertSame('speaker', $people[0]->role);
        self::assertSame('microphone', $people[0]->tracks[0]->source);

        $live->rooms->removeParticipant('class 17', 'a@b');
        self::assertSame('/api/v1/rooms/class%2017/participants/a%40b', $this->lastRequest()->getUri()->getPath());

        self::assertSame('speaker', $live->rooms->updateRole('class 17', 'a@b', 'speaker')->role);
        self::assertSame(['PUT', ['role' => 'speaker']], [$this->lastRequest()->getMethod(), $this->lastBody()]);

        self::assertTrue($live->rooms->mute('class 17', 'a@b', 'TR_1'));
        self::assertSame(['track_sid' => 'TR_1', 'muted' => true], $this->lastBody());
    }

    public function test_sessions_list_and_get(): void
    {
        $session = ['id' => 7, 'room' => 'class-17', 'service' => 'rooms', 'status' => 'ended', 'started_at' => '2026-12-13T13:00:00+00:00', 'ended_at' => '2026-12-13T14:00:00+00:00', 'duration_seconds' => 3600, 'had_video' => true, 'peak_participants' => 20, 'participants' => 22];

        $live = $this->client(
            self::json(200, ['data' => [$session], 'meta' => ['current_page' => 1, 'per_page' => 10, 'total' => 11, 'last_page' => 2]]),
            self::json(200, ['data' => [...$session, 'quality' => ['good' => 3], 'participant_sessions' => [
                ['identity' => 's1', 'role' => 'viewer', 'joined_at' => '2026-12-13T13:01:00+00:00', 'left_at' => null, 'duration_seconds' => 60, 'disconnect_reason' => 'client_initiated', 'published_audio' => false, 'published_video' => false, 'quality' => ['grade' => 'good']],
            ]]]),
        );

        $page = $live->sessions->list(room: 'class-17', status: 'ended', from: '2026-12-01', perPage: 10);
        parse_str($this->lastRequest()->getUri()->getQuery(), $query);
        self::assertSame(['room' => 'class-17', 'status' => 'ended', 'from' => '2026-12-01', 'page' => '1', 'per_page' => '10'], $query);
        self::assertTrue($page->hasMore());
        self::assertSame(3600, $page->sessions[0]->durationSeconds);

        $one = $live->sessions->get(7);
        self::assertSame('/api/v1/sessions/7', $this->lastRequest()->getUri()->getPath());
        self::assertSame('good', $one->participantSessions[0]->qualityGrade());
        self::assertSame(['good' => 3], $one->quality);
    }

    public function test_usage_project_and_subscription(): void
    {
        $live = $this->client(
            self::json(200, ['data' => ['from' => '2026-12-01', 'to' => '2026-12-13', 'totals' => ['participant_minutes' => 15.5, 'video_participant_minutes' => 5, 'peak_participants' => 9, 'rooms' => 2], 'days' => [], 'services' => [['service' => 'calls', 'label' => 'Calls', 'participant_minutes' => 10.0, 'video_participant_minutes' => 0, 'peak_participants' => 2, 'rooms' => 1]], 'rooms' => []]]),
            self::json(200, ['data' => ['name' => 'Acme', 'slug' => 'acme', 'livekit_url' => 'wss://live.test', 'limits' => ['max_participants_per_room' => 50, 'max_concurrent_rooms' => 5, 'max_room_minutes' => 240], 'services' => [['name' => 'rooms', 'settings' => []], ['name' => 'calls', 'settings' => ['max_participants' => 2]]], 'roles' => [['name' => 'host', 'grants' => ['canPublish' => true]]]]]),
            self::json(200, ['data' => null]),
        );

        $usage = $live->usage->get('2026-12-01', '2026-12-13');
        self::assertSame('from=2026-12-01&to=2026-12-13', $this->lastRequest()->getUri()->getQuery());
        self::assertSame(15.5, $usage->participantMinutes);
        self::assertSame(10.0, $usage->minutesFor('calls'));
        self::assertSame(0.0, $usage->minutesFor('rooms'));

        $project = $live->project();
        self::assertTrue($project->usesService('calls'));
        self::assertFalse($project->usesService('recording'));
        self::assertSame(['max_participants' => 2], $project->services['calls']);
        self::assertSame(['canPublish' => true], $project->roles['host']);

        self::assertNull($live->subscription());
    }

    public function test_an_empty_key_is_refused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Client('');
    }
}
