<script setup lang="ts">
import { useId } from 'vue';

defineProps<{
    titulo: string;
    /** Short line under the title, such as what the values mean. */
    descricao?: string;
}>();

const id = useId();
</script>

<template>
    <section
        class="grid content-start gap-4 rounded-2xl border bg-card p-4 md:p-5"
        :aria-labelledby="id"
    >
        <header class="flex flex-wrap items-start justify-between gap-3">
            <span class="grid min-w-0 gap-0.5">
                <h3 :id="id" class="font-display text-lg font-semibold">
                    {{ titulo }}
                </h3>
                <p v-if="descricao" class="text-sm text-muted-foreground">
                    {{ descricao }}
                </p>
            </span>
            <!-- A control that changes only this block, such as the view toggle. -->
            <slot name="acao" />
        </header>
        <slot />
    </section>
</template>
