<?php

declare(strict_types=1);

namespace PiShift\Live\Tests;

use PHPUnit\Framework\TestCase;
use PiShift\Live\Client;
use PiShift\Live\Data\WebhookEvent;
use Symfony\Component\Yaml\Yaml;

/**
 * Every server-side operation in PiShift Live's OpenAPI file has a method
 * here. Refresh the copy with `composer sync-openapi`.
 */
final class OpenApiCoverageTest extends TestCase
{
    /** operationId => [resource property or null for Client, method] */
    private const METHODS = [
        'getProject' => [null, 'project'],
        'getSubscription' => [null, 'subscription'],
        'createToken' => ['tokens', 'create'],
        'listRooms' => ['rooms', 'list'],
        'deleteRoom' => ['rooms', 'delete'],
        'updateRoomMetadata' => ['rooms', 'updateMetadata'],
        'sendRoomData' => ['rooms', 'sendData'],
        'listParticipants' => ['rooms', 'participants'],
        'removeParticipant' => ['rooms', 'removeParticipant'],
        'updateParticipantRole' => ['rooms', 'updateRole'],
        'muteTrack' => ['rooms', 'mute'],
        'listSessions' => ['sessions', 'list'],
        'getSession' => ['sessions', 'get'],
        'getUsage' => ['usage', 'get'],
        'listCalls' => ['calls', 'list'],
        'startCall' => ['calls', 'start'],
        'getCall' => ['calls', 'get'],
        'acceptCall' => ['calls', 'accept'],
        'declineCall' => ['calls', 'decline'],
        'busyCall' => ['calls', 'busy'],
        'cancelCall' => ['calls', 'cancel'],
        'endCall' => ['calls', 'end'],
        'getStage' => ['stage', 'get'],
        'updateStage' => ['stage', 'update'],
        'lockSeat' => ['stage', 'lockSeat'],
        'unlockSeat' => ['stage', 'unlockSeat'],
        'inviteToStage' => ['stage', 'invite'],
        'bringOnStage' => ['stage', 'bring'],
        'sendBackToAudience' => ['stage', 'sendBack'],
        'lowerHandOf' => ['stage', 'lowerHand'],
        'listLives' => ['lives', 'list'],
        'startLive' => ['lives', 'start'],
        'getLive' => ['lives', 'get'],
        'joinLive' => ['lives', 'join'],
        'endLive' => ['lives', 'end'],
        'listAudioRooms' => ['audioRooms', 'list'],
        'openAudioRoom' => ['audioRooms', 'open'],
        'getAudioRoom' => ['audioRooms', 'get'],
        'joinAudioRoom' => ['audioRooms', 'join'],
        'muteAudioRoomSpeaker' => ['audioRooms', 'mute'],
        'closeAudioRoom' => ['audioRooms', 'close'],
        'listMeetings' => ['meetings', 'list'],
        'scheduleMeeting' => ['meetings', 'schedule'],
        'getMeeting' => ['meetings', 'get'],
        'updateMeeting' => ['meetings', 'update'],
        'cancelMeeting' => ['meetings', 'cancel'],
        'joinMeeting' => ['meetings', 'join'],
        'endMeeting' => ['meetings', 'end'],
        'muteAllInMeeting' => ['meetings', 'muteAll'],
        'listMeetingParticipants' => ['meetings', 'participants'],
        'removeMeetingParticipant' => ['meetings', 'removeParticipant'],
        'admitMeetingParticipant' => ['meetings', 'admit'],
        'denyMeetingParticipant' => ['meetings', 'deny'],
        'muteMeetingParticipant' => ['meetings', 'mute'],
        'listRoomAgents' => ['agents', 'list'],
        'startAgent' => ['agents', 'start'],
        'stopAgent' => ['agents', 'stop'],
    ];

    /**
     * Not for backends: the file itself, and what participants' apps call with
     * their own participant token (quality reports, their own stage actions).
     */
    private const CLIENT_SIDE = [
        'getOpenApi', 'reportQuality',
        'getMyStage', 'raiseMyHand', 'lowerMyHand', 'acceptStageInvitation', 'refuseStageInvitation', 'leaveStage',
    ];

    /** In the API but not in this library yet. */
    private const NOT_YET = ['listRecordings', 'getRecording', 'listRoomRecordings', 'startRecording', 'stopRecording'];

    public function test_every_backend_operation_has_a_method(): void
    {
        $spec = Yaml::parseFile(__DIR__.'/Fixtures/openapi.yaml');
        $operations = [];
        foreach ($spec['paths'] as $ops) {
            foreach ($ops as $op) {
                if (is_array($op) && isset($op['operationId'])) {
                    $operations[] = $op['operationId'];
                }
            }
        }

        $backend = array_values(array_diff($operations, self::CLIENT_SIDE, self::NOT_YET));
        sort($backend);
        $mapped = array_keys(self::METHODS);
        sort($mapped);

        self::assertSame($backend, $mapped, 'Map every new operation to a method (and add the method).');
        self::assertSame([], array_values(array_diff([...self::CLIENT_SIDE, ...self::NOT_YET], $operations)), 'An excluded operation is gone from the API.');

        $client = new Client('plk_test');
        foreach (self::METHODS as $operation => [$resource, $method]) {
            $target = $resource === null ? $client : $client->{$resource};
            self::assertTrue(method_exists($target, $method), "{$operation}: missing ".($resource ?? 'Client')."::{$method}()");
        }
    }

    public function test_participant_token_operations_are_the_ones_left_out(): void
    {
        $spec = Yaml::parseFile(__DIR__.'/Fixtures/openapi.yaml');
        $participant = [];
        foreach ($spec['paths'] as $ops) {
            foreach ($ops as $op) {
                if (is_array($op) && in_array(['participantToken' => []], $op['security'] ?? [], true)) {
                    $participant[] = $op['operationId'];
                }
            }
        }

        self::assertNotSame([], $participant);
        self::assertSame([], array_values(array_diff($participant, self::CLIENT_SIDE)), 'Operations called with a participant token stay out of this server library.');
        self::assertSame([], array_values(array_intersect($participant, array_keys(self::METHODS))));
    }

    /** Every documented webhook outside rooms and recordings has a WebhookEvent constant. */
    public function test_every_documented_service_webhook_has_a_constant(): void
    {
        $spec = Yaml::parseFile(__DIR__.'/Fixtures/openapi.yaml');
        $constants = (new \ReflectionClass(WebhookEvent::class))->getConstants();
        $typed = array_filter(array_keys($spec['webhooks']), fn (string $e) => str_contains($e, '.') && ! str_starts_with($e, 'recording.'));

        self::assertCount(29, $typed);
        foreach ($typed as $event) {
            self::assertContains($event, $constants, "{$event}: add a WebhookEvent constant");
        }
    }
}
