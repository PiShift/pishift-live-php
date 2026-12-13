<?php

declare(strict_types=1);

namespace PiShift\Live\Exceptions;

/** Too many requests, a full room or too many live rooms. */
class RateLimitException extends PiShiftLiveException {}
