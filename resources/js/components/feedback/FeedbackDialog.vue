<script setup lang="ts">
import { useMediaQuery } from '@vueuse/core';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import FeedbackForm from '@/components/feedback/FeedbackForm.vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetTitle,
} from '@/components/ui/sheet';
import { useFeedback } from '@/composables/useFeedback';

const { t } = useI18n();
const feedback = useFeedback();
const isWide = useMediaQuery('(min-width: 1024px)');

const open = computed({
    get: () => feedback.target.value !== null,
    set: (value: boolean) => {
        if (!value) {
            feedback.close();
        }
    },
});

const target = computed(() => feedback.target.value);
</script>

<template>
    <Dialog v-if="isWide" v-model:open="open">
        <DialogContent class="max-h-[85vh] overflow-y-auto">
            <DialogHeader>
                <DialogTitle>{{ t('feedback.title') }}</DialogTitle>
                <DialogDescription>
                    {{ t('feedback.intro') }}
                </DialogDescription>
            </DialogHeader>
            <FeedbackForm
                v-if="target"
                :target="target"
                @sent="feedback.close()"
            />
        </DialogContent>
    </Dialog>
    <Sheet v-else v-model:open="open">
        <SheetContent
            side="bottom"
            class="max-h-[85dvh] overflow-y-auto rounded-t-xl p-4"
        >
            <SheetTitle>{{ t('feedback.title') }}</SheetTitle>
            <SheetDescription>{{ t('feedback.intro') }}</SheetDescription>
            <FeedbackForm
                v-if="target"
                :target="target"
                @sent="feedback.close()"
            />
        </SheetContent>
    </Sheet>
</template>
