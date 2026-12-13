<?php

declare(strict_types=1);

namespace PiShift\Live\Data;

use DateTimeImmutable;

/** Small helpers for reading API arrays into typed objects. */
abstract class Data
{
    /** @param array<string, mixed> $a */
    protected static function str(array $a, string $key, string $default = ''): string
    {
        return is_scalar($a[$key] ?? null) ? (string) $a[$key] : $default;
    }

    /** @param array<string, mixed> $a */
    protected static function nstr(array $a, string $key): ?string
    {
        return is_scalar($a[$key] ?? null) ? (string) $a[$key] : null;
    }

    /** @param array<string, mixed> $a */
    protected static function int(array $a, string $key, int $default = 0): int
    {
        return is_numeric($a[$key] ?? null) ? (int) $a[$key] : $default;
    }

    /** @param array<string, mixed> $a */
    protected static function nint(array $a, string $key): ?int
    {
        return is_numeric($a[$key] ?? null) ? (int) $a[$key] : null;
    }

    /** @param array<string, mixed> $a */
    protected static function float(array $a, string $key): float
    {
        return is_numeric($a[$key] ?? null) ? (float) $a[$key] : 0.0;
    }

    /** @param array<string, mixed> $a */
    protected static function bool(array $a, string $key): bool
    {
        return (bool) ($a[$key] ?? false);
    }

    /** @param array<string, mixed> $a */
    protected static function date(array $a, string $key): ?DateTimeImmutable
    {
        $value = $a[$key] ?? null;

        return is_string($value) && $value !== '' ? new DateTimeImmutable($value) : null;
    }

    /**
     * @param  array<string, mixed>  $a
     * @return array<string, mixed>
     */
    protected static function arr(array $a, string $key): array
    {
        return is_array($a[$key] ?? null) ? $a[$key] : [];
    }

    /**
     * @param  array<string, mixed>  $a
     * @return array<string, mixed>|null
     */
    protected static function narr(array $a, string $key): ?array
    {
        return is_array($a[$key] ?? null) ? $a[$key] : null;
    }

    /**
     * @param  array<string, mixed>  $a
     * @return list<int>
     */
    protected static function ints(array $a, string $key): array
    {
        return array_values(array_map('intval', array_filter(self::arr($a, $key), 'is_numeric')));
    }

    /**
     * @param  array<string, mixed>  $a
     * @return list<string>
     */
    protected static function strings(array $a, string $key): array
    {
        return array_values(array_filter(self::arr($a, $key), 'is_string'));
    }

    /**
     * @template T
     *
     * @param  array<string, mixed>  $a
     * @param  callable(array<string, mixed>): T  $map
     * @return list<T>
     */
    protected static function list(array $a, string $key, callable $map): array
    {
        return array_values(array_map(fn ($item) => $map(is_array($item) ? $item : []), self::arr($a, $key)));
    }
}
