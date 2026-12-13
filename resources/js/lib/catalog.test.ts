import { describe, expect, it } from 'vite-plus/test';
import { filterHeroes, filterItems, matchesName } from '@/lib/catalog';
import type { HeroRow, ItemRow } from '@/types/catalog';

const hero = (over: Partial<HeroRow>): HeroRow => ({
    code: 'H',
    name: 'Drow Ranger',
    aliases: [],
    attribute: 'AGI',
    attackType: 'RANGED',
    faction: null,
    roles: [{ en: 'Carry' }],
    icon: null,
    ...over,
});

const item = (over: Partial<ItemRow>): ItemRow => ({
    code: 'I',
    name: 'Black King Bar',
    aliases: [],
    cost: 3975,
    isUpgrade: true,
    categories: ['defense'],
    shops: ['S1'],
    purpose: null,
    conflicted: false,
    icon: null,
    ...over,
});

const noHeroFilters = {
    query: '',
    attribute: null,
    role: null,
    attackType: null,
    faction: null,
};

const noItemFilters = {
    query: '',
    categories: [],
    shop: null,
    minCost: null,
    maxCost: null,
};

describe('matchesName', () => {
    it('ignores case, spaces and punctuation', () => {
        expect(matchesName('kingbar', 'Black King Bar')).toBe(true);
        expect(matchesName('linkens', "Linken's Sphere")).toBe(true);
    });

    it('also searches the aliases', () => {
        expect(matchesName('traxex', 'Drow Ranger', ['Traxex'])).toBe(true);
        expect(matchesName('zeus', 'Drow Ranger', ['Traxex'])).toBe(false);
    });
});

describe('filterHeroes', () => {
    it('combines every filter', () => {
        const heroes = [
            hero({ code: 'A' }),
            hero({ code: 'B', attribute: 'STR', attackType: 'MELEE' }),
            hero({ code: 'C', roles: [{ en: 'Support' }] }),
        ];

        const result = filterHeroes(heroes, {
            ...noHeroFilters,
            attribute: 'AGI',
            role: 'Carry',
            attackType: 'RANGED',
        });

        expect(result.map((row) => row.code)).toEqual(['A']);
    });
});

describe('filterItems', () => {
    it('keeps items in any of the chosen categories and inside the price range', () => {
        const items = [
            item({ code: 'A' }),
            item({ code: 'B', categories: ['attack'], cost: 1000 }),
            item({ code: 'C', categories: ['support'] }),
        ];

        const result = filterItems(items, {
            ...noItemFilters,
            categories: ['attack', 'defense'],
            maxCost: 2000,
        });

        expect(result.map((row) => row.code)).toEqual(['B']);
    });

    it('filters by shop', () => {
        const items = [item({ code: 'A' }), item({ code: 'B', shops: ['S2'] })];

        expect(
            filterItems(items, { ...noItemFilters, shop: 'S2' }),
        ).toHaveLength(1);
    });
});

describe('search and side filters', () => {
    it('finds an item by its recipe scroll name', () => {
        const items = [
            item({
                aliases: ['Black King Bar Recipe', 'Recipe: Black King Bar'],
            }),
        ];

        expect(
            filterItems(items, {
                ...noItemFilters,
                query: 'recipe: black king bar',
            }),
        ).toHaveLength(1);
    });

    it('keeps one side of the heroes', () => {
        const heroes = [
            hero({ code: 'A', faction: 'Sentinel' }),
            hero({ code: 'B', faction: 'Scourge' }),
        ];

        expect(
            filterHeroes(heroes, { ...noHeroFilters, faction: 'Scourge' }).map(
                (row) => row.code,
            ),
        ).toEqual(['B']);
    });
});
