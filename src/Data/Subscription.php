<?php

declare(strict_types=1);

namespace PiShift\Live\Data;

use DateTimeImmutable;

/** The project's plan and this month's usage so far. */
final class Subscription extends Data
{
    public function __construct(
        public readonly string $status,
        public readonly ?DateTimeImmutable $startedAt,
        public readonly ?DateTimeImmutable $trialEndsAt,
        public readonly string $planCode,
        public readonly string $planName,
        public readonly int $monthlyPriceCents,
        public readonly int $includedMinutes,
        public readonly int $overagePer1000Cents,
        public readonly bool $hardCap,
        public readonly string $periodFrom,
        public readonly string $periodTo,
        public readonly float $participantMinutes,
        public readonly float $remainingIncludedMinutes,
        public readonly float $overageMinutes,
        public readonly int $estimatedTotalCents,
    ) {}

    /** @param array<string, mixed> $a */
    public static function fromArray(array $a): self
    {
        $plan = self::arr($a, 'plan');
        $period = self::arr($a, 'period');

        return new self(
            self::str($a, 'status'), self::date($a, 'started_at'), self::date($a, 'trial_ends_at'),
            self::str($plan, 'code'), self::str($plan, 'name'), self::int($plan, 'monthly_price_cents'),
            self::int($plan, 'included_minutes'), self::int($plan, 'overage_per_1000_cents'), self::bool($plan, 'hard_cap'),
            self::str($period, 'from'), self::str($period, 'to'), self::float($period, 'participant_minutes'),
            self::float($period, 'remaining_included_minutes'), self::float($period, 'overage_minutes'), self::int($period, 'estimated_total_cents'),
        );
    }
}
