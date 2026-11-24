<?php

namespace App\Services;

/** Immutable value estimate. All amounts are kobo. */
final class ValuationResult
{
    public function __construct(
        public readonly int $low,
        public readonly int $median,
        public readonly int $high,
        public readonly int $sampleSize,
        public readonly string $basis,
        public readonly bool $broadMatch = false,
    ) {}

    public function toArray(): array
    {
        return [
            'low' => $this->low,
            'median' => $this->median,
            'high' => $this->high,
            'sample_size' => $this->sampleSize,
            'basis' => $this->basis,
            'broad_match' => $this->broadMatch,
        ];
    }
}
