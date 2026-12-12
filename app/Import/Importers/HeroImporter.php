<?php

namespace App\Import\Importers;

use App\Import\BulkInserter;
use App\Import\ImportContext;
use App\Import\ImportException;
use Illuminate\Support\Facades\DB;

/**
 * heroes.json + hero-explanations, hero-profiles, hero-traits and
 * hero-derived-stats -> heroes. matchup_summary is filled by the matchup
 * importer.
 */
final readonly class HeroImporter implements VersionImporter
{
    private const array ATTRIBUTES = ['STR', 'AGI', 'INT'];

    private const array ATTACK_TYPES = ['MELEE', 'RANGED'];

    public function __construct(private BulkInserter $inserter) {}

    public function import(ImportContext $context): void
    {
        $file = $context->layout->path('heroes');
        $heroes = Records::collection($context->json('heroes'), 'heroes', $file);

        $explanations = Records::keyBy(
            Records::collection($context->json('hero_explanations'), 'heroes', $context->layout->path('hero_explanations')),
            'hero_id',
            $context->layout->path('hero_explanations'),
        );
        $profiles = Records::collection($context->json('hero_profiles'), 'heroes', $context->layout->path('hero_profiles'));
        $traits = Records::collection($context->json('hero_traits'), 'heroes', $context->layout->path('hero_traits'));
        $derived = Records::keyBy(
            Records::collection($context->json('hero_derived_stats'), 'heroes', $context->layout->path('hero_derived_stats')),
            'hero_id',
            $context->layout->path('hero_derived_stats'),
        );

        $rows = [];
        foreach ($heroes as $hero) {
            $code = Records::string($hero['hero_id'] ?? null)
                ?? throw ImportException::inFile($file, 'hero without hero_id');

            if (isset($rows[$code])) {
                $context->warn("heroes: duplicate hero {$code} skipped");

                continue;
            }

            $explanation = $explanations[$code] ?? null;
            if ($explanation === null) {
                $context->warn("heroes: {$code} has no explanation record");
            }

            foreach (['profile' => $profiles, 'traits' => $traits, 'derived stats' => $derived] as $label => $source) {
                if (! isset($source[$code])) {
                    $context->warn("heroes: {$code} has no {$label} record");
                }
            }

            $icon = $context->icons->heroIcon($code);

            $rows[$code] = [
                'game_version_id' => $context->gameVersionId,
                'hero_code' => $code,
                'name' => Records::string($hero['name'] ?? null) ?? $code,
                'faction' => Records::string($hero['tavern']['faction'] ?? null),
                'aliases' => $this->aliases($hero, $explanation),
                'primary_attribute' => $this->primaryAttribute($hero, $code, $file),
                'attack_type' => $this->attackType($hero, $explanation, $code, $context),
                'base_stats' => [
                    'stats' => $this->values($hero['stats'] ?? []),
                    'attack' => $this->values($hero['attack'] ?? []),
                    'movement' => $this->values($hero['movement'] ?? []),
                ],
                'derived_stats' => isset($derived[$code])
                    ? Records::without($derived[$code], ['hero_id', 'name'])
                    : null,
                'profile' => isset($profiles[$code])
                    ? Records::without($profiles[$code], ['hero_id', 'name'])
                    : null,
                'traits' => is_array($traits[$code]['traits'] ?? null) ? $traits[$code]['traits'] : null,
                'roles' => is_array($explanation['roles'] ?? null) ? $explanation['roles'] : null,
                'explanation' => $explanation !== null
                    ? Records::without($explanation, ['hero_id', 'name', 'alternate_names', 'icon', 'icon_status', 'roles'])
                    : null,
                'matchup_summary' => null,
                'icon_path' => $icon['path'],
                'icon_source' => $icon['source'],
            ];
        }

        $context->count('heroes', $this->inserter->insert('heroes', array_values($rows)));

        $context->heroIds = DB::table('heroes')
            ->where('game_version_id', $context->gameVersionId)
            ->pluck('id', 'hero_code')
            ->map(fn (mixed $id): int => (int) $id)
            ->all();
    }

    /**
     * @param  array<string, mixed>  $hero
     * @param  array<string, mixed>|null  $explanation
     * @return list<string>
     */
    private function aliases(array $hero, ?array $explanation): array
    {
        $names = [
            ...(array) ($hero['proper_names'] ?? []),
            ...(array) ($explanation['alternate_names'] ?? []),
        ];

        return array_values(array_unique(array_filter(
            array_map(fn (mixed $name): string => is_string($name) ? trim($name) : '', $names),
            fn (string $name): bool => $name !== '',
        )));
    }

    /** @param  array<string, mixed>  $hero */
    private function primaryAttribute(array $hero, string $code, string $file): string
    {
        $value = $hero['stats']['Primary']['value'] ?? null;

        if (! in_array($value, self::ATTRIBUTES, true)) {
            throw ImportException::inFile($file, "hero {$code} has no valid primary attribute");
        }

        return $value;
    }

    /**
     * Attack type comes from the explanation. Without one, fall back to the
     * WC3 weapon type convention used in heroes.json inferences.
     *
     * @param  array<string, mixed>  $hero
     * @param  array<string, mixed>|null  $explanation
     */
    private function attackType(array $hero, ?array $explanation, string $code, ImportContext $context): string
    {
        $value = $explanation['attack']['value'] ?? null;

        if (in_array($value, self::ATTACK_TYPES, true)) {
            return $value;
        }

        $context->warn("heroes: {$code} attack type derived from weapon type");

        return ($hero['attack']['weapTp1']['value'] ?? null) === 'normal' ? 'MELEE' : 'RANGED';
    }

    /**
     * heroes.json wraps each stat in an evidence object; keep only the values.
     *
     * @return array<string, mixed>
     */
    private function values(mixed $fields): array
    {
        if (! is_array($fields)) {
            return [];
        }

        $values = [];
        foreach ($fields as $key => $field) {
            $values[(string) $key] = is_array($field) && array_key_exists('value', $field) ? $field['value'] : $field;
        }

        return $values;
    }
}
