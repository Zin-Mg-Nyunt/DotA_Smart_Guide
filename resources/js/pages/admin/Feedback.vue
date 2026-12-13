<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import FeedbackRow from '@/components/admin/FeedbackRow.vue';
import { stats } from '@/routes/admin';
import { index } from '@/routes/admin/feedback';
import type { AdminFeedback, Paginated } from '@/types/admin';

type Filter = 'status' | 'type' | 'target_type' | 'version';

const props = defineProps<{
    feedback: Paginated<AdminFeedback>;
    filters: Partial<Record<Filter, string>>;
    options: Record<Filter, string[]>;
}>();

const { t } = useI18n();

const filterKeys: Filter[] = ['status', 'type', 'target_type', 'version'];

const optionLabel = (filter: Filter, value: string) => {
    switch (filter) {
        case 'status':
            return t(`feedback.status.${value}`);
        case 'type':
            return t(`feedback.type.${value}`);
        case 'target_type':
            return t(`feedback.target.${value}`);
        default:
            return value;
    }
};

const apply = (filter: Filter, value: string) => {
    const query = Object.fromEntries(
        Object.entries({ ...props.filters, [filter]: value }).filter(
            ([, entry]) => entry,
        ),
    );

    router.get(index.url(), query, {
        preserveState: true,
        preserveScroll: true,
    });
};
</script>

<template>
    <div class="space-y-4">
        <Head :title="t('admin.inbox')" />

        <div class="flex flex-wrap items-center justify-between gap-2">
            <h1 class="text-2xl font-bold">{{ t('admin.inbox') }}</h1>
            <Link :href="stats()" class="text-primary underline">
                {{ t('admin.stats') }}
            </Link>
        </div>

        <div class="grid grid-cols-2 gap-2 lg:grid-cols-4">
            <label v-for="filter in filterKeys" :key="filter" class="text-xs">
                {{ t(`admin.filter.${filter}`) }}
                <select
                    :value="filters[filter] ?? ''"
                    class="mt-1 h-10 w-full rounded-md border bg-card px-2 text-sm"
                    @change="
                        apply(
                            filter,
                            ($event.target as HTMLSelectElement).value,
                        )
                    "
                >
                    <option value="">{{ t('admin.filter.all') }}</option>
                    <option
                        v-for="value in options[filter]"
                        :key="value"
                        :value="value"
                    >
                        {{ optionLabel(filter, value) }}
                    </option>
                </select>
            </label>
        </div>

        <p v-if="!feedback.data.length" class="text-muted-foreground">
            {{ t('admin.empty') }}
        </p>

        <ul v-else class="space-y-3">
            <FeedbackRow
                v-for="row in feedback.data"
                :key="row.id"
                :row="row"
                :statuses="options.status"
            />
        </ul>

        <nav
            v-if="feedback.last_page > 1"
            class="flex items-center justify-between text-sm"
        >
            <Link
                v-if="feedback.prev_page_url"
                :href="feedback.prev_page_url"
                class="text-primary"
            >
                {{ t('admin.previous') }}
            </Link>
            <span v-else />
            <span>{{ feedback.current_page }} / {{ feedback.last_page }}</span>
            <Link
                v-if="feedback.next_page_url"
                :href="feedback.next_page_url"
                class="text-primary"
            >
                {{ t('admin.next') }}
            </Link>
            <span v-else />
        </nav>
    </div>
</template>
