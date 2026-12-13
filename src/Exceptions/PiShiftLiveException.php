<?php

declare(strict_types=1);

namespace PiShift\Live\Exceptions;

use RuntimeException;
use Throwable;

/**
 * Any error from PiShift Live. `errorCode` is the API's stable code
 * (e.g. "room_full"), `status` the HTTP status (0 when no response came back).
 */
class PiShiftLiveException extends RuntimeException
{
    /**
     * @param  array<string, list<string>>  $fields  validation errors per field
     */
    public function __construct(
        string $message,
        public readonly string $errorCode = 'error',
        public readonly int $status = 0,
        public readonly array $fields = [],
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, $status, $previous);
    }
}
