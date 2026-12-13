<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { useI18n } from 'vue-i18n';
import ItemSlot from '@/components/game/ItemSlot.vue';
import StatusBadge from '@/components/game/StatusBadge.vue';
import { show } from '@/routes/items';
import type { RecipeNodeData } from '@/types/catalog';

defineProps<{
    node: RecipeNodeData;
    quantity?: number;
    /** The root node is the page's own item, so it is not a link. */
    root?: boolean;
}>();

const { t } = useI18n();
</script>

<template>
    <div class="space-y-2">
        <div class="flex items-center gap-2">
            <ItemSlot
                :name="node.item.name"
                :icon="node.item.icon"
                class="size-9"
            />
            <div class="min-w-0 text-sm">
                <p class="font-bold">
                    <Link
                        v-if="
                            !root &&
                            node.item.is_purchasable &&
                            node.item.kind === 'item'
                        "
                        :href="show.url(node.item.code)"
                        class="hover:text-primary hover:underline"
                    >
                        {{ node.item.name }}
                    </Link>
                    <span v-else>{{ node.item.name }}</span>
                    <span v-if="(quantity ?? 1) > 1" class="ml-1"
                        >×{{ quantity }}</span
                    >
                    <span
                        v-if="node.item.cost !== null"
                        class="ml-1 text-primary"
                    >
                        {{ node.item.cost }}
                    </span>
                </p>
                <p
                    v-if="node.shops.length"
                    class="text-xs text-muted-foreground"
                >
                    {{ node.shops.map((shop) => shop.name).join(', ') }}
                </p>
                <p v-if="node.repeated" class="text-xs text-muted-foreground">
                    {{ t('recipe.repeated') }}
                </p>
            </div>
        </div>

        <div
            v-for="(recipe, index) in node.recipes"
            :key="index"
            class="ml-4 space-y-2 border-l pl-3"
        >
            <p
                v-if="node.recipes.length > 1 || root"
                class="flex flex-wrap items-center gap-2 text-xs text-muted-foreground"
            >
                <span v-if="node.recipes.length > 1">
                    {{ t('recipe.variant', { number: index + 1 }) }}
                </span>
                <StatusBadge :status="recipe.status" />
                <span v-if="recipe.total_cost">
                    {{ t('recipe.total', { cost: recipe.total_cost }) }}
                </span>
                <span v-if="recipe.shop">{{ recipe.shop.name }}</span>
            </p>

            <template v-for="(part, position) in recipe.parts" :key="position">
                <RecipeNode
                    v-if="part.type === 'item'"
                    :node="part.node"
                    :quantity="part.quantity"
                />
                <div
                    v-else-if="part.type === 'one_of'"
                    class="space-y-2 rounded-md border border-dashed p-2"
                >
                    <p class="text-xs font-bold text-primary">
                        {{ t('recipe.oneOf') }}
                    </p>
                    <RecipeNode
                        v-for="option in part.options"
                        :key="option.item.code"
                        :node="option"
                    />
                </div>
                <p
                    v-else
                    class="rounded-md border border-dashed p-2 text-sm text-muted-foreground"
                >
                    {{ part.name }} · {{ t('recipe.unresolved') }}
                </p>
            </template>

            <p
                v-if="!recipe.scroll && !recipe.scroll_cost"
                class="text-sm text-muted-foreground"
            >
                {{ t('recipe.noScroll') }}
            </p>
            <p v-else class="text-sm">
                {{ t('recipe.scroll') }}
                <span class="text-primary">
                    {{ recipe.scroll_cost ?? recipe.scroll?.item.cost }}
                </span>
                <span
                    v-if="recipe.scroll?.shops.length"
                    class="text-xs text-muted-foreground"
                >
                    {{
                        recipe.scroll.shops.map((shop) => shop.name).join(', ')
                    }}
                </span>
            </p>
        </div>
    </div>
</template>
