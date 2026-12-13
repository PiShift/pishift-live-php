<?php

declare(strict_types=1);

namespace PiShift\Live\Exceptions;

/** Not allowed, e.g. the service is switched off for the project. */
class ForbiddenException extends PiShiftLiveException {}
