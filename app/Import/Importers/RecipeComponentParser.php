<?php

namespace App\Import\Importers;

/**
 * Turns a 6.83se recipe component list into components with alternative
 * groups. The tooltip parser leaves an "or" between alternatives as an empty
 * token (no name, no item, no quantity), for example Power Treads:
 * Boots, Gloves, Band, <or>, Robe, <or>, Belt -> Band / Robe / Belt are
 * "one of".
 */
final class RecipeComponentParser
{
    /** @var list<string> */
    public array $problems = [];

    /**
     * @param  array<array-key, mixed>  $tokens  components in tooltip order
     * @return list<array{name: string, item_code: string|null, quantity: int, alt_group: int|null}>
     */
    public function parse(array $tokens): array
    {
        $this->problems = [];
        $components = [];
        $groups = 0;
        $pendingGroup = null;

        foreach ($tokens as $token) {
            if (! is_array($token)) {
                continue;
            }

            if ($this->isSeparator($token)) {
                $last = array_key_last($components);

                if ($last === null || $pendingGroup !== null) {
                    $this->problems[] = 'an "or" token has no component before it';

                    continue;
                }

                $components[$last]['alt_group'] ??= ++$groups;
                $pendingGroup = $components[$last]['alt_group'];

                continue;
            }

            $name = Records::string($token['name'] ?? null);
            $code = Records::string($token['item_id'] ?? null);

            $components[] = [
                'name' => $name ?? $code ?? '?',
                'item_code' => $code,
                'quantity' => max(1, Records::int($token['qty'] ?? null) ?? 1),
                'alt_group' => $pendingGroup,
            ];
            $pendingGroup = null;
        }

        if ($pendingGroup !== null) {
            $this->problems[] = 'an "or" token has no component after it';
        }

        return $components;
    }

    /** @param  array<string, mixed>  $token */
    private function isSeparator(array $token): bool
    {
        return ($token['name'] ?? null) === null
            && ($token['item_id'] ?? null) === null
            && ($token['qty'] ?? null) === null;
    }
}
