import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { show as compare } from '@/routes/compare';
import { index as heroes } from '@/routes/heroes';
import { index as items } from '@/routes/items';
import { show as match } from '@/routes/match';

/**
 * Main menu entries. Locked entries stay visible and clickable: the server
 * redirects to login or email verification (HLD 10.5).
 */
export function useNavigation() {
    const page = usePage();

    const entries = computed(() => [
        { key: 'heroes', href: heroes.url(), locked: false },
        { key: 'items', href: items.url(), locked: false },
        {
            key: 'match',
            href: match.url(),
            locked: !page.props.auth.can.useMatchMode,
        },
        {
            key: 'compare',
            href: compare.url(),
            locked: !page.props.auth.can.compareHeroes,
        },
    ]);

    const isActive = (href: string): boolean =>
        page.url.split('?')[0].startsWith(href);

    return { entries, isActive };
}
