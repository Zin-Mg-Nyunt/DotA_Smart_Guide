import type { Attribute, HeroRow, ItemRow } from '@/types/catalog';

export type HeroFilters = {
    query: string;
    attribute: Attribute | null;
    /** English role name, as in the data. */
    role: string | null;
    attackType: 'MELEE' | 'RANGED' | null;
    faction: string | null;
};

export type ItemFilters = {
    query: string;
    categories: string[];
    shop: string | null;
    minCost: number | null;
    maxCost: number | null;
};

const normalise = (text: string): string =>
    text.toLowerCase().replace(/[^\p{L}\p{N}]+/gu, '');

/** True when the query is part of the name or of any alias. */
export function matchesName(
    query: string,
    name: string,
    aliases: string[] = [],
): boolean {
    const wanted = normalise(query);

    return (
        wanted === '' ||
        [name, ...aliases].some((entry) => normalise(entry).includes(wanted))
    );
}

export function filterHeroes(
    heroes: HeroRow[],
    filters: HeroFilters,
): HeroRow[] {
    return heroes.filter(
        (hero) =>
            matchesName(filters.query, hero.name, hero.aliases) &&
            (!filters.attribute || hero.attribute === filters.attribute) &&
            (!filters.attackType || hero.attackType === filters.attackType) &&
            (!filters.faction || hero.faction === filters.faction) &&
            (!filters.role ||
                hero.roles.some((role) => role.en === filters.role)),
    );
}

export function filterItems(items: ItemRow[], filters: ItemFilters): ItemRow[] {
    return items.filter(
        (item) =>
            matchesName(filters.query, item.name, item.aliases) &&
            (filters.categories.length === 0 ||
                filters.categories.some((category) =>
                    item.categories.includes(category),
                )) &&
            (!filters.shop || item.shops.includes(filters.shop)) &&
            (filters.minCost === null || (item.cost ?? 0) >= filters.minCost) &&
            (filters.maxCost === null || (item.cost ?? 0) <= filters.maxCost),
    );
}
