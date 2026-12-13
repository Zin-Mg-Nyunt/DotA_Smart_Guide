<?php

namespace App\Import;

/**
 * The icon index of one version. It also tells which item objects belong in
 * the app's item list (source != NOT_PURCHASABLE), which items are recipe
 * scrolls and whose existence is CONFLICTED.
 */
final class IconCatalog
{
    public const string ICON_ROOT = '00-ASSETS/icons/';

    public const string SOURCE_NOT_PURCHASABLE = 'NOT_PURCHASABLE';

    public const string SOURCE_RECIPE_SCROLL = 'RECIPE_SCROLL';

    public const string SOURCE_CONFLICTED = 'CONFLICTED';

    /** @var array<string, true> icon files (relative to ICON_ROOT) used by imported rows */
    private array $usedFiles = [];

    private int $missingFiles = 0;

    /**
     * @param  array<string, array<string, mixed>>  $heroes
     * @param  array<string, array<string, mixed>>  $items
     * @param  array<string, array<string, mixed>>  $abilities
     * @param  array<string, array<string, mixed>>  $attributes
     */
    private function __construct(
        private readonly DataPackage $package,
        private readonly array $heroes,
        private readonly array $items,
        private readonly array $abilities,
        private readonly array $attributes,
    ) {}

    public static function load(DataPackage $package, VersionLayout $layout): self
    {
        $file = $layout->path('icon_index');
        $index = $package->json($file);

        if (! is_array($index['heroes'] ?? null) || ! is_array($index['items'] ?? null)) {
            throw ImportException::inFile($file, 'expected "heroes" and "items" objects');
        }

        return new self(
            $package,
            $index['heroes'],
            $index['items'],
            is_array($index['abilities'] ?? null) ? $index['abilities'] : [],
            is_array($index['attributes'] ?? null) ? $index['attributes'] : [],
        );
    }

    public function hasItem(string $code): bool
    {
        return isset($this->items[$code]);
    }

    /** @return list<string> */
    public function itemCodes(): array
    {
        return array_map('strval', array_keys($this->items));
    }

    public function itemSource(string $code): ?string
    {
        $source = $this->items[$code]['source'] ?? null;

        return is_string($source) ? $source : null;
    }

    public function isListedItem(string $code): bool
    {
        return $this->hasItem($code) && $this->itemSource($code) !== self::SOURCE_NOT_PURCHASABLE;
    }

    public function isRecipeScroll(string $code): bool
    {
        return $this->itemSource($code) === self::SOURCE_RECIPE_SCROLL;
    }

    /**
     * @return array{path: string|null, source: string|null}
     */
    public function heroIcon(string $code): array
    {
        return $this->icon($this->heroes[$code] ?? null);
    }

    /**
     * @return array{path: string|null, source: string|null}
     */
    public function itemIcon(string $code): array
    {
        return $this->icon($this->items[$code] ?? null);
    }

    /**
     * @return array{path: string|null, source: string|null}
     */
    public function abilityIcon(string $code): array
    {
        return $this->icon($this->abilities[$code] ?? null);
    }

    /**
     * Marks the STR / AGI / INT icons to be copied; no row stores them, the
     * app reads their paths from config (dota.attribute_icons).
     */
    public function useAttributeIcons(): void
    {
        foreach ($this->attributes as $entry) {
            $this->icon($entry);
        }
    }

    /** @return list<string> */
    public function usedFiles(): array
    {
        return array_keys($this->usedFiles);
    }

    public function missingFiles(): int
    {
        return $this->missingFiles;
    }

    /**
     * @param  array<string, mixed>|null  $entry
     * @return array{path: string|null, source: string|null}
     */
    private function icon(?array $entry): array
    {
        $source = is_string($entry['source'] ?? null) ? $entry['source'] : null;
        $file = is_string($entry['file'] ?? null) ? $entry['file'] : null;

        if ($file === null || str_contains($file, '..')) {
            return ['path' => null, 'source' => $source];
        }

        if (! $this->package->exists(self::ICON_ROOT.$file)) {
            $this->missingFiles++;

            return ['path' => null, 'source' => $source];
        }

        $this->usedFiles[$file] = true;

        return ['path' => 'icons/'.$file, 'source' => $source];
    }
}
