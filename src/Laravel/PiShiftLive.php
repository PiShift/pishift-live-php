<?php

declare(strict_types=1);

namespace PiShift\Live\Laravel;

use Illuminate\Support\Facades\Facade;
use PiShift\Live\Client;

/**
 * @method static \PiShift\Live\Data\Project project()
 * @method static \PiShift\Live\Data\Subscription|null subscription()
 *
 * @see Client  (use PiShiftLive::getFacadeRoot()->tokens, ->rooms, …)
 */
final class PiShiftLive extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return Client::class;
    }
}
