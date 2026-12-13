<?php

declare(strict_types=1);

namespace PiShift\Live\Exceptions;

/** A webhook's signature or timestamp is not valid. */
class InvalidSignatureException extends PiShiftLiveException {}
