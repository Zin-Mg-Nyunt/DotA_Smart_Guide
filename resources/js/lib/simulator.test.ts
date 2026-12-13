import { describe, expect, it } from 'vite-plus/test';
import { nextTick } from 'vue';
import derived from '../../../database/sample-data/01-GAME-MECHANICS/6.83se/hero-derived-stats.json';
import resolved from '../../../database/sample-data/01-GAME-MECHANICS/6.83se/gameplay-constants-resolved.json';
import { useSimulator } from '@/composables/useSimulator';
import { armorReduction, heroStats, simulate } from '@/lib/simulator';
import type {
    Attribute,
    SimConstants,
    SimHero,
    SimItem,
} from '@/lib/simulator';

type DerivedHero = (typeof derived.heroes)[number];

const table = new Map(
    Object.entries(resolved.constants).map(([key, entry]) => [
        key,
        Number(entry.value),
    ]),
);
const value = (key: string) => table.get(key) ?? NaN;

/** Same mapping as App\Domain\Catalog\SimulatorData::constants(). */
const constants: SimConstants = {
    strHitPoints: value('StrHitPointBonus'),
    intMana: value('IntManaBonus'),
    strRegen: value('StrRegenBonus'),
    intRegen: value('IntRegenBonus'),
    agiArmorBase: value('AgiDefenseBase'),
    agiArmor: value('AgiDefenseBonus'),
    agiAttackSpeed: value('AgiAttackSpeedBonus'),
    primaryDamage: value('StrAttackBonus'),
    armorFactor: value('DefenseArmor'),
    agiMoveSpeed: value('AgiMoveBonus'),
    minMoveSpeed: value('MinUnitSpeed'),
    maxMoveSpeed: value('MaxUnitSpeed'),
    minAttackSpeed: -0.8,
    maxAttackSpeed: 4,
    maxLevel: value('MaxHeroLevel'),
};

/** Same mapping as App\Domain\Catalog\SimulatorData::hero(). */
function simHero(record: DerivedHero, moveSpeed: number | null = 300): SimHero {
    const stats = record.inputs.stats as Record<string, number | null>;
    const attack = record.inputs.attack;

    return {
        primary: record.primary as Attribute,
        attributes: {
            STR: { base: stats.STR ?? 0, gain: stats.STRplus ?? 0 },
            AGI: { base: stats.AGI ?? 0, gain: stats.AGIplus ?? 0 },
            INT: { base: stats.INT ?? 0, gain: stats.INTplus ?? 0 },
        },
        hp: stats.HP ?? 0,
        mana: (record.inputs.manaN as number | null) ?? null,
        hpRegen: stats.regenHP ?? 0,
        manaRegen: stats.regenMana ?? 0,
        armor: stats.def ?? null,
        damageBase: attack.dmgplus1,
        dice: attack.dice1,
        sides: attack.sides1,
        attackCooldown: attack.cool1,
        moveSpeed,
    };
}

const heroById = (id: string) => {
    const record = derived.heroes.find((hero) => hero.hero_id === id);

    if (!record) {
        throw new Error(`sample hero ${id} missing`);
    }

    return simHero(record);
};

const item = (name: string, over: Partial<SimItem> = {}): SimItem => ({
    code: name,
    name,
    cost: 100,
    icon: null,
    status: null,
    bonuses: {},
    abilities: [],
    rules: [],
    unique: [],
    scriptHandled: false,
    tooltip: null,
    ...over,
});

/** The package rounds to 2-3 decimals. */
const near = (got: number, want: number) =>
    expect(Math.abs(got - want)).toBeLessThanOrEqual(0.0051);

describe('heroStats without items', () => {
    const cases = derived.heroes.flatMap((record) =>
        record.levels.map(
            (level) => [record.hero_id, level.level, record, level] as const,
        ),
    );

    it.each(cases)(
        '%s at level %i matches hero-derived-stats.json',
        (_, __, record, level) => {
            const stats = heroStats(simHero(record), constants, level.level);

            expect([stats.str, stats.agi, stats.int]).toEqual([
                level.attributes_used.STR,
                level.attributes_used.AGI,
                level.attributes_used.INT,
            ]);
            near(stats.hp, level.max_hp);
            near(stats.mana, level.max_mana);
            near(stats.hpRegen, level.hp_regen);
            near(stats.manaRegen, level.mana_regen);
            near(stats.armor, (level.armor ?? level.armor_if_blank_def_is_0)!);
            near(stats.damageMin, level.damage_min);
            near(stats.damageMax, level.damage_max);
            near(stats.attackSpeed, level.ias_from_agility);
            near(stats.attackCooldown, level.attack_cooldown_s);
            near(stats.attacksPerSecond, level.attacks_per_second);
        },
    );
});

describe('armorReduction (F-09)', () => {
    it('uses a*k / (1 + a*k) for positive armor', () => {
        near(armorReduction(10, constants), 0.375);
    });

    it('is negative for negative armor: 1 - (2 - 0.94^-a)', () => {
        near(armorReduction(-5, constants), Math.pow(0.94, 5) - 1);
    });
});

describe('simulate', () => {
    const centaur = heroById('H000');

    it('adds attribute bonuses through the version constants', () => {
        const treads = item('Power Treads', {
            bonuses: { AGI: 8, MOVE_SPEED: 50, ATTACK_SPEED: 0.3 },
        });
        const heart = item('Heart', { bonuses: { STR: 40, HP: 300 } });

        const { base, total } = simulate(centaur, constants, 1, [
            treads,
            heart,
        ]);

        expect(total.agi).toBe(base.agi + 8);
        expect(total.str).toBe(base.str + 40);
        near(total.hp, base.hp + 40 * constants.strHitPoints + 300);
        near(total.hpRegen, base.hpRegen + 40 * constants.strRegen);
        near(total.armor, base.armor + 8 * constants.agiArmor);
        near(
            total.attackSpeed,
            base.attackSpeed + 8 * constants.agiAttackSpeed + 0.3,
        );
        // Centaur is a Strength hero: Strength adds to base damage.
        expect(total.damageMin).toBe(
            base.damageMin + 40 * constants.primaryDamage,
        );
        expect(total.moveSpeed).toBe(base.moveSpeed! + 50);
    });

    it('keeps item damage apart from base damage', () => {
        const { base, total } = simulate(centaur, constants, 1, [
            item('Claws', { bonuses: { DAMAGE: 9 } }),
            item('Claws 2', { bonuses: { DAMAGE: 9 } }),
        ]);

        expect(total.damageMin).toBe(base.damageMin);
        expect(total.bonusDamage).toBe(18);
    });

    it('counts only the fastest boots and warns (D1)', () => {
        const result = simulate(centaur, constants, 1, [
            item('Boots of Speed', { bonuses: { MOVE_SPEED: 50 } }),
            item('Boots of Travel', { bonuses: { MOVE_SPEED: 100 } }),
        ]);

        expect(result.total.moveSpeed).toBe(result.base.moveSpeed! + 100);
        expect(result.warnings).toContainEqual({
            code: 'boots',
            items: ['Boots of Speed', 'Boots of Travel'],
        });
    });

    it('caps move speed at the version maximum', () => {
        const fast = { ...centaur, moveSpeed: 500 };

        expect(
            simulate(fast, constants, 1, [
                item('Boots', { bonuses: { MOVE_SPEED: 100 } }),
            ]).total.moveSpeed,
        ).toBe(constants.maxMoveSpeed);
    });

    it('lists evasion, lifesteal and mana regen % without adding them (D2)', () => {
        const result = simulate(centaur, constants, 1, [
            item('Butterfly', { bonuses: { EVASION_CHANCE: 0.35 } }),
            item('Sobi Mask', { bonuses: { MANA_REGEN_FRACTION: 0.5 } }),
        ]);

        expect(result.listed).toEqual([
            { item: 'Butterfly', stat: 'EVASION_CHANCE', value: 0.35 },
            { item: 'Sobi Mask', stat: 'MANA_REGEN_FRACTION', value: 0.5 },
        ]);
        expect(result.total.manaRegen).toBe(result.base.manaRegen);
    });

    it('warns when two items share a unique effect', () => {
        const result = simulate(centaur, constants, 1, [
            item('Maelstrom', { unique: ['orb'] }),
            item('Satanic', { unique: ['orb'] }),
            item('Basher', { unique: ['bash'] }),
        ]);

        expect(result.warnings).toEqual([
            { code: 'unique', group: 'orb', items: ['Maelstrom', 'Satanic'] },
        ]);
    });

    it('applies the attack speed limit of F-08 and says so', () => {
        const result = simulate(centaur, constants, 25, [
            item('Fast', { bonuses: { ATTACK_SPEED: 5 } }),
        ]);

        expect(result.total.attackSpeed).toBe(constants.maxAttackSpeed);
        expect(result.warnings).toContainEqual({ code: 'attackSpeedCap' });
    });

    it('marks blank stored values that were read as 0', () => {
        const result = simulate(centaur, constants, 1, []);

        expect(result.assumed.mana).toBe(centaur.mana === null);
        expect(result.assumed.armor).toBe(centaur.armor === null);
    });

    it('collects abilities, rules, script-only items and cost', () => {
        const midas = item('Hand of Midas', {
            cost: 1900,
            scriptHandled: true,
            abilities: [{ name: 'Transmute', cooldown: 100, duration: null }],
            rules: ['Can be disassembled'],
        });

        const result = simulate(centaur, constants, 1, [
            midas,
            item('Branch', { cost: 50 }),
        ]);

        expect(result.abilities).toEqual([
            {
                name: 'Transmute',
                cooldown: 100,
                duration: null,
                item: 'Hand of Midas',
            },
        ]);
        expect(result.rules).toEqual([
            { item: 'Hand of Midas', text: 'Can be disassembled' },
        ]);
        expect(result.notSimulated).toEqual([midas]);
        expect(result.cost).toBe(1950);
    });
});

describe('useSimulator', () => {
    const centaur = heroById('H000');

    it('fills six slots at most and frees a slot on remove', async () => {
        const sim = useSimulator(centaur, constants);

        for (let i = 0; i < 6; i++) {
            expect(sim.add(item(`Item ${i}`, { bonuses: { HP: 10 } }))).toBe(
                true,
            );
        }

        expect(sim.add(item('Seventh'))).toBe(false);
        expect(sim.isFull.value).toBe(true);
        near(sim.result.value.total.hp, sim.result.value.base.hp + 60);

        sim.remove(2);
        await nextTick();

        expect(sim.slots.value[2]).toBeNull();
        expect(sim.add(item('Again'))).toBe(true);
        expect(sim.slots.value[2]?.name).toBe('Again');
    });

    it('keeps the level inside 1..max level', () => {
        const sim = useSimulator(centaur, constants);

        sim.level.value = 40;
        expect(sim.level.value).toBe(constants.maxLevel);

        sim.level.value = 0;
        expect(sim.level.value).toBe(1);
        expect(sim.result.value.total.level).toBe(1);
    });
});
