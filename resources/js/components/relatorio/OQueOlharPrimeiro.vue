<script setup lang="ts">
import { CircleAlert, CircleCheck, Info } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import type { ItemParaOlhar, TomDoItem } from '@/lib/oQueOlharPrimeiro';

const props = defineProps<{
    itensParaOlhar: ItemParaOlhar[];
}>();

/** Three first, the most urgent ones; the rest behind "Ver mais" (RN-445). */
const LIMITE = 3;
const todos = ref(false);
const visiveis = computed(() =>
    todos.value ? props.itensParaOlhar : props.itensParaOlhar.slice(0, LIMITE),
);
const ocultos = computed(() => props.itensParaOlhar.length - LIMITE);

watch(
    () => props.itensParaOlhar,
    () => {
        todos.value = false;
    },
);

const icones = { bom: CircleCheck, atencao: CircleAlert, neutro: Info };

/** Read before the title, so the tone does not depend on color alone. */
const nomesDoTom: Record<TomDoItem, string> = {
    bom: 'Bom sinal:',
    atencao: 'Atenção:',
    neutro: 'Para saber:',
};

const classesDoTom: Record<TomDoItem, string> = {
    bom: 'bg-emerald-600/10 text-emerald-700 dark:text-emerald-400',
    atencao: 'bg-amber-500/15 text-amber-700 dark:text-amber-400',
    neutro: 'bg-muted text-muted-foreground',
};
</script>

<template>
    <!-- Plain-language highlights computed from the report's own figures: what is worth a look
         first, with "Atenção" ones on top. -->
    <div class="grid gap-2">
        <ul class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            <li
                v-for="item in visiveis"
                :key="item.id"
                class="flex gap-3 rounded-2xl border bg-card p-3.5"
            >
                <span
                    class="grid size-9 shrink-0 place-content-center rounded-full"
                    :class="classesDoTom[item.tom]"
                    aria-hidden="true"
                >
                    <component :is="icones[item.tom]" class="size-5" />
                </span>
                <span class="grid min-w-0 content-start gap-0.5">
                    <span class="font-medium text-pretty">
                        <span class="sr-only">{{ nomesDoTom[item.tom] }}</span>
                        {{ item.titulo }}
                    </span>
                    <span class="text-sm text-pretty text-muted-foreground">{{
                        item.texto
                    }}</span>
                </span>
            </li>
        </ul>
        <button
            v-if="ocultos > 0"
            type="button"
            class="min-h-11 justify-self-start rounded-full px-3 text-sm font-medium text-primary hover:bg-accent focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none"
            :aria-expanded="todos"
            @click="todos = !todos"
        >
            {{ todos ? 'Ver menos' : `Ver mais (+${ocultos})` }}
        </button>
    </div>
</template>
