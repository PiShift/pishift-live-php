<?php

declare(strict_types=1);

namespace PiShift\Live\Data;

use DateTimeImmutable;

/** Someone's place on a room's stage: in the audience, invited, or up on stage. */
final class StageMember extends Data
{
    public const AUDIENCE = 'audience';

    public const INVITED = 'invited';

    public const ON_STAGE = 'on_stage';

    /**
     * @param  string  $status  audience, invited or on_stage
     * @param  int|null  $seat  their seat (kept for them while invited), null on an open stage or in the audience
     * @param  DateTimeImmutable|null  $handRaisedAt  when their hand went up, null when it is down
     */
    public function __construct(
        public readonly string $identity,
        public readonly string $status,
        public readonly ?int $seat,
        public readonly ?DateTimeImmutable $handRaisedAt,
        public readonly ?DateTimeImmutable $invitedAt,
        public readonly ?DateTimeImmutable $onStageAt,
    ) {}

    public function isOnStage(): bool
    {
        return $this->status === self::ON_STAGE;
    }

    public function hasHandRaised(): bool
    {
        return $this->handRaisedAt !== null;
    }

    /** @param array<string, mixed> $a */
    public static function fromArray(array $a): self
    {
        return new self(
            self::str($a, 'identity'), self::str($a, 'status', self::AUDIENCE), self::nint($a, 'seat'),
            self::date($a, 'hand_raised_at'), self::date($a, 'invited_at'), self::date($a, 'on_stage_at'),
        );
    }
}
