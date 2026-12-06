<script setup lang="ts">
import { useId } from 'vue';

defineProps<{
    titulo: string;
    /** The time the section speaks of: the period, "a partir de hoje" or "agora". */
    alcance?: string;
}>();

const id = useId();
</script>

<template>
    <!-- One time scope of the report: the period chosen, the coming months or the balances now. -->
    <section class="grid gap-3" :aria-labelledby="id">
        <header class="flex flex-wrap items-baseline justify-between gap-x-3">
            <h2
                :id="id"
                class="text-sm font-semibold tracking-wide text-muted-foreground uppercase"
            >
                {{ titulo }}
            </h2>
            <p v-if="alcance" class="text-sm text-muted-foreground">
                {{ alcance }}
            </p>
        </header>
        <slot />
    </section>
</template>
