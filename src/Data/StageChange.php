<?php

declare(strict_types=1);

namespace PiShift\Live\Data;

/** What a stage.* webhook is about: who moved on which room's stage, and why. */
final class StageChange extends Data
{
    /** The value of $by when your backend made the change through the API. */
    public const BY_APP = 'app';

    /**
     * @param  string  $room  the room's name, as your app knows it
     * @param  string  $identity  the person the change is about
     * @param  int|null  $seat  their seat, when the stage has seats
     * @param  string  $by  "app" when your backend did it, otherwise the participant who did
     * @param  string|null  $reason  e.g. lowered, disconnected, cancelled, moved, sent_back, left_stage
     */
    public function __construct(
        public readonly string $room,
        public readonly string $identity,
        public readonly ?int $seat,
        public readonly string $by,
        public readonly ?string $reason,
    ) {}

    public function byApp(): bool
    {
        return $this->by === self::BY_APP;
    }

    /** @param array<string, mixed> $a the whole webhook body */
    public static function fromArray(array $a): self
    {
        return new self(
            self::str($a, 'room'), self::str($a, 'identity'), self::nint($a, 'seat'), self::str($a, 'by'), self::nstr($a, 'reason'),
        );
    }
}
