<script setup lang="ts">
import { CircleAlert, CircleCheck, Info } from '@lucide/vue';
import type { Destaque, TomDestaque } from '@/lib/destaquesRelatorio';

defineProps<{
    destaques: Destaque[];
}>();

const icones = { bom: CircleCheck, atencao: CircleAlert, neutro: Info };

/** Read before the title, so the tone does not depend on color alone. */
const nomesDoTom: Record<TomDestaque, string> = {
    bom: 'Bom sinal:',
    atencao: 'Atenção:',
    neutro: 'Para saber:',
};

const classesDoTom: Record<TomDestaque, string> = {
    bom: 'bg-emerald-600/10 text-emerald-700 dark:text-emerald-400',
    atencao: 'bg-amber-500/15 text-amber-700 dark:text-amber-400',
    neutro: 'bg-muted text-muted-foreground',
};
</script>

<template>
    <!-- Plain-language highlights computed from the report's own figures: what is worth a look
         first, with "Atenção" ones on top. -->
    <ul class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
        <li
            v-for="destaque in destaques"
            :key="destaque.id"
            class="flex gap-3 rounded-2xl border bg-card p-4"
        >
            <span
                class="grid size-9 shrink-0 place-content-center rounded-full"
                :class="classesDoTom[destaque.tom]"
                aria-hidden="true"
            >
                <component :is="icones[destaque.tom]" class="size-5" />
            </span>
            <span class="grid min-w-0 content-start gap-0.5">
                <span class="font-medium text-pretty">
                    <span class="sr-only">{{ nomesDoTom[destaque.tom] }}</span>
                    {{ destaque.titulo }}
                </span>
                <span class="text-sm text-pretty text-muted-foreground">{{
                    destaque.texto
                }}</span>
            </span>
        </li>
    </ul>
</template>
