<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { Flag } from '@lucide/vue';
import { useI18n } from 'vue-i18n';
import { useFeedback } from '@/composables/useFeedback';
import type { FeedbackTarget } from '@/composables/useFeedback';
import { create } from '@/routes/feedback';

const props = defineProps<FeedbackTarget>();

const page = usePage();
const { t } = useI18n();
const feedback = useFeedback();

const open = () =>
    feedback.open({
        type: props.type,
        code: props.code,
        name: props.name,
        icon: props.icon,
        context: props.context,
    });

const classes =
    'relative inline-flex size-7 shrink-0 items-center justify-center rounded-md text-muted-foreground after:absolute after:-inset-2 hover:bg-secondary hover:text-primary lg:after:inset-0';
</script>

<template>
    <button
        v-if="page.props.auth.can.sendFeedback"
        type="button"
        :class="classes"
        :aria-label="t('feedback.flag', { name })"
        :title="t('feedback.flag', { name })"
        @click="open"
    >
        <Flag class="size-3.5" />
    </button>
    <!-- The server sends guests to log in and then back here. -->
    <Link
        v-else
        :href="create.url({ query: { from: page.url } })"
        :class="classes"
        :aria-label="t('feedback.flag', { name })"
        :title="t('nav.locked')"
    >
        <Flag class="size-3.5" />
    </Link>
</template>
