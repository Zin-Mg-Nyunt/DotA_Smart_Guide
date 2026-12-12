<?php

namespace App\Import\Importers;

use App\Import\BulkInserter;
use App\Import\ImportContext;
use App\Import\ImportException;
use App\Models\Recipe;
use Illuminate\Support\Facades\DB;

/**
 * 6.78c recipes.json, or 6.83se recipes-resolved + recipes-inherited
 * -> recipes, recipe_components.
 *
 * 6.83se: resolved (tooltip) recipes are the main source; an inherited 6.78c
 * recipe is only added for a result that has no resolved recipe, because an
 * INHERITED claim never raises another claim's status.
 */
final readonly class RecipeImporter implements VersionImporter
{
    public function __construct(private BulkInserter $inserter) {}

    public function import(ImportContext $context): void
    {
        if ($context->layout->has('recipes')) {
            $this->importScriptRecipes($context);

            return;
        }

        $resolvedResults = $this->importResolvedRecipes($context);
        $this->importInheritedRecipes($context, $resolvedResults);
    }

    /**
     * 6.78c: the recipe scroll is listed as a component; it becomes the
     * recipe's scroll item.
     */
    private function importScriptRecipes(ImportContext $context): void
    {
        $file = $context->layout->path('recipes');

        foreach (Records::collection($context->json('recipes'), 'recipes', $file) as $recipe) {
            $resultCode = Records::string($recipe['result']['item_id'] ?? null);
            $scroll = null;
            $components = [];

            foreach ((array) ($recipe['components'] ?? []) as $component) {
                if (! is_array($component)) {
                    continue;
                }

                $code = Records::string($component['item_id'] ?? null);

                if ($scroll === null && $code !== null && $context->icons->isRecipeScroll($code)) {
                    $scroll = $component;

                    continue;
                }

                $components[] = [
                    'name' => Records::string($component['name'] ?? null) ?? $code ?? '?',
                    'item_code' => $code,
                    'quantity' => max(1, Records::int($component['qty'] ?? null) ?? 1),
                    'alt_group' => null,
                ];
            }

            $this->store($context, $resultCode, $components, [
                'scroll_item_id' => $context->itemId($scroll['item_id'] ?? null),
                'scroll_cost' => Records::int($scroll['unit_cost'] ?? null) ?? Records::int($recipe['tooltip']['recipe_cost'] ?? null),
                'total_cost' => Records::int($recipe['tooltip']['total_cost'] ?? null) ?? $this->sumCost($recipe),
                'status' => Records::string($recipe['status'] ?? null) ?? 'UNKNOWN',
                'status_note' => Records::string($recipe['status_note'] ?? null),
                'source' => Recipe::SOURCE_MAP,
                'detail' => Records::without($recipe, ['game_version_id', 'result', 'components', 'status', 'status_note']),
            ]);
        }
    }

    /**
     * @return array<string, true> result item codes with a resolved recipe
     */
    private function importResolvedRecipes(ImportContext $context): array
    {
        $file = $context->layout->path('recipes_resolved');
        $parser = new RecipeComponentParser;
        $results = [];

        foreach (Records::collection($context->json('recipes_resolved'), 'recipes', $file) as $recipe) {
            $resultCode = Records::string($recipe['result']['item_id'] ?? null);
            $components = $parser->parse((array) ($recipe['components'] ?? []));

            foreach ($parser->problems as $problem) {
                $context->warn('recipes: '.($resultCode ?? '?')." {$problem}");
            }

            if ($resultCode !== null) {
                $results[$resultCode] = true;
            }

            $this->store($context, $resultCode, $components, [
                'scroll_item_id' => null,
                'scroll_cost' => Records::int($recipe['recipe_scroll_cost'] ?? null),
                'total_cost' => Records::int($recipe['tooltip_total_cost'] ?? null),
                'status' => Records::string($recipe['status'] ?? null) ?? 'UNKNOWN',
                'status_note' => Records::string($recipe['status_note'] ?? null),
                'source' => Recipe::SOURCE_MAP,
                'detail' => Records::without($recipe, ['game_version_id', 'components', 'recipe_scroll_cost', 'tooltip_total_cost', 'status', 'status_note']),
            ]);
        }

        return $results;
    }

    /** @param  array<string, true>  $resolvedResults */
    private function importInheritedRecipes(ImportContext $context, array $resolvedResults): void
    {
        $file = $context->layout->path('recipes_inherited');
        $recipes = $context->json('recipes_inherited')['recipes'] ?? null;

        if (! is_array($recipes)) {
            throw ImportException::inFile($file, 'expected a "recipes" object');
        }

        foreach ($recipes as $resultCode => $variants) {
            $resultCode = (string) $resultCode;

            if (isset($resolvedResults[$resultCode]) || ! is_array($variants)) {
                continue;
            }

            foreach ($variants as $variant) {
                if (! is_array($variant)) {
                    continue;
                }

                $components = [];
                foreach ((array) ($variant['components'] ?? []) as $component) {
                    if (! is_array($component)) {
                        continue;
                    }

                    $code = Records::string($component['item_id_6.83se'] ?? null);
                    $components[] = [
                        'name' => Records::string($component['name'] ?? null) ?? $code ?? '?',
                        'item_code' => $code,
                        'quantity' => max(1, Records::int($component['qty'] ?? null) ?? 1),
                        'alt_group' => null,
                    ];
                }

                $this->store($context, $resultCode, $components, [
                    'scroll_item_id' => null,
                    'scroll_cost' => null,
                    'total_cost' => null,
                    'status' => Records::string($variant['knowledge_status'] ?? null) ?? 'INHERITED',
                    'status_note' => null,
                    'source' => Recipe::SOURCE_INHERITED,
                    'detail' => Records::without($variant, ['components', 'knowledge_status']),
                ]);
            }
        }
    }

    /**
     * @param  list<array{name: string, item_code: string|null, quantity: int, alt_group: int|null}>  $components
     * @param  array<string, mixed>  $attributes
     */
    private function store(ImportContext $context, ?string $resultCode, array $components, array $attributes): void
    {
        $resultId = $context->itemId($resultCode);

        if ($resultId === null) {
            $context->warn('recipes: result item '.($resultCode ?? '?').' is unknown; recipe skipped');

            return;
        }

        $recipeId = (int) DB::table('recipes')->insertGetId($this->inserter->encode([
            'game_version_id' => $context->gameVersionId,
            'result_item_id' => $resultId,
            ...$attributes,
        ]));
        $context->count('recipes', 1);

        $rows = [];
        foreach ($components as $position => $component) {
            $itemId = $context->itemId($component['item_code']);

            if ($itemId === null) {
                $context->warn("recipes: {$resultCode} component \"{$component['name']}\" is unresolved");
            }

            $rows[] = [
                'recipe_id' => $recipeId,
                'item_id' => $itemId,
                'component_name' => $component['name'],
                'quantity' => $component['quantity'],
                'alt_group' => $component['alt_group'],
                'position' => $position + 1,
            ];
        }

        $context->count('recipe_components', $this->inserter->insert('recipe_components', $rows));
    }

    /** @param  array<string, mixed>  $recipe */
    private function sumCost(array $recipe): ?int
    {
        $total = 0;

        foreach ((array) ($recipe['components'] ?? []) as $component) {
            $cost = is_array($component) ? Records::int($component['unit_cost'] ?? null) : null;

            if ($cost === null) {
                return null;
            }

            $total += $cost * max(1, Records::int($component['qty'] ?? null) ?? 1);
        }

        return $total;
    }
}
