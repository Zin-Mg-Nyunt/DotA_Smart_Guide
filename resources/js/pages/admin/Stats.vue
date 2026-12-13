<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import { index as feedbackIndex } from '@/routes/admin/feedback';

type Period = { label: string; count: number };

defineProps<{
    users: Record<
        'total' | 'verified' | 'unverified' | 'google' | 'email',
        number
    >;
    newUsers: Record<'day' | 'week' | 'month', Period[]>;
    feedback: Record<string, number>;
}>();

const { t } = useI18n();

const userKeys = [
    'total',
    'verified',
    'unverified',
    'google',
    'email',
] as const;
const periods = ['day', 'week', 'month'] as const;

const width = (row: Period, rows: Period[]) =>
    `${(row.count / Math.max(1, ...rows.map((r) => r.count))) * 100}%`;
</script>

<template>
    <div class="space-y-5">
        <Head :title="t('admin.stats')" />

        <div class="flex flex-wrap items-center justify-between gap-2">
            <h1 class="text-2xl font-bold">{{ t('admin.stats') }}</h1>
            <Link :href="feedbackIndex()" class="text-primary underline">
                {{ t('admin.inbox') }}
            </Link>
        </div>

        <dl class="grid grid-cols-2 gap-3 sm:grid-cols-5">
            <div
                v-for="key in userKeys"
                :key="key"
                class="rounded-lg border bg-card p-4"
            >
                <dt class="text-xs text-muted-foreground">
                    {{ t(`admin.users.${key}`) }}
                </dt>
                <dd class="text-2xl font-bold">{{ users[key] }}</dd>
            </div>
        </dl>

        <section class="rounded-lg border bg-card p-4">
            <h2 class="mb-2 font-bold text-primary">
                {{ t('admin.feedbackByStatus') }}
            </h2>
            <dl class="flex flex-wrap gap-4">
                <div v-for="(count, status) in feedback" :key="status">
                    <dt class="text-xs text-muted-foreground">
                        {{ t(`feedback.status.${status}`) }}
                    </dt>
                    <dd class="text-xl font-bold">
                        <Link
                            :href="feedbackIndex({ query: { status } })"
                            class="hover:text-primary"
                        >
                            {{ count }}
                        </Link>
                    </dd>
                </div>
            </dl>
        </section>

        <div class="grid gap-4 lg:grid-cols-3">
            <section
                v-for="period in periods"
                :key="period"
                class="rounded-lg border bg-card p-4"
            >
                <h2 class="mb-2 font-bold text-primary">
                    {{ t(`admin.newUsers.${period}`) }}
                </h2>
                <table class="w-full text-xs">
                    <tbody>
                        <tr v-for="row in newUsers[period]" :key="row.label">
                            <th
                                class="py-0.5 pr-2 text-left font-normal whitespace-nowrap"
                            >
                                {{ row.label }}
                            </th>
                            <td class="w-full">
                                <div
                                    class="h-2 rounded bg-primary"
                                    :style="{
                                        width: width(row, newUsers[period]),
                                    }"
                                />
                            </td>
                            <td class="pl-2 text-right font-bold">
                                {{ row.count }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </section>
        </div>
    </div>
</template>
