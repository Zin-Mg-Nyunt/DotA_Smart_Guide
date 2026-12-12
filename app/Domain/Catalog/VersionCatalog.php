<?php

namespace App\Domain\Catalog;

use App\Models\GameVersion;
use Illuminate\Support\Collection;

/**
 * The map versions the app offers: the imported game_versions rows, or the
 * config list while nothing has been imported yet.
 */
final class VersionCatalog
{
    /** @var Collection<int, GameVersion>|null */
    private ?Collection $imported = null;

    /** @return list<array{code: string, label: string}> */
    public function all(): array
    {
        if ($this->imported()->isNotEmpty()) {
            return array_values($this->imported()
                ->map(fn (GameVersion $version): array => ['code' => $version->code, 'label' => $version->label])
                ->all());
        }

        /** @var array<string, array{label: string}> $configured */
        $configured = config('dota.versions');

        return array_map(
            fn (string $code): array => ['code' => $code, 'label' => $configured[$code]['label']],
            array_keys($configured),
        );
    }

    /** @return list<string> */
    public function codes(): array
    {
        return array_column($this->all(), 'code');
    }

    public function defaultCode(): string
    {
        $codes = $this->codes();
        $preferred = $this->imported()->firstWhere('is_default', true)->code ?? (string) config('dota.default_version');

        return in_array($preferred, $codes, true) ? $preferred : $codes[0];
    }

    /** The preferred version when it is offered, otherwise the default. */
    public function resolve(mixed $preferred): string
    {
        return is_string($preferred) && in_array($preferred, $this->codes(), true)
            ? $preferred
            : $this->defaultCode();
    }

    /** The imported row for a version code; null before the first import. */
    public function find(string $code): ?GameVersion
    {
        return $this->imported()->firstWhere('code', $code);
    }

    /** @return Collection<int, GameVersion> */
    private function imported(): Collection
    {
        return $this->imported ??= GameVersion::query()->ordered()->get();
    }
}
