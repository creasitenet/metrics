<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\MetricBucket;
use App\Metrics\MetricResolution;
use App\Repository\MetricBucketRepository;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * @phpstan-type Series array{labels: list<string>, values: list<float>, latest: float, count: int, bucket_hint: string}
 */
final class ChartSeriesProvider
{
    public function __construct(
        private readonly MetricBucketRepository $buckets,
        #[Autowire('%app.collector.interval_seconds%')]
        private readonly int $collectorInterval,
        #[Autowire('%app.metrics.chart_max_points%')]
        private readonly int $chartMaxPoints,
    ) {
    }

    /** @return array<string, Series> */
    public function hostGaugeSeries(): array
    {
        return $this->toSeries(
            $this->loadBuckets(MetricBucket::HOST_CONTAINER_ID),
            SeriesBuilder::HOST_CPU_PERCENT,
            SeriesBuilder::HOST_MEMORY_USED,
        );
    }

    /** @return array<string, Series> */
    public function containerGaugeSeries(string $containerId): array
    {
        return $this->toSeries(
            $this->loadBuckets($containerId),
            SeriesBuilder::CONTAINER_CPU_PERCENT,
            SeriesBuilder::CONTAINER_MEMORY_USED,
        );
    }

    /** @return list<MetricBucket> */
    private function loadBuckets(string $containerId): array
    {
        $rows = $this->buckets->findSeries(
            $containerId,
            MetricResolution::SECONDS_30,
            new \DateTimeImmutable('-1 hour'),
        );

        return $this->downsample($rows, $this->chartMaxPoints);
    }

    /**
     * @param list<MetricBucket> $rows
     *
     * @return list<MetricBucket>
     */
    private function downsample(array $rows, int $maxPoints): array
    {
        $count = \count($rows);
        if ($count <= $maxPoints || $count < 2) {
            return $rows;
        }

        $step = (int) ceil($count / $maxPoints);
        $merged = [];
        for ($i = 0; $i < $count; $i += $step) {
            $merged[] = $this->mergeChunk(\array_slice($rows, $i, $step));
        }

        return $merged;
    }

    /**
     * @param list<MetricBucket> $chunk
     */
    private function mergeChunk(array $chunk): MetricBucket
    {
        $first = $chunk[0];
        $cpuSum = 0.0;
        $samples = 0;
        $memMax = 0;
        foreach ($chunk as $row) {
            $cpuSum += $row->getCpuAvg() * $row->getSampleCount();
            $samples += $row->getSampleCount();
            $memMax = max($memMax, $row->getMemUsedMax());
        }

        return new MetricBucket(
            $first->getContainerId(),
            $first->getResolution(),
            $first->getBucketStart(),
            $samples > 0 ? $cpuSum / $samples : 0.0,
            $memMax,
            $samples,
        );
    }

    /**
     * @param list<MetricBucket> $rows
     *
     * @return array<string, Series>
     */
    private function toSeries(array $rows, string $cpuKey, string $memKey): array
    {
        $bucketHint = \sprintf('%ds buckets', max(1, $this->collectorInterval));
        $cpu = ['labels' => [], 'values' => [], 'latest' => 0.0, 'count' => 0, 'bucket_hint' => $bucketHint];
        $mem = ['labels' => [], 'values' => [], 'latest' => 0.0, 'count' => 0, 'bucket_hint' => $bucketHint];

        foreach ($rows as $row) {
            $label = $row->getBucketStart()->format(\DATE_ATOM);
            $cpu['labels'][] = $label;
            $cpu['values'][] = $row->getCpuAvg();
            $cpu['latest'] = $row->getCpuAvg();
            ++$cpu['count'];

            $mem['labels'][] = $label;
            $mem['values'][] = (float) $row->getMemUsedMax();
            $mem['latest'] = (float) $row->getMemUsedMax();
            ++$mem['count'];
        }

        return [
            $cpuKey => $cpu,
            $memKey => $mem,
        ];
    }
}
