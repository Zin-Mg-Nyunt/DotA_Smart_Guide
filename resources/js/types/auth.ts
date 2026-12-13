export type User = {
    id: number;
    name: string;
    email: string;
    avatar_url?: string | null;
    email_verified_at: string | null;
    created_at: string;
    updated_at: string;
    [key: string]: unknown;
};

export type Abilities = {
    viewBuildRecommendations: boolean;
    useMatchMode: boolean;
    compareHeroes: boolean;
    accessAdmin: boolean;
    sendFeedback: boolean;
};

export type Auth = {
    /** Null for guests. */
    user: User | null;
    can: Abilities;
};

export type GameVersion = {
    code: string;
    label: string;
};
