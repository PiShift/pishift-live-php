<?php

declare(strict_types=1);

namespace PiShift\Live\Resources;

use PiShift\Live\Data\Usage as UsageReport;

final class Usage extends Resource
{
    /**
     * Usage per UTC day, service and room; at most 92 days. Today lags up to five minutes.
     *
     * @param  string|null  $from  Y-m-d (default 29 days before $to)
     * @param  string|null  $to  Y-m-d (default today)
     */
    public function get(?string $from = null, ?string $to = null): UsageReport
    {
        return UsageReport::fromArray(self::data($this->http->request('GET', '/api/v1/usage', ['from' => $from, 'to' => $to])));
    }
}
