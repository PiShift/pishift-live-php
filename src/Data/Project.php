<?php

declare(strict_types=1);

namespace PiShift\Live\Data;

/** The project an API key belongs to. */
final class Project extends Data
{
    /**
     * @param  array<string, array<string, mixed>>  $services  service name => settings, only services the project can use
     * @param  array<string, array<string, mixed>>  $roles  role name => grants
     * @param  array<string, mixed>  $raw
     */
    public function __construct(
        public readonly string $name,
        public readonly string $slug,
        public readonly string $liveKitUrl,
        public readonly int $maxParticipantsPerRoom,
        public readonly int $maxConcurrentRooms,
        public readonly int $maxRoomMinutes,
        public readonly array $services,
        public readonly array $roles,
        public readonly array $raw,
    ) {}

    public function usesService(string $service): bool
    {
        return array_key_exists($service, $this->services);
    }

    /** @param array<string, mixed> $a */
    public static function fromArray(array $a): self
    {
        $limits = self::arr($a, 'limits');
        $services = [];
        foreach (self::arr($a, 'services') as $s) {
            if (is_array($s) && is_string($s['name'] ?? null)) {
                $services[$s['name']] = is_array($s['settings'] ?? null) ? $s['settings'] : [];
            }
        }
        $roles = [];
        foreach (self::arr($a, 'roles') as $r) {
            if (is_array($r) && is_string($r['name'] ?? null)) {
                $roles[$r['name']] = is_array($r['grants'] ?? null) ? $r['grants'] : [];
            }
        }

        return new self(
            self::str($a, 'name'), self::str($a, 'slug'), self::str($a, 'livekit_url'),
            self::int($limits, 'max_participants_per_room'), self::int($limits, 'max_concurrent_rooms'), self::int($limits, 'max_room_minutes'),
            $services, $roles, $a,
        );
    }
}
