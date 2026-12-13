import { ref } from 'vue';

export type FeedbackTargetType =
    | 'hero'
    | 'hero_stats'
    | 'ability'
    | 'build_item'
    | 'matchup'
    | 'item'
    | 'recipe'
    | 'simulator'
    | 'match_item'
    | 'match_threat';

export type FeedbackContext = {
    lineup?: { me: string; allies: string[]; enemies: string[] };
    simulator?: { level: number; items: string[] };
};

export type FeedbackTarget = {
    type: FeedbackTargetType;
    code: string;
    /** Shown in the form so the user sees what they are reporting. */
    name: string;
    icon?: string | null;
    context?: FeedbackContext;
};

// One form for the whole app; it lives in the layout.
const target = ref<FeedbackTarget | null>(null);

export function useFeedback() {
    return {
        target,
        open: (value: FeedbackTarget) => (target.value = value),
        close: () => (target.value = null),
    };
}
