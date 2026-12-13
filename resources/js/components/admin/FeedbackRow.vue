<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { update } from '@/routes/admin/feedback';
import type { AdminFeedback } from '@/types/admin';

const props = defineProps<{ row: AdminFeedback; statuses: string[] }>();

const { t } = useI18n();

const form = useForm({
    status: props.row.status,
    admin_note: props.row.adminNote ?? '',
});

const save = () =>
    form.patch(update.url(props.row.id), { preserveScroll: true });
</script>

<template>
    <li class="space-y-2 rounded-lg border bg-card p-4">
        <p class="flex flex-wrap items-center gap-2 text-xs">
            <span class="rounded-full border px-2 font-bold">
                {{ t(`feedback.status.${row.status}`) }}
            </span>
            <span class="rounded-full border px-2">
                {{ t(`feedback.type.${row.type}`) }}
            </span>
            <span class="text-muted-foreground">
                {{ row.version }} ·
                {{ row.createdAt && new Date(row.createdAt).toLocaleString() }}
            </span>
        </p>

        <p class="text-sm">
            <span class="text-muted-foreground">
                {{ t(`feedback.target.${row.targetType}`) }}:
            </span>
            <b>{{ row.targetName ?? row.targetCode }}</b>
            <span class="ml-1 text-xs text-muted-foreground">
                {{ row.targetCode }}
            </span>
        </p>

        <p class="text-sm whitespace-pre-line">{{ row.comment }}</p>

        <p class="text-xs text-muted-foreground">
            {{
                row.user
                    ? `${row.user.name} · ${row.user.email}`
                    : t('admin.deletedUser')
            }}
        </p>

        <details class="text-xs">
            <summary class="cursor-pointer">{{ t('admin.context') }}</summary>
            <pre class="mt-1 overflow-x-auto rounded-md border p-2">{{
                JSON.stringify(row.context, null, 2)
            }}</pre>
        </details>

        <form class="flex flex-wrap items-start gap-2" @submit.prevent="save">
            <select
                v-model="form.status"
                :aria-label="t('admin.filter.status')"
                class="h-10 rounded-md border bg-card px-2 text-sm"
            >
                <option
                    v-for="status in statuses"
                    :key="status"
                    :value="status"
                >
                    {{ t(`feedback.status.${status}`) }}
                </option>
            </select>
            <textarea
                v-model="form.admin_note"
                rows="1"
                maxlength="2000"
                :aria-label="t('admin.note')"
                :placeholder="t('admin.note')"
                class="min-h-10 min-w-48 flex-1 rounded-md border bg-background p-2 text-sm"
            />
            <Button type="submit" :disabled="form.processing">
                {{ t('common.save') }}
            </Button>
            <InputError :message="form.errors.status" />
            <InputError :message="form.errors.admin_note" />
        </form>
    </li>
</template>
