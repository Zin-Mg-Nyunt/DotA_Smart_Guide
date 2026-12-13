<script setup lang="ts">
import { useForm, usePage } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import type { FeedbackTarget } from '@/composables/useFeedback';
import { store } from '@/routes/feedback';

const props = defineProps<{ target: FeedbackTarget }>();
const emit = defineEmits<{ sent: [] }>();

const page = usePage();
const { t } = useI18n();

const types = ['wrong_data', 'translation', 'bad_advice', 'other'] as const;
const MAX_COMMENT = 1000;

const form = useForm<{ type: (typeof types)[number]; comment: string }>({
    type: 'wrong_data',
    comment: '',
});

const submit = () =>
    form
        .transform((data) => ({
            ...data,
            game_version: page.props.gameVersion,
            target_type: props.target.type,
            target_code: props.target.code,
            context: { ...props.target.context, page_url: page.url },
        }))
        .post(store.url(), {
            preserveScroll: true,
            preserveState: true,
            onSuccess: () => emit('sent'),
        });

/** Errors of fields the user cannot edit. */
const targetError = () =>
    Object.entries(form.errors).find(
        ([field]) => field !== 'type' && field !== 'comment',
    )?.[1];
</script>

<template>
    <form class="space-y-4" @submit.prevent="submit">
        <p class="flex items-center gap-2 rounded-md border p-2 text-sm">
            <img
                v-if="target.icon"
                :src="target.icon"
                alt=""
                class="size-8 rounded"
            />
            <span class="min-w-0">
                <span class="block text-xs text-muted-foreground">
                    {{ t(`feedback.target.${target.type}`) }}
                </span>
                <b class="block truncate">{{ target.name }}</b>
            </span>
        </p>

        <fieldset class="space-y-1">
            <legend class="mb-1 text-sm font-medium">
                {{ t('feedback.typeLabel') }}
            </legend>
            <label
                v-for="type in types"
                :key="type"
                class="flex items-center gap-2 text-sm"
            >
                <input
                    v-model="form.type"
                    type="radio"
                    name="type"
                    :value="type"
                    class="accent-primary"
                />
                {{ t(`feedback.type.${type}`) }}
            </label>
            <InputError :message="form.errors.type" />
        </fieldset>

        <div class="grid gap-2">
            <Label for="feedback-comment">{{ t('feedback.comment') }}</Label>
            <textarea
                id="feedback-comment"
                v-model="form.comment"
                required
                rows="4"
                :maxlength="MAX_COMMENT"
                class="w-full rounded-md border bg-background p-2 text-sm"
            />
            <p class="text-right text-xs text-muted-foreground">
                {{ form.comment.length }} / {{ MAX_COMMENT }}
            </p>
            <InputError :message="form.errors.comment" />
            <InputError :message="targetError()" />
        </div>

        <Button
            type="submit"
            class="w-full font-bold"
            :disabled="form.processing || !form.comment.trim()"
        >
            <Spinner v-if="form.processing" />
            {{ t('feedback.submit') }}
        </Button>
    </form>
</template>
