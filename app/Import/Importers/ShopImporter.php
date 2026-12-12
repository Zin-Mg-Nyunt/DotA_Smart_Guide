<?php

namespace App\Import\Importers;

use App\Import\BulkInserter;
use App\Import\ImportContext;
use App\Import\ImportException;
use Illuminate\Support\Facades\DB;

/**
 * shops.json -> shops, shop_items. 6.78c slots carry an item_id; 6.83se
 * slots carry item_id_candidates_by_name, resolved to the candidate in the
 * app's item list.
 */
final readonly class ShopImporter implements VersionImporter
{
    public function __construct(private BulkInserter $inserter) {}

    public function import(ImportContext $context): void
    {
        $file = $context->layout->path('shops');
        $shops = Records::collection($context->json('shops'), 'shops', $file);

        $seen = [];
        foreach ($shops as $shop) {
            $code = Records::string($shop['shop_id'] ?? null)
                ?? throw ImportException::inFile($file, 'shop without shop_id');

            if (isset($seen[$code])) {
                $context->warn("shops: duplicate shop {$code} skipped");

                continue;
            }

            $seen[$code] = true;

            $shopId = DB::table('shops')->insertGetId($this->inserter->encode([
                'game_version_id' => $context->gameVersionId,
                'shop_code' => $code,
                'name' => Records::string($shop['shop_name'] ?? null) ?? $code,
                'data' => [
                    ...Records::without($shop, ['shop_id', 'shop_name', 'game_version_id', 'inventory']),
                    'info_slots' => $this->infoSlots($shop),
                ],
            ]));
            $context->count('shops', 1);

            $context->count('shop_items', $this->inserter->insert(
                'shop_items',
                $this->slots($context, $code, (int) $shopId, (array) ($shop['inventory'] ?? [])),
            ));
        }
    }

    /**
     * @param  array<array-key, mixed>  $inventory
     * @return list<array<string, mixed>>
     */
    private function slots(ImportContext $context, string $shopCode, int $shopId, array $inventory): array
    {
        $rows = [];

        foreach ($inventory as $entry) {
            if (! is_array($entry) || $this->isInfoOnly($entry)) {
                continue;
            }

            $slot = Records::int($entry['slot'] ?? null);
            $itemCode = $this->resolve($context, $shopCode, $entry);

            if ($slot === null || $itemCode === null) {
                $context->warn("shop_items: {$shopCode} slot ".($slot ?? '?').' ('.($entry['placeholder_name'] ?? '?').') has no known item; skipped');

                continue;
            }

            $rows[] = [
                'shop_id' => $shopId,
                'item_id' => $context->itemIds[$itemCode],
                'slot' => $slot,
                'status' => Records::string($entry['status'] ?? null),
            ];
        }

        return $rows;
    }

    /**
     * 6.78c slots that only show a recipe ("You do not need to purchase a
     * recipe for this item"). Nothing is sold there, so they are kept in the
     * shop's data instead of shop_items.
     *
     * @param  array<string, mixed>  $entry
     */
    private function isInfoOnly(array $entry): bool
    {
        return is_string($entry['purchase'] ?? null) && str_starts_with($entry['purchase'], 'INFO_ONLY');
    }

    /**
     * @param  array<string, mixed>  $shop
     * @return list<array<string, mixed>>
     */
    private function infoSlots(array $shop): array
    {
        return array_values(array_filter(
            (array) ($shop['inventory'] ?? []),
            fn (mixed $entry): bool => is_array($entry) && $this->isInfoOnly($entry),
        ));
    }

    /** @param  array<string, mixed>  $entry */
    private function resolve(ImportContext $context, string $shopCode, array $entry): ?string
    {
        $direct = Records::string($entry['item_id'] ?? null);
        if ($direct !== null) {
            return isset($context->itemIds[$direct]) ? $direct : null;
        }

        $candidates = array_values(array_filter(
            (array) ($entry['item_id_candidates_by_name'] ?? []),
            fn (mixed $code): bool => is_string($code) && isset($context->itemIds[$code]),
        ));

        $listed = array_values(array_filter(
            $candidates,
            fn (string $code): bool => $context->icons->isListedItem($code),
        ));

        if (count($listed) > 1) {
            $context->warn("shop_items: {$shopCode} slot {$entry['slot']} matches several listed items (".implode(', ', $listed)."); {$listed[0]} used");
        }

        if ($listed === [] && $candidates !== []) {
            $context->warn("shop_items: {$shopCode} slot {$entry['slot']} has no listed candidate; {$candidates[0]} used");
        }

        return $listed[0] ?? $candidates[0] ?? null;
    }
}
