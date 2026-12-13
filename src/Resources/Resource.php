<?php

declare(strict_types=1);

namespace PiShift\Live\Resources;

use PiShift\Live\HttpClient;

abstract class Resource
{
    public function __construct(protected readonly HttpClient $http) {}

    /**
     * @param  array<string, mixed>|null  $response
     * @return array<string, mixed>
     */
    protected static function data(?array $response): array
    {
        return is_array($response['data'] ?? null) ? $response['data'] : [];
    }

    protected static function segment(string $value): string
    {
        return rawurlencode($value);
    }
}
