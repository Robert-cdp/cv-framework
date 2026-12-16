<?php

declare(strict_types=1);

namespace CV\System\Loading\Diagnostics;

final class LoaderDiagnostics
{
    /** @var list<array{class:string,file:string|null,status:string}> */
    private array $events = [];

    public function __construct(private readonly bool $enabled = false)
    {
    }

    public function record(string $class, ?string $file): void
    {
        if (!$this->enabled) {
            return;
        }
        $this->events[] = [
            'class' => $class,
            'file' => $file,
            'status' => $file === null ? 'not_found' : 'resolved',
        ];
    }

    /** @return list<array{class:string,file:string|null,status:string}> */
    public function events(): array
    {
        return $this->events;
    }

    public function clear(): void
    {
        $this->events = [];
    }
}
