import type { HeroStats } from '@/lib/simulator';

export type StatKey =
    | 'hp'
    | 'mana'
    | 'armor'
    | 'damage'
    | 'attacksPerSecond'
    | 'moveSpeed'
    | 'hpRegen'
    | 'manaRegen';

export type StatRow = { key: StatKey; value: string; raw: number };

const percent = (value: number) => Math.round(value * 100);

/** Display values of a set of hero stats, shared by the tab and the simulator. */
export function statRows(stats: HeroStats): StatRow[] {
    const bonus = stats.bonusDamage;
    const min = Math.round(stats.damageMin + bonus);
    const max = Math.round(stats.damageMax + bonus);

    const rows: StatRow[] = [
        { key: 'hp', value: `${Math.round(stats.hp)}`, raw: stats.hp },
        { key: 'mana', value: `${Math.round(stats.mana)}`, raw: stats.mana },
        {
            key: 'armor',
            value: `${stats.armor.toFixed(1)} (${percent(stats.armorReduction)}%)`,
            raw: stats.armor,
        },
        { key: 'damage', value: `${min}–${max}`, raw: max },
        {
            key: 'attacksPerSecond',
            value: stats.attacksPerSecond.toFixed(2),
            raw: stats.attacksPerSecond,
        },
    ];

    if (stats.moveSpeed !== null) {
        rows.push({
            key: 'moveSpeed',
            value: `${Math.round(stats.moveSpeed)}`,
            raw: stats.moveSpeed,
        });
    }

    rows.push(
        { key: 'hpRegen', value: stats.hpRegen.toFixed(2), raw: stats.hpRegen },
        {
            key: 'manaRegen',
            value: stats.manaRegen.toFixed(2),
            raw: stats.manaRegen,
        },
    );

    return rows;
}
