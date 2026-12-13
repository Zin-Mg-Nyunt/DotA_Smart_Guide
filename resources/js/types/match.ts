import type { LocalizedText } from '@/lib/localized';
import type { BuildItem, HeroHeader } from '@/types/catalog';

export type Lineup = {
    me: string | null;
    allies: string[];
    enemies: string[];
};

export type Phase = 'START' | 'EARLY' | 'CORE' | 'LATE';

export type ConfidenceLevel = 'HIGH' | 'MEDIUM' | 'LOW';

export type MatchItemData = Omit<BuildItem, 'reason'> & {
    reason: LocalizedText | null;
    changed: boolean;
    confidence: ConfidenceLevel | null;
    threats: string[];
    movedFrom: Phase | null;
    overflow: boolean;
    refilled: boolean;
};

export type ThreatData = {
    threat: string;
    weight: number;
    status: string | null;
    enemies: {
        code: string;
        name: string;
        icon: string | null;
        detail: string;
        matchup: number;
    }[];
};

export type MatchResult = {
    me: { role: 'SUPPORT' | 'CORE' | 'FLEX'; group: string };
    threats: ThreatData[];
    build: Record<Phase, MatchItemData[]>;
    dropped: { from: Phase; replacedBy: string; item: MatchItemData }[];
    teamNotes: LocalizedText[];
};

export type CompareResult = {
    a: HeroHeader;
    b: HeroHeader;
    score: number;
    label: string;
    labelMy: string | null;
    basis: string;
    needsRecheck: boolean;
    reasons: { a: LocalizedText[]; b: LocalizedText[] };
};
