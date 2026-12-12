<script setup lang="ts">
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { useTr } from '@/composables/useTr';
import type { LocalizedText } from '@/lib/localized';

const props = defineProps<{ field: LocalizedText | null | undefined }>();

const { t } = useI18n();
const { tr } = useTr();

const picked = computed(() => tr(props.field));
</script>

<template>
    <span>
        {{ picked.text }}
        <span
            v-if="picked.untranslated"
            class="rounded-sm border px-1 text-[0.6rem] text-muted-foreground"
            :title="t('catalog.untranslated')"
        >
            EN
        </span>
    </span>
</template>
