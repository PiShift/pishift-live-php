<?php

declare(strict_types=1);

namespace PiShift\Live\Data;

/**
 * A room's stage: who may publish (on stage), who is invited, and raised
 * hands in the order they went up. Lives and audio rooms run on it.
 */
final class Stage extends Data
{
    public const MICROPHONE = 'microphone';

    public const CAMERA = 'camera';

    public const SCREEN_SHARE = 'screen_share';

    /**
     * @param  int|null  $seats  numbered seats, or null for an open stage
     * @param  list<int>  $lockedSeats
     * @param  list<string>  $sources  what people on stage may publish: microphone, camera, screen_share
     * @param  list<StageMember>  $onStage  by seat, then by when they came up
     * @param  list<StageMember>  $invited
     * @param  list<StageMember>  $hands  in the order the hands went up
     */
    public function __construct(
        public readonly string $room,
        public readonly ?int $seats,
        public readonly array $lockedSeats,
        public readonly array $sources,
        public readonly array $onStage,
        public readonly array $invited,
        public readonly array $hands,
    ) {}

    /** Where someone is on the stage, or null when they are only in the audience. */
    public function member(string $identity): ?StageMember
    {
        foreach ([...$this->onStage, ...$this->invited, ...$this->hands] as $member) {
            if ($member->identity === $identity) {
                return $member;
            }
        }

        return null;
    }

    /** @param array<string, mixed> $a */
    public static function fromArray(array $a): self
    {
        return new self(
            self::str($a, 'room'), self::nint($a, 'seats'), self::ints($a, 'locked_seats'), self::strings($a, 'sources'),
            self::list($a, 'on_stage', StageMember::fromArray(...)),
            self::list($a, 'invited', StageMember::fromArray(...)),
            self::list($a, 'hands', StageMember::fromArray(...)),
        );
    }
}
