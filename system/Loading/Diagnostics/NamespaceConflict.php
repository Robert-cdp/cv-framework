<?php

declare(strict_types=1);

namespace CV\System\Loading\Diagnostics;

/** Describes overlapping PSR-4 prefixes. Overlaps are legal; longer prefixes win. */
final readonly class NamespaceConflict
{
    public function __construct(
        public string $firstPrefix,
        public string $secondPrefix,
        public string $type = 'overlapping_prefixes'
    ) {
    }

    public function toArray(): array
    {
        return [
            'type' => $this->type,
            'first' => $this->firstPrefix,
            'second' => $this->secondPrefix,
            'severity' => 'notice',
        ];
    }
}
