<?php

namespace App\Import\Importers;

use App\Import\BulkInserter;
use App\Import\IconCatalog;
use App\Import\ImportContext;
use App\Import\Json;
use App\Models\Item;
use Illuminate\Support\Facades\DB;

/**
 * items.json (+ 6.83se items-recipe-results), item-explanations, item guide,
 * item script mechanics and the icon index -> items.
 *
 * Every standard item object is imported, so recipes and shops can refer to
 * it; is_purchasable marks the ones in the app's item list. 6.78c
 * non-standard items live in non-standard/ and are never read.
 */
final readonly class ItemImporter implements VersionImporter
{
    public function __construct(private BulkInserter $inserter) {}

    public function import(ImportContext $context): void
    {
        $objects = $this->objects($context);

        $explanations = Records::keyBy(
            Records::collection($context->json('item_explanations'), 'items', $context->layout->path('item_explanations')),
            'item_id',
            $context->layout->path('item_explanations'),
        );
        $guide = Records::collection($context->json('item_guide'), 'items', $context->layout->path('item_guide'));
        $mechanics = $this->scriptMechanics($context);

        foreach ($context->icons->itemCodes() as $code) {
            if (! isset($objects[$code]) && $context->icons->isListedItem($code)) {
                $context->warn("items: {$code} is in the icon index but not in the item objects");
            }
        }

        $rows = [];
        foreach ($objects as $code => $object) {
            $explanation = $explanations[$code] ?? null;
            $guideRecord = $guide[$code] ?? null;
            $icon = $context->icons->itemIcon($code);
            // The app-facing name; object names can carry variant suffixes
            // such as "Power Treads (Agility)". The object name stays in
            // object_data.
            $name = Records::string($explanation['name'] ?? null)
                ?? Records::string($object['name'] ?? null)
                ?? $code;

            $rows[] = [
                'game_version_id' => $context->gameVersionId,
                'item_code' => $code,
                'name' => $name,
                'cost' => Records::int($explanation['goldcost'] ?? null)
                    ?? Records::int($object['stored']['goldcost'] ?? null)
                    ?? Records::int($guideRecord['goldcost'] ?? null),
                'kind' => $this->kind($context->icons, $code, $name),
                'is_purchasable' => $context->icons->isListedItem($code),
                'is_standard' => true,
                'existence_status' => $context->icons->itemSource($code) === IconCatalog::SOURCE_CONFLICTED ? 'CONFLICTED' : 'OK',
                'stats' => is_array($guideRecord['simulator_effects'] ?? null) ? $guideRecord['simulator_effects'] : null,
                'tooltip_en' => Records::string($explanation['tooltip_en'] ?? null)
                    ?? Records::string($object['tooltip']['text'] ?? null),
                'explanation' => $explanation !== null
                    ? Records::without($explanation, ['item_id', 'name', 'goldcost', 'icon', 'icon_status', 'tooltip_en'])
                    : null,
                'guide' => $guideRecord !== null
                    ? Records::without($guideRecord, ['item_id', 'name', 'goldcost', 'simulator_effects'])
                    : null,
                'script_mechanics' => $mechanics[$code] ?? null,
                'object_data' => Records::without($object, ['item_id', 'game_version_id', 'sold_at']),
                'sold_at' => $object['sold_at'] ?? [],
                'icon_path' => $icon['path'],
                'icon_source' => $icon['source'],
            ];
        }

        $context->count('items', $this->inserter->insert('items', $rows));

        $context->itemIds = DB::table('items')
            ->where('game_version_id', $context->gameVersionId)
            ->pluck('id', 'item_code')
            ->map(fn (mixed $id): int => (int) $id)
            ->all();
    }

    /**
     * Item objects by code. The 6.78c script item table lists some objects
     * twice; those records are merged and their shop entries combined.
     *
     * @return array<string, array<string, mixed>>
     */
    private function objects(ImportContext $context): array
    {
        $kinds = ['items'];
        if ($context->layout->has('items_recipe_results')) {
            $kinds[] = 'items_recipe_results';
        }

        $objects = [];
        foreach ($kinds as $kind) {
            $file = $context->layout->path($kind);

            foreach (Records::collection($context->json($kind), 'items', $file) as $record) {
                $code = Records::string($record['item_id'] ?? null);

                if ($code === null) {
                    $context->warn("items: record without item_id in {$file} skipped");

                    continue;
                }

                $objects[$code] = isset($objects[$code])
                    ? $this->merge($context, $code, $objects[$code], $record)
                    : $record;
            }
        }

        return $objects;
    }

    /**
     * Keep the first record and add the shop entries of the second. Records
     * may differ only in sold_at and in identity.note (the script line).
     *
     * @param  array<string, mixed>  $first
     * @param  array<string, mixed>  $second
     * @return array<string, mixed>
     */
    private function merge(ImportContext $context, string $code, array $first, array $second): array
    {
        if ($this->comparable($first) !== $this->comparable($second)) {
            $context->warn("items: duplicate records of {$code} differ beyond shops and script line; the first record is kept");
        }

        $soldAt = [];
        foreach ([...(array) ($first['sold_at'] ?? []), ...(array) ($second['sold_at'] ?? [])] as $entry) {
            $soldAt[Json::encode($entry)] ??= $entry;
        }

        $first['sold_at'] = array_values($soldAt);
        $first['duplicate_records'] = ($first['duplicate_records'] ?? 1) + 1;

        return $first;
    }

    /**
     * @param  array<string, mixed>  $record
     * @return array<string, mixed>
     */
    private function comparable(array $record): array
    {
        unset($record['sold_at'], $record['duplicate_records']);

        if (is_array($record['identity'] ?? null)) {
            unset($record['identity']['note']);
        }

        return $record;
    }

    /**
     * Script mechanics by item code (6.78c: list, 6.83se: inherited object).
     *
     * @return array<string, array<string, mixed>>
     */
    private function scriptMechanics(ImportContext $context): array
    {
        $file = $context->layout->path('item_script_mechanics');
        $records = Records::collection($context->json('item_script_mechanics'), 'items', $file);

        $mechanics = [];
        foreach ($records as $key => $record) {
            $code = Records::string($record['item_id'] ?? null) ?? (is_string($key) ? $key : null);

            if ($code === null) {
                continue;
            }

            $record = Records::without($record, ['item_id', 'name']);

            if (isset($mechanics[$code])) {
                $mechanics[$code] = $this->mergeMechanics($context, $code, $mechanics[$code], $record);

                continue;
            }

            $mechanics[$code] = $record;
        }

        return $mechanics;
    }

    /**
     * Duplicate script records of one item (6.78c) are merged: stated rules
     * are combined; any other difference is reported.
     *
     * @param  array<string, mixed>  $first
     * @param  array<string, mixed>  $second
     * @return array<string, mixed>
     */
    private function mergeMechanics(ImportContext $context, string $code, array $first, array $second): array
    {
        $rules = [];
        foreach ([...(array) ($first['stated_rules'] ?? []), ...(array) ($second['stated_rules'] ?? [])] as $rule) {
            $rules[Json::encode($rule)] ??= $rule;
        }

        if (Records::without($first, ['stated_rules']) != Records::without($second, ['stated_rules'])) {
            $context->warn("items: duplicate script mechanics of {$code} differ beyond stated rules; the first record is kept");
        }

        $first['stated_rules'] = array_values($rules);

        return $first;
    }

    private function kind(IconCatalog $icons, string $code, string $name): string
    {
        if ($icons->hasItem($code)) {
            return $icons->isRecipeScroll($code) ? Item::KIND_RECIPE : Item::KIND_ITEM;
        }

        return str_ends_with($name, ' Recipe') ? Item::KIND_RECIPE : Item::KIND_ITEM;
    }
}
