import type { LocalizedText } from '@/lib/localized';

export type Attribute = 'STR' | 'AGI' | 'INT';

export type HeroRow = {
    code: string;
    name: string;
    aliases: string[];
    attribute: Attribute;
    attackType: 'MELEE' | 'RANGED';
    faction: string | null;
    roles: LocalizedText[];
    icon: string | null;
};

export type ItemRow = {
    code: string;
    name: string;
    cost: number | null;
    isUpgrade: boolean;
    categories: string[];
    shops: string[];
    purpose: LocalizedText | null;
    conflicted: boolean;
    icon: string | null;
};

export type ShopRef = { code: string; name: string };

export type ItemRef = {
    code: string;
    name: string;
    cost: number | null;
    kind: 'item' | 'recipe';
    is_purchasable: boolean;
    icon: string | null;
};

export type RecipePart =
    | { type: 'item'; quantity: number; node: RecipeNodeData }
    | { type: 'one_of'; quantity: number; options: RecipeNodeData[] }
    | { type: 'unresolved'; quantity: number; name: string };

export type RecipeView = {
    source: 'MAP' | 'INHERITED';
    status: string;
    status_note: string | null;
    scroll_cost: number | null;
    total_cost: number | null;
    scroll: { item: ItemRef; shops: ShopRef[] } | null;
    shop: ShopRef | null;
    parts: RecipePart[];
};

export type RecipeNodeData = {
    item: ItemRef;
    shops: ShopRef[];
    recipes: RecipeView[];
    repeated: boolean;
};

export type ItemDetail = {
    code: string;
    name: string;
    cost: number | null;
    icon: string | null;
    conflicted: boolean;
    status: string | null;
    summary: LocalizedText | null;
    purposes: LocalizedText[];
    effects: LocalizedText[];
    goodAgainst: LocalizedText[];
    timing: LocalizedText | null;
    tooltip: string | null;
    bonuses: { stat: string; value: number }[];
    actives: {
        name: string | null;
        cooldown: number | null;
        duration: number | null;
    }[];
    rules: string[];
    heroes: {
        code: string;
        name: string;
        attribute: Attribute;
        icon: string | null;
    }[];
    recipeTree: RecipeNodeData;
    buildsInto: ItemRef[];
};

export type Claim = LocalizedText & { status: string | null };

export type HeroHeader = {
    code: string;
    name: string;
    aliases: string[];
    attribute: Attribute;
    attackType: 'MELEE' | 'RANGED';
    faction: string | null;
    icon: string | null;
    roles: (LocalizedText & { status?: string })[];
    quickStats: {
        hp: number | null;
        mana: number | null;
        armor: number | null;
        damageMin: number | null;
        damageMax: number | null;
        range: number | null;
        speed: number | null;
    };
};

export type HeroOverviewData = {
    status: string | null;
    summary: LocalizedText | null;
    strengths: Claim[];
    weaknesses: Claim[];
    playstyle: Claim[];
};

export type HeroLevel = {
    level: number;
    str: number | null;
    agi: number | null;
    int: number | null;
    hp: number;
    mana: number;
    armor: number;
    armorReduction: number | null;
    damageMin: number;
    damageMax: number;
    attacksPerSecond: number;
    hpRegen: number;
    manaRegen: number;
};

export type HeroStatsData = {
    primary: Attribute;
    growth: Record<Attribute, number | null>;
    levels: HeroLevel[];
};

export type Skill = {
    code: string;
    name: string;
    slot: number;
    requiredLevel: number | null;
    maxLevel: number | null;
    hotkey: string | null;
    status: string | null;
    description: string | null;
    values: { label: string; values: (number | string | null)[] }[];
};

export type Matchup = {
    code: string;
    name: string;
    icon: string | null;
    score: number;
    basis: string | null;
    label: string | null;
    reasons: { en: string[]; my: string[] };
};

export type MatchupsData = {
    countered_by: Matchup[];
    good_against: Matchup[];
    /** Burmese label per matchup label code, from the data. */
    labels: Record<string, string>;
};

export type Tip = { text: string; status: string | null };

export type BuildItem = {
    code: string;
    name: string;
    cost: number | null;
    icon: string | null;
    listed: boolean;
    source: string;
    status: string | null;
    reason: string | null;
};

export type Builds = Record<'START' | 'EARLY' | 'CORE' | 'LATE', BuildItem[]>;

export type CommunityLine = Tip & { topic: string };
