<?php

namespace App\Import;

/**
 * State shared by the importers of one map version: the package, the file
 * layout, the icon index and the ids of rows inserted so far.
 */
final class ImportContext
{
    /** @var array<string, int> hero_code => id */
    public array $heroIds = [];

    /** @var array<string, int> ability_code => id */
    public array $abilityIds = [];

    /** @var array<string, int> item_code => id */
    public array $itemIds = [];

    public function __construct(
        public readonly DataPackage $package,
        public readonly VersionLayout $layout,
        public readonly IconCatalog $icons,
        public readonly int $gameVersionId,
        private readonly ImportReport $report,
    ) {}

    public function version(): string
    {
        return $this->layout->version;
    }

    /** @return array<array-key, mixed> */
    public function json(string $kind): array
    {
        return $this->package->json($this->layout->path($kind));
    }

    public function count(string $table, int $rows): void
    {
        $this->report->count($this->version(), $table, $rows);
    }

    public function warn(string $message): void
    {
        $this->report->warn($this->version(), $message);
    }

    public function heroId(mixed $code): ?int
    {
        return is_string($code) ? ($this->heroIds[$code] ?? null) : null;
    }

    public function itemId(mixed $code): ?int
    {
        return is_string($code) ? ($this->itemIds[$code] ?? null) : null;
    }
}
