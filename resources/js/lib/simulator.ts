/**
 * Six-slot simulator maths (HLD 8.2). Pure functions: every number comes
 * from the data package (hero inputs, gameplay constants, item bonuses) and
 * the formula shapes F-01..F-09 and F-13 of formulas.json.
 */

export type Attribute = 'STR' | 'AGI' | 'INT';

/** Keys of `simulator_effects.value.stat_bonuses`. */
export type BonusKey =
    | 'STR'
    | 'AGI'
    | 'INT'
    | 'HP'
    | 'MANA'
    | 'ARMOR'
    | 'DAMAGE'
    | 'ATTACK_SPEED'
    | 'MOVE_SPEED'
    | 'HP_REGEN'
    | 'MANA_REGEN_FRACTION'
    | 'EVASION_CHANCE'
    | 'LIFESTEAL';

/** Bonuses that are listed per item and never combined into totals (D2). */
export const LISTED_ONLY = [
    'EVASION_CHANCE',
    'LIFESTEAL',
    'MANA_REGEN_FRACTION',
] as const satisfies readonly BonusKey[];

const isListedOnly = (key: BonusKey): boolean =>
    (LISTED_ONLY as readonly BonusKey[]).includes(key);

/** Gameplay constants of one map version. */
export type SimConstants = {
    strHitPoints: number;
    intMana: number;
    strRegen: number;
    intRegen: number;
    agiArmorBase: number;
    agiArmor: number;
    agiAttackSpeed: number;
    primaryDamage: number;
    armorFactor: number;
    agiMoveSpeed: number;
    minMoveSpeed: number;
    maxMoveSpeed: number;
    /** F-08 limits of the attack speed increase, as fractions (-0.8, 4). */
    minAttackSpeed: number;
    maxAttackSpeed: number;
    maxLevel: number;
};

/** Stored base values of one hero (hero-derived-stats.json inputs). */
export type SimHero = {
    primary: Attribute;
    attributes: Record<Attribute, { base: number; gain: number }>;
    hp: number;
    /** Blank in the map data: read as 0 (assumption A-2). */
    mana: number | null;
    hpRegen: number;
    manaRegen: number;
    /** Blank for some heroes: read as 0 (assumption A-2). */
    armor: number | null;
    damageBase: number;
    dice: number;
    sides: number;
    attackCooldown: number;
    moveSpeed: number | null;
};

export type SimItem = {
    code: string;
    name: string;
    cost: number | null;
    icon: string | null;
    status: string | null;
    bonuses: Partial<Record<BonusKey, number>>;
    abilities: {
        name: string | null;
        cooldown: number | null;
        duration: number | null;
    }[];
    rules: string[];
    /** Unique-effect groups that do not stack, such as "orb" or "bash". */
    unique: string[];
    /** True when the effect is done by map script and is not modelled. */
    scriptHandled: boolean;
    tooltip: string | null;
};

export type HeroStats = {
    level: number;
    str: number;
    agi: number;
    int: number;
    hp: number;
    mana: number;
    hpRegen: number;
    manaRegen: number;
    armor: number;
    /** Share of physical damage blocked; negative when armor is negative. */
    armorReduction: number;
    damageMin: number;
    damageMax: number;
    /** Item damage on top of the base damage ("green" damage). */
    bonusDamage: number;
    /** Increased attack speed, as a fraction, after the F-08 limits. */
    attackSpeed: number;
    attackCooldown: number;
    attacksPerSecond: number;
    moveSpeed: number | null;
};

/** Totals of the bonuses that are added to the hero. */
export type Bonuses = Partial<
    Record<Exclude<BonusKey, (typeof LISTED_ONLY)[number]>, number>
>;

export type Warning =
    | { code: 'boots'; items: string[] }
    | { code: 'unique'; group: string; items: string[] }
    | { code: 'attackSpeedCap' };

export type Simulation = {
    base: HeroStats;
    total: HeroStats;
    /** Bonuses shown per item, not combined (evasion, lifesteal, mana regen %). */
    listed: { item: string; stat: BonusKey; value: number }[];
    abilities: (SimItem['abilities'][number] & { item: string })[];
    rules: { item: string; text: string }[];
    notSimulated: SimItem[];
    warnings: Warning[];
    /** Stored values that were blank and read as 0 (assumption A-2). */
    assumed: { mana: boolean; armor: boolean };
    cost: number;
};

export const SLOTS = 6;

const ATTRIBUTES: Attribute[] = ['STR', 'AGI', 'INT'];

/** Guards floor() against float noise such as 18.999999999999996. */
const EPSILON = 1e-9;

export function clampLevel(level: number, constants: SimConstants): number {
    return Math.min(Math.max(Math.round(level) || 1, 1), constants.maxLevel);
}

/**
 * F-13 with assumption A-1: growth accumulates, bonuses use the whole part.
 */
export function attributesAt(
    hero: SimHero,
    level: number,
): Record<Attribute, number> {
    const result = {} as Record<Attribute, number>;

    for (const name of ATTRIBUTES) {
        const { base, gain } = hero.attributes[name];
        result[name] = Math.floor(base + gain * (level - 1) + EPSILON);
    }

    return result;
}

/**
 * F-09 as a reduction: a*k / (1 + a*k) for positive armor; for negative
 * armor the multiplier is 2 - (1-k)^(-a), so the "reduction" is negative.
 */
export function armorReduction(armor: number, constants: SimConstants): number {
    const k = constants.armorFactor;

    if (armor >= 0) {
        return (armor * k) / (1 + armor * k);
    }

    return 1 - (2 - Math.pow(1 - k, -armor));
}

function clamp(value: number, min: number, max: number): number {
    return Math.min(Math.max(value, min), max);
}

/** Hero values at a level with the given bonuses (F-01..F-07). */
export function heroStats(
    hero: SimHero,
    constants: SimConstants,
    level: number,
    bonuses: Bonuses = {},
): HeroStats {
    const c = constants;
    const at = clampLevel(level, c);
    const grown = attributesAt(hero, at);
    const str = grown.STR + (bonuses.STR ?? 0);
    const agi = grown.AGI + (bonuses.AGI ?? 0);
    const int = grown.INT + (bonuses.INT ?? 0);
    const primary = { STR: str, AGI: agi, INT: int }[hero.primary];

    const armor =
        (hero.armor ?? 0) +
        c.agiArmorBase +
        agi * c.agiArmor +
        (bonuses.ARMOR ?? 0);
    const attackSpeed = clamp(
        agi * c.agiAttackSpeed + (bonuses.ATTACK_SPEED ?? 0),
        c.minAttackSpeed,
        c.maxAttackSpeed,
    );
    const attackCooldown = hero.attackCooldown / (1 + attackSpeed);
    const baseDamage = hero.damageBase + primary * c.primaryDamage;

    return {
        level: at,
        str,
        agi,
        int,
        hp: hero.hp + str * c.strHitPoints + (bonuses.HP ?? 0),
        mana: (hero.mana ?? 0) + int * c.intMana + (bonuses.MANA ?? 0),
        hpRegen: hero.hpRegen + str * c.strRegen + (bonuses.HP_REGEN ?? 0),
        manaRegen: hero.manaRegen + int * c.intRegen,
        armor,
        armorReduction: armorReduction(armor, c),
        damageMin: baseDamage + hero.dice,
        damageMax: baseDamage + hero.dice * hero.sides,
        bonusDamage: bonuses.DAMAGE ?? 0,
        attackSpeed,
        attackCooldown,
        attacksPerSecond: 1 / attackCooldown,
        moveSpeed:
            hero.moveSpeed === null
                ? null
                : clamp(
                      hero.moveSpeed +
                          agi * c.agiMoveSpeed +
                          (bonuses.MOVE_SPEED ?? 0),
                      c.minMoveSpeed,
                      c.maxMoveSpeed,
                  ),
    };
}

/** Groups of item names that share a non-stacking effect. */
function sharedGroups(
    items: SimItem[],
    groupsOf: (item: SimItem) => string[],
): Map<string, string[]> {
    const groups = new Map<string, string[]>();

    for (const item of items) {
        for (const group of new Set(groupsOf(item))) {
            groups.set(group, [...(groups.get(group) ?? []), item.name]);
        }
    }

    return new Map([...groups].filter(([, names]) => names.length > 1));
}

/** Base and total values of a hero at a level with up to six items. */
export function simulate(
    hero: SimHero,
    constants: SimConstants,
    level: number,
    items: SimItem[],
): Simulation {
    const carried = items.slice(0, SLOTS);
    const bonuses: Bonuses = {};
    const listed: Simulation['listed'] = [];
    let bootsSpeed = 0;

    for (const item of carried) {
        for (const [key, value] of Object.entries(item.bonuses) as [
            BonusKey,
            number,
        ][]) {
            if (isListedOnly(key)) {
                listed.push({ item: item.name, stat: key, value });
            } else if (key === 'MOVE_SPEED') {
                // D1: move speed from boots does not stack; the best one counts.
                bootsSpeed = Math.max(bootsSpeed, value);
            } else {
                const k = key as keyof Bonuses;
                bonuses[k] = (bonuses[k] ?? 0) + value;
            }
        }
    }

    if (bootsSpeed > 0) {
        bonuses.MOVE_SPEED = bootsSpeed;
    }

    const base = heroStats(hero, constants, level);
    const total = heroStats(hero, constants, level, bonuses);
    const warnings: Warning[] = [];

    const boots = carried.filter((item) => item.bonuses.MOVE_SPEED);
    if (boots.length > 1) {
        warnings.push({ code: 'boots', items: boots.map((i) => i.name) });
    }

    for (const [group, names] of sharedGroups(carried, (i) => i.unique)) {
        warnings.push({ code: 'unique', group, items: names });
    }

    const wanted =
        total.agi * constants.agiAttackSpeed + (bonuses.ATTACK_SPEED ?? 0);
    if (wanted !== total.attackSpeed) {
        warnings.push({ code: 'attackSpeedCap' });
    }

    return {
        base,
        total,
        listed,
        abilities: carried.flatMap((item) =>
            item.abilities.map((ability) => ({ ...ability, item: item.name })),
        ),
        rules: carried.flatMap((item) =>
            item.rules.map((text) => ({ item: item.name, text })),
        ),
        notSimulated: carried.filter((item) => item.scriptHandled),
        warnings,
        assumed: { mana: hero.mana === null, armor: hero.armor === null },
        cost: carried.reduce((sum, item) => sum + (item.cost ?? 0), 0),
    };
}
