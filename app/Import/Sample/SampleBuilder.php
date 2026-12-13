<?php

namespace App\Import\Sample;

use App\Import\DataPackage;
use App\Import\Importers\EngineConfigImporter;
use App\Import\Importers\SourceImporter;
use App\Import\Importers\VersionChangeImporter;
use App\Import\ImportException;
use App\Import\ManifestWriter;
use App\Import\VersionLayout;
use Illuminate\Support\Facades\File;

/**
 * Cuts a small package out of the full one: one map version, a few heroes
 * with complete builds, every item those builds need (with their recipe
 * components) and two shops, in the same file layout. No icon files are
 * copied, because the icons are game art.
 */
final class SampleBuilder
{
    public const string VERSION = VersionLayout::V683SE;

    /** Melee and ranged, all three attributes, builds that share many items. */
    public const array HEROES = ['H00I', 'H000', 'Ofar', 'Emoo'];

    /** Power Treads ("one of" components), Crimson Guard (unresolved component). */
    private const array EXTRA_ITEMS = ['I02T', 'I0QY'];

    private const int SHOPS = 2;

    private DataPackage $source;

    private VersionLayout $layout;

    private string $output;

    /** @var array<string, true> */
    private array $written = [];

    /** @var array<string, int> ability codes of the sample heroes */
    private array $abilities = [];

    /** @var array<string, true> item codes of the sample */
    private array $items = [];

    public function __construct(private readonly ManifestWriter $manifests) {}

    /**
     * @return array{heroes: int, items: int, files: int}
     */
    public function build(string $sourcePath, string $outputPath): array
    {
        $this->source = new DataPackage($sourcePath);
        $this->layout = VersionLayout::for(self::VERSION);
        $this->written = [];

        File::ensureDirectoryExists($outputPath);
        $this->output = (string) realpath($outputPath);
        $this->guardOutput();
        $previous = $this->previousFiles();

        $this->items = $this->collectItems();

        $this->heroFiles();
        $this->itemFiles();
        $this->buildFiles();
        $this->mechanicsFiles();
        $this->sharedFiles();

        foreach (array_diff($previous, array_keys($this->written)) as $stale) {
            File::delete($this->output.'/'.$stale);
        }

        $manifest = $this->source->json(DataPackage::MANIFEST);
        $this->manifests->write($this->output, is_string($manifest['built'] ?? null) ? $manifest['built'] : null);

        return ['heroes' => count(self::HEROES), 'items' => count($this->items), 'files' => count($this->written)];
    }

    /** The source package is read-only, so the output must be outside it. */
    private function guardOutput(): void
    {
        $inside = fn (string $path, string $root): bool => $path === $root || str_starts_with($path, $root.DIRECTORY_SEPARATOR);

        if ($inside($this->output, $this->source->root) || $inside($this->source->root, $this->output)) {
            throw new ImportException('The sample output folder must be outside the data package.');
        }
    }

    /**
     * Files of an earlier sample, taken from its own manifest. Only these can
     * be removed as stale.
     *
     * @return list<string>
     */
    private function previousFiles(): array
    {
        $package = new DataPackage($this->output);

        if (! $package->exists(DataPackage::MANIFEST)) {
            return [];
        }

        $files = array_column($package->json(DataPackage::MANIFEST)['entries'] ?? [], 'file');

        return array_values(array_filter(
            $files,
            fn (mixed $file): bool => is_string($file) && ! str_contains($file, '..'),
        ));
    }

    /**
     * Items of the sample heroes' builds, plus all recipe components below
     * them.
     *
     * @return array<string, true>
     */
    private function collectItems(): array
    {
        $builds = $this->read('complete_builds')['heroes'];
        $codes = self::EXTRA_ITEMS;

        foreach (self::HEROES as $hero) {
            foreach ($builds[$hero]['phases'] ?? throw new ImportException("No build for sample hero {$hero}") as $phase) {
                $codes = [...$codes, ...array_column($phase['items'], 'item_id')];
            }
        }

        $components = [];
        foreach ($this->read('recipes_resolved')['recipes'] as $recipe) {
            $components[$recipe['result']['item_id']] = array_column($recipe['components'], 'item_id');
        }
        foreach ($this->read('recipes_inherited')['recipes'] as $result => $variants) {
            $components[$result] ??= array_merge(...array_map(
                fn (array $variant): array => array_column($variant['components'], 'item_id_6.83se'),
                $variants,
            ));
        }

        $items = [];
        while ($codes !== []) {
            $code = array_pop($codes);

            if (is_string($code) && ! isset($items[$code])) {
                $items[$code] = true;
                $codes = [...$codes, ...($components[$code] ?? [])];
            }
        }

        ksort($items);

        return $items;
    }

    private function heroFiles(): void
    {
        foreach (['heroes', 'hero_explanations', 'hero_derived_stats'] as $kind) {
            $data = $this->read($kind);
            $data['heroes'] = array_values(array_filter($data['heroes'], fn (array $hero): bool => $this->isHero($hero['hero_id'])));
            $this->put($kind, $this->pruneHeroReferences($data));
        }

        foreach (['hero_profiles', 'hero_traits'] as $kind) {
            $data = $this->read($kind);
            $data['heroes'] = $this->onlyHeroKeys($data['heroes']);
            $this->put($kind, $data);
        }

        $heroes = $this->read('heroes')['heroes'];
        $abilities = [];
        foreach ($heroes as $hero) {
            if ($this->isHero($hero['hero_id'])) {
                $abilities += array_flip(array_column($hero['abilities'], 'ability_id'));
            }
        }

        $this->abilities = $abilities;

        $data = $this->read('ability_database');
        $data['abilities'] = array_intersect_key($data['abilities'], $abilities);
        $this->put('ability_database', $data);

        $data = $this->read('skill_explanations');
        $data['abilities'] = array_intersect_key($data['abilities'], $abilities);
        unset($data['counts']);
        $this->put('skill_explanations', $this->pruneHeroReferences($data));

        $data = $this->read('labelled_ability_values');
        $data['heroes'] = array_values(array_filter($data['heroes'], fn (array $hero): bool => $this->isHero($hero['hero_id'])));
        $data['items'] = array_values(array_filter($data['items'] ?? [], fn (array $item): bool => isset($this->items[$item['item_id'] ?? ''])));
        $this->put('labelled_ability_values', $data);

        foreach (self::HEROES as $hero) {
            $file = $this->layout->path('player_knowledge_heroes')."/{$hero}.json";
            $this->putFile($file, $this->source->json($file));
        }
    }

    private function itemFiles(): void
    {
        foreach (['items', 'items_recipe_results', 'item_explanations'] as $kind) {
            $data = $this->read($kind);
            $data['items'] = array_values(array_filter($data['items'], fn (array $item): bool => isset($this->items[$item['item_id']])));
            $this->put($kind, $this->pruneHeroReferences($data));
        }

        foreach (['item_guide', 'item_usage', 'item_script_mechanics'] as $kind) {
            $data = $this->read($kind);
            $data['items'] = array_intersect_key($data['items'], $this->items);
            $this->put($kind, $this->pruneHeroReferences($data));
        }

        $data = $this->read('recipes_resolved');
        $data['recipes'] = array_values(array_filter($data['recipes'], fn (array $recipe): bool => isset($this->items[$recipe['result']['item_id']])));
        $this->put('recipes_resolved', $data);

        $data = $this->read('recipes_inherited');
        $data['recipes'] = array_intersect_key($data['recipes'], $this->items);
        $this->put('recipes_inherited', $data);

        $this->shops();

        $data = $this->read('icon_index');
        $data['heroes'] = $this->onlyHeroKeys($data['heroes']);
        $data['items'] = array_intersect_key($data['items'], $this->items);
        $data['abilities'] = array_map(
            fn (array $entry): array => [...$entry, 'heroes' => array_values(array_intersect($entry['heroes'] ?? [], self::HEROES))],
            array_intersect_key($data['abilities'], $this->abilities),
        );
        unset($data['shared_ability_icons']);
        foreach (['heroes', 'items', 'abilities', 'attributes'] as $section) {
            $data[$section] = array_map(fn (array $entry): array => [...$entry, 'file' => null], $data[$section]);
        }
        $data['note'] = 'Sample data: icon files are not included.';
        unset($data['counts']);
        $this->put('icon_index', $data);
    }

    /** The two shops that sell the most sample items, limited to those items. */
    private function shops(): void
    {
        $data = $this->read('shops');

        $shops = array_map(function (array $shop): array {
            $inventory = [];

            foreach ($shop['inventory'] as $slot) {
                $candidates = array_values(array_filter(
                    $slot['item_id_candidates_by_name'] ?? [],
                    fn (string $code): bool => isset($this->items[$code]),
                ));

                if ($candidates !== []) {
                    $inventory[] = [...$slot, 'item_id_candidates_by_name' => $candidates];
                }
            }

            return [...$shop, 'inventory' => $inventory];
        }, $data['shops']);

        usort($shops, fn (array $a, array $b): int => [count($b['inventory']), $a['shop_id']] <=> [count($a['inventory']), $b['shop_id']]);
        $data['shops'] = array_slice($shops, 0, self::SHOPS);

        $this->put('shops', $data);
    }

    private function buildFiles(): void
    {
        foreach (['complete_builds', 'hero_build_claims'] as $kind) {
            $data = $this->read($kind);
            $data['heroes'] = $this->onlyHeroKeys($data['heroes']);
            $this->put($kind, $data);
        }

        $data = $this->read('situational_items');
        foreach ($data['rules'] as &$rule) {
            $rule['value']['answer_items'] = array_filter(array_map(
                fn (array $answers): array => array_values(array_filter($answers, fn (array $answer): bool => isset($this->items[$answer['item_id']]))),
                $rule['value']['answer_items'],
            ));
        }
        unset($rule);
        $this->put('situational_items', $this->pruneHeroReferences($data));

        $data = $this->read('matchup_table');
        $data['pairs'] = array_map(fn (array $pairs): array => $this->onlyHeroKeys($pairs), $this->onlyHeroKeys($data['pairs']));
        $data['hero_summary'] = array_map(function (array $summary): array {
            $summary['top_explain'] = $this->onlyHeroKeys($summary['top_explain'] ?? []);

            return $summary;
        }, $this->onlyHeroKeys($data['hero_summary']));
        $this->put('matchup_table', $this->pruneHeroReferences($data));
    }

    private function mechanicsFiles(): void
    {
        foreach (['formulas', 'gameplay_constants', 'gameplay_constants_resolved', 'damage_tables'] as $kind) {
            $this->put($kind, $this->read($kind));
        }
    }

    private function sharedFiles(): void
    {
        foreach ([SourceImporter::PHASE_9, EngineConfigImporter::RULES] as $file) {
            $this->putFile($file, $this->source->json($file));
        }

        // Only the table of the registry; the notes around it are not needed.
        $rows = array_filter(
            preg_split('/\R/', $this->source->text(SourceImporter::REGISTRY)) ?: [],
            fn (string $line): bool => str_starts_with($line, '|'),
        );
        $this->write(SourceImporter::REGISTRY, "# Source Registry (sample)\n\n".implode("\n", $rows)."\n");

        $diff = $this->source->json(VersionChangeImporter::DIFF);
        $diff['heroes'] = $this->onlyHeroKeys($diff['heroes']);
        $diff['abilities'] = array_filter(
            $diff['abilities'],
            fn (string $key): bool => $this->isHero(explode('/', $key)[0]),
            ARRAY_FILTER_USE_KEY,
        );
        $diff['items'] = array_filter($diff['items'], fn (array $item): bool => isset($this->items[$item['item_id_6.83se'] ?? '']));
        $diff['constants'] = array_filter($diff['constants'], fn (array $constant): bool => $constant['status'] !== 'UNCHANGED');
        unset($diff['summary']);
        $this->putFile(VersionChangeImporter::DIFF, $diff);
    }

    private function isHero(string $code): bool
    {
        return in_array($code, self::HEROES, true);
    }

    /**
     * @param  array<array-key, mixed>  $byHero
     * @return array<array-key, mixed>
     */
    private function onlyHeroKeys(array $byHero): array
    {
        return array_intersect_key($byHero, array_flip(self::HEROES));
    }

    /**
     * Drop list entries that point at a hero outside the sample, at any depth,
     * so the demo never links to a missing hero.
     *
     * @param  array<array-key, mixed>  $data
     * @return array<array-key, mixed>
     */
    private function pruneHeroReferences(array $data): array
    {
        $isList = array_is_list($data);

        if ($isList) {
            $data = array_values(array_filter(
                $data,
                fn (mixed $entry): bool => ! is_array($entry)
                    || ! is_string($entry['hero_id'] ?? null)
                    || $this->isHero($entry['hero_id']),
            ));
        }

        return array_map(
            fn (mixed $value): mixed => is_array($value) ? $this->pruneHeroReferences($value) : $value,
            $data,
        );
    }

    /** @return array<array-key, mixed> */
    private function read(string $kind): array
    {
        return $this->source->json($this->layout->path($kind));
    }

    /** @param  array<array-key, mixed>  $data */
    private function put(string $kind, array $data): void
    {
        $this->putFile($this->layout->path($kind), $data);
    }

    /** @param  array<array-key, mixed>  $data */
    private function putFile(string $file, array $data): void
    {
        $this->write($file, json_encode(
            $data,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION | JSON_THROW_ON_ERROR,
        )."\n");
    }

    private function write(string $file, string $contents): void
    {
        File::ensureDirectoryExists(dirname($this->output.'/'.$file));
        File::put($this->output.'/'.$file, $contents);
        $this->written[$file] = true;
    }
}
