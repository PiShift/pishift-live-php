<?php

declare(strict_types=1);

namespace PiShift\Live\Tests;

use PHPUnit\Framework\TestCase;
use PiShift\Live\Client;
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
    ];

    /** Not for backends: the file itself, and reports sent by participants' apps. */
    private const CLIENT_SIDE = ['getOpenApi', 'reportQuality'];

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

        $backend = array_values(array_diff($operations, self::CLIENT_SIDE));
        sort($backend);
        $mapped = array_keys(self::METHODS);
        sort($mapped);

        self::assertSame($backend, $mapped, 'Map every new operation to a method (and add the method).');

        $client = new Client('plk_test');
        foreach (self::METHODS as $operation => [$resource, $method]) {
            $target = $resource === null ? $client : $client->{$resource};
            self::assertTrue(method_exists($target, $method), "{$operation}: missing ".($resource ?? 'Client')."::{$method}()");
        }
    }
}
