<?php

declare(strict_types=1);

namespace App\Metrics;

final class MetricResolution
{
    /** Value stored in metric_bucket.resolution. */
    public const SECONDS_30 = '30s';

    public static function bucketStart(\DateTimeImmutable $at, int $collectorInterval): \DateTimeImmutable
    {
        $interval = max(1, $collectorInterval);

        return new \DateTimeImmutable('@'.((int) floor($at->getTimestamp() / $interval) * $interval));
    }
}
