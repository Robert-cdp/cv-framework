<?php

declare(strict_types=1);

namespace CV\System\Loading\Diagnostics;

/** Collects lightweight counters and timings for class resolution. */
final class LoaderStatistics
{
    private array $counters = [
        'requests' => 0,
        'cache_hits' => 0,
        'cache_misses' => 0,
        'resolver_attempts' => 0,
        'resolved' => 0,
        'not_found' => 0,
        'loaded' => 0,
        'load_failures' => 0,
        'resolution_time_ns' => 0,
    ];

    public function increment(string $counter, int $amount = 1): void
    {
        if (!array_key_exists($counter, $this->counters)) {
            return;
        }
        $this->counters[$counter] += $amount;
    }

    public function addTime(int $nanoseconds): void
    {
        $this->counters['resolution_time_ns'] += max(0, $nanoseconds);
    }

    public function snapshot(): array
    {
        $snapshot = $this->counters;
        $snapshot['cache_hit_rate'] = $snapshot['requests'] > 0
            ? round($snapshot['cache_hits'] / $snapshot['requests'], 4)
            : 0.0;
        $snapshot['resolution_time_ms'] = round($snapshot['resolution_time_ns'] / 1_000_000, 3);
        return $snapshot;
    }

    public function reset(): void
    {
        foreach ($this->counters as $name => $_) {
            $this->counters[$name] = 0;
        }
    }
}
