<?php

namespace App\Domain\Recommendation;

use App\Domain\Catalog\DatasetRevision;
use App\Models\GameVersion;
use App\Models\Hero;
use App\Models\Item;
use App\Models\SituationalRule;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Builds EngineData for a version from the imported tables; cached until the
 * next import.
 */
final readonly class EngineDataLoader
{
    public function __construct(private DatasetRevision $revision) {}

    public function load(GameVersion $version, EngineRules $rules): EngineData
    {
        // Cached as plain arrays: the cache store does not unserialize objects.
        $fields = Cache::rememberForever(
            "engine:data:{$version->id}:{$this->revision->current()}",
            fn (): array => $this->read($version, $rules),
        );

        return new EngineData(...$fields);
    }

    /** @return array<string, mixed> EngineData constructor arguments */
    private function read(GameVersion $version, EngineRules $rules): array
    {
        $heroes = Hero::query()->forVersion($version)->get(['id', 'hero_code', 'name', 'primary_attribute', 'traits', 'roles']);
        $codes = $heroes->pluck('hero_code', 'id')->all();
        $itemCodes = Item::query()->forVersion($version)->pluck('item_code', 'id')->all();

        return [
            'version' => $version->code,
            'heroes' => $heroes->mapWithKeys(fn (Hero $hero): array => [$hero->hero_code => [
                'name' => $hero->name,
                'primary' => $hero->primary_attribute,
                'traits' => is_array($hero->traits) ? $hero->traits : [],
                'roles' => array_map(fn (array $role): string => (string) ($role['en'] ?? ''), $hero->roles ?? []),
            ]])->all(),
            'matchups' => $this->matchups($version, $codes),
            'builds' => $this->builds($version, $codes),
            'ownClaims' => $this->ownClaims($version, $codes),
            'threatRules' => $this->threatRules($version, $rules),
            'items' => $this->items($version, $itemCodes),
        ];
    }

    /**
     * @param  array<int, string>  $codes
     * @return array<string, array<string, float>>
     */
    private function matchups(GameVersion $version, array $codes): array
    {
        $result = [];

        foreach (DB::table('hero_matchups')->where('game_version_id', $version->id)->get(['hero_id', 'opponent_id', 'score']) as $row) {
            $result[$codes[$row->hero_id]][$codes[$row->opponent_id]] = (float) $row->score;
        }

        return $result;
    }

    /**
     * @param  array<int, string>  $codes
     * @return array<string, array<string, list<array<string, mixed>>>>
     */
    private function builds(GameVersion $version, array $codes): array
    {
        $rows = DB::table('hero_builds')
            ->join('items', 'items.id', '=', 'hero_builds.item_id')
            ->where('hero_builds.game_version_id', $version->id)
            ->orderBy('hero_builds.hero_id')
            ->orderBy('hero_builds.position')
            ->get(['hero_builds.hero_id', 'hero_builds.phase', 'hero_builds.source', 'hero_builds.ref',
                'hero_builds.knowledge_status', 'hero_builds.reason', 'items.item_code', 'items.name', 'items.cost']);

        $result = [];
        foreach ($rows as $row) {
            $result[$codes[$row->hero_id]][$row->phase][] = [
                'item_id' => $row->item_code,
                'item_name' => $row->name,
                'cost' => $row->cost === null ? null : (int) $row->cost,
                'source' => $row->source,
                'ref' => $row->ref,
                'knowledge_status' => $row->knowledge_status,
                'reason' => $row->reason,
            ];
        }

        return $result;
    }

    /**
     * The first FOR claim per item of each hero (the reference engine's
     * setdefault).
     *
     * @param  array<int, string>  $codes
     * @return array<string, array<string, array{claim_id: string, phase: string|null, status: string|null}>>
     */
    private function ownClaims(GameVersion $version, array $codes): array
    {
        $result = [];

        foreach (DB::table('hero_build_claims')->where('game_version_id', $version->id)->orderBy('id')->get(['hero_id', 'data']) as $row) {
            $hero = $codes[$row->hero_id];
            $data = json_decode((string) $row->data, true);

            foreach ($data['build_claims'] ?? [] as $claim) {
                $value = $claim['value'] ?? [];
                $item = $value['item_id'] ?? null;

                if (($value['stance'] ?? null) === 'FOR' && is_string($item) && $item !== '' && ! isset($result[$hero][$item])) {
                    $result[$hero][$item] = [
                        'claim_id' => (string) $claim['claim_id'],
                        'phase' => $value['phase'] ?? null,
                        'status' => $claim['knowledge_status'] ?? null,
                    ];
                }
            }
        }

        return $result;
    }

    /**
     * Threat rules with their hooked heroes; hook lines whose basis names an
     * excluded word (hook_exclude) are left out.
     *
     * @return array<string, array{claim_id: string, status: string|null, answer_items: array<string, list<array<string, mixed>>>, hook: array<string, string>}>
     */
    private function threatRules(GameVersion $version, EngineRules $rules): array
    {
        $exclude = $rules->table('hook_exclude');
        $result = [];

        foreach (SituationalRule::query()->forVersion($version)->orderBy('id')->get() as $rule) {
            $hook = [];

            foreach ($rule->hooks['heroes_matching_hook'] ?? [] as $line) {
                $basis = implode('; ', $line['basis'] ?? []);
                $lower = mb_strtolower($basis);

                foreach ($exclude[$rule->threat] ?? [] as $word) {
                    if (str_contains($lower, $word)) {
                        continue 2;
                    }
                }

                $hook[$line['hero_id']] = $basis;
            }

            $result[$rule->threat] = [
                'claim_id' => $rule->claim_code,
                'status' => $rule->status,
                'answer_items' => $rule->answer_items ?? [],
                'hook' => $hook,
            ];
        }

        return $result;
    }

    /**
     * @param  array<int, string>  $codes
     * @return array<string, array{name: string, cost: int, groups: array<string, float>}>
     */
    private function items(GameVersion $version, array $codes): array
    {
        $groups = [];
        foreach (DB::table('item_usage')->where('game_version_id', $version->id)->get(['item_id', 'hero_groups']) as $row) {
            foreach (json_decode((string) $row->hero_groups, true) ?? [] as $group) {
                $groups[$codes[$row->item_id]][(string) $group['group']] = (float) ($group['share'] ?? 0);
            }
        }

        return Item::query()
            ->forVersion($version)
            ->whereNotNull('explanation')
            ->get(['item_code', 'name', 'cost'])
            ->mapWithKeys(fn (Item $item): array => [$item->item_code => [
                'name' => $item->name,
                'cost' => (int) ($item->cost ?? 0),
                'groups' => $groups[$item->item_code] ?? [],
            ]])
            ->all();
    }
}
