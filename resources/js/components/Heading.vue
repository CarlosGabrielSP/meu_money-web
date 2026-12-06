<script setup lang="ts">
type Props = {
    title: string;
    description?: string;
    variant?: 'default' | 'small';
    /** 1 for the page title, read first by screen readers (RNF-008, RN-449); 2 for a section. */
    nivel?: 1 | 2;
};

withDefaults(defineProps<Props>(), {
    variant: 'default',
    nivel: 2,
});
</script>

<template>
    <header :class="variant === 'small' ? '' : 'mb-8 space-y-0.5'">
        <component
            :is="nivel === 1 ? 'h1' : 'h2'"
            :class="
                variant === 'small'
                    ? 'mb-0.5 text-base font-medium'
                    : 'text-xl font-semibold tracking-tight'
            "
        >
            {{ title }}
        </component>
        <p v-if="description" class="text-sm text-muted-foreground">
            {{ description }}
        </p>
    </header>
</template>
