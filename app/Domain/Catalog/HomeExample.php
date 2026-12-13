<?php

namespace App\Domain\Catalog;

use App\Models\GameVersion;
use App\Models\Hero;
use App\Models\Item;
use Illuminate\Support\Collection;

/**
 * The fixed illustration of a Match mode result on the landing page. It is not
 * a live recommendation; only the names and icons come from the data.
 *
 * @phpstan-type Entry array{name: string, short: string, icon: string|null}
 */
final class HomeExample
{
    /** Short label (shown when there is no icon) and object code. */
    private const array SENTINEL = [['DR', 'Nbrn'], ['CM', 'Hjai'], ['SV', 'H001'], ['LN', 'H004'], ['PM', 'N01V']];

    private const array SCOURGE = [['PD', 'U00F'], ['LI', 'UC18'], ['RK', 'HC92'], ['SF', 'Nfir'], ['LC', 'Ulic']];

    private const array PHASES = [
        'START' => [['TG', 'I05C'], ['SL', 'I04Y'], ['BR', 'I04G'], ['BR', 'I04G']],
        'EARLY' => [['BT', 'I02O'], ['WD', 'I05G'], ['DU', 'I0GH']],
        'CORE' => [['PT', 'I02T'], ['BKB', 'I0FZ'], ['MK', 'I0A5']],
        'LATE' => [['BF', 'I0AI'], ['SA', 'I0AB'], ['BZ', 'I0A3'], ['MN', 'I0BE'], ['HT', 'I0A9'], ['BS', 'I06B']],
    ];

    /**
     * @return array{sentinel: list<Entry>, scourge: list<Entry>, phases: list<array{name: string, items: list<Entry>}>}
     */
    public function build(?GameVersion $version): array
    {
        $heroCodes = array_column([...self::SENTINEL, ...self::SCOURGE], 1);
        $itemCodes = array_column(array_merge(...array_values(self::PHASES)), 1);

        $heroes = $version === null ? new Collection : Hero::query()
            ->forVersion($version)
            ->whereIn('hero_code', $heroCodes)
            ->get(['hero_code', 'name', 'icon_path'])
            ->keyBy('hero_code');

        $items = $version === null ? new Collection : Item::query()
            ->forVersion($version)
            ->whereIn('item_code', $itemCodes)
            ->get(['item_code', 'name', 'icon_path'])
            ->keyBy('item_code');

        return [
            'sentinel' => $this->entries(self::SENTINEL, $heroes),
            'scourge' => $this->entries(self::SCOURGE, $heroes),
            'phases' => array_map(
                fn (string $name): array => ['name' => $name, 'items' => $this->entries(self::PHASES[$name], $items)],
                array_keys(self::PHASES),
            ),
        ];
    }

    /**
     * @param  list<array{string, string}>  $wanted
     * @param  Collection<array-key, Hero>|Collection<array-key, Item>  $rows
     * @return list<Entry>
     */
    private function entries(array $wanted, Collection $rows): array
    {
        return array_map(function (array $entry) use ($rows): array {
            [$short, $code] = $entry;
            $row = $rows->get($code);

            return ['name' => $row->name ?? $short, 'short' => $short, 'icon' => $row?->iconUrl()];
        }, $wanted);
    }
}
