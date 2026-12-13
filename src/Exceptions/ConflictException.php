<?php

declare(strict_types=1);

namespace PiShift\Live\Exceptions;

/** Conflicts with the current state, e.g. a room open under another service. */
class ConflictException extends PiShiftLiveException {}
