<?php

namespace App\Import\Importers;

use App\Import\BulkInserter;
use App\Import\ImportContext;
use App\Import\ImportException;

/**
 * situational-items.json -> situational_rules.
 */
final readonly class SituationalRuleImporter implements VersionImporter
{
    public function __construct(private BulkInserter $inserter) {}

    public function import(ImportContext $context): void
    {
        $file = $context->layout->path('situational_items');
        $rows = [];

        foreach (Records::collection($context->json('situational_items'), 'rules', $file) as $rule) {
            $value = is_array($rule['value'] ?? null) ? $rule['value'] : [];
            $claim = Records::string($rule['claim_id'] ?? null)
                ?? throw ImportException::inFile($file, 'rule without claim_id');
            $answers = is_array($value['answer_items'] ?? null) ? $value['answer_items'] : [];

            foreach ($answers as $items) {
                foreach ((array) $items as $item) {
                    if (is_array($item) && $context->itemId($item['item_id'] ?? null) === null) {
                        $context->warn("situational_rules: {$claim} answer item ".($item['item_id'] ?? '?').' is unknown');
                    }
                }
            }

            $rows[] = [
                'game_version_id' => $context->gameVersionId,
                'threat' => Records::string($value['threat'] ?? null)
                    ?? throw ImportException::inFile($file, "rule {$claim} has no threat"),
                'claim_code' => $claim,
                'status' => Records::string($rule['knowledge_status'] ?? null),
                'answer_items' => $answers,
                'hooks' => [
                    'hero_hook' => $value['hero_hook'] ?? null,
                    'heroes_matching_hook' => $value['heroes_matching_hook'] ?? [],
                ],
                'detail' => [
                    'description' => $value['description'] ?? null,
                    'answer_categories' => $value['answer_categories'] ?? [],
                    ...Records::without($rule, ['claim_id', 'value', 'knowledge_status']),
                ],
            ];
        }

        $context->count('situational_rules', $this->inserter->insert('situational_rules', $rows));
    }
}
