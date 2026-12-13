<?php

declare(strict_types=1);

namespace PiShift\Live\Exceptions;

/** The API key is missing, wrong or revoked, or the project is inactive. */
class AuthenticationException extends PiShiftLiveException {}
