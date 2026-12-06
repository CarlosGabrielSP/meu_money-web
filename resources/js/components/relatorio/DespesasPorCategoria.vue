<script setup lang="ts">
import { ArrowDown, ArrowUp } from '@lucide/vue';
import { computed, ref } from 'vue';
import CategoriaIcone from '@/components/categorias/CategoriaIcone.vue';
import { Button } from '@/components/ui/button';
import { formatarMoeda } from '@/lib/dinheiro';
import { formatarPercentual } from '@/lib/relatorio';
import type { DespesasCategoria } from '@/types';

const props = defineProps<{
    despesas: DespesasCategoria;
    /** The simple mode hides the change against the previous period (RN-188). */
    simples: boolean;
}>();

/** Categories shown before "Ver todas". */
const VISIVEIS = 5;

const todas = ref(false);

const maior = computed(() =>
    Math.max(1, ...props.despesas.ranking.map((categoria) => categoria.valor)),
);

const mostradas = computed(() =>
    todas.value
        ? props.despesas.ranking
        : props.despesas.ranking.slice(0, VISIVEIS),
);

const escondidas = computed(() => props.despesas.ranking.length - VISIVEIS);

function largura(valor: number): string {
    return `${Math.max(2, (valor / maior.value) * 100)}%`;
}
</script>

<template>
    <!-- Expenses by category in the period, largest first (RN-182). A ranked bar list reads
         better than a donut: every bar starts at the same edge, so sizes compare at a glance. -->
    <div class="grid gap-3">
        <ol class="grid gap-3.5">
            <li
                v-for="categoria in mostradas"
                :key="categoria.id"
                class="flex items-center gap-3"
            >
                <CategoriaIcone
                    :icone="categoria.icone"
                    class="size-9 shrink-0 simples:size-11"
                />
                <span class="grid min-w-0 flex-1 gap-1.5">
                    <span class="flex items-baseline justify-between gap-3">
                        <span class="truncate">{{ categoria.nome }}</span>
                        <span class="shrink-0 font-medium tabular-nums">{{
                            formatarMoeda(categoria.valor)
                        }}</span>
                    </span>
                    <span
                        class="h-1.5 overflow-hidden rounded-full bg-muted"
                        aria-hidden="true"
                    >
                        <span
                            class="block h-full rounded-full bg-primary"
                            :style="{ width: largura(categoria.valor) }"
                        />
                    </span>
                    <span
                        class="flex justify-between gap-3 text-xs text-muted-foreground tabular-nums simples:text-sm"
                    >
                        <span
                            >{{ formatarPercentual(categoria.percentual) }} das
                            despesas</span
                        >
                        <span
                            v-if="!simples && categoria.variacao !== null"
                            class="flex items-center gap-0.5"
                        >
                            <component
                                :is="
                                    categoria.variacao > 0 ? ArrowUp : ArrowDown
                                "
                                v-if="categoria.variacao !== 0"
                                class="size-3"
                                aria-hidden="true"
                            />
                            <span class="sr-only">{{
                                categoria.variacao > 0
                                    ? 'Subiu'
                                    : categoria.variacao < 0
                                      ? 'Caiu'
                                      : 'Igual'
                            }}</span>
                            {{
                                formatarPercentual(Math.abs(categoria.variacao))
                            }}
                            <span class="sr-only"
                                >em relação ao período anterior</span
                            >
                        </span>
                    </span>
                </span>
            </li>
        </ol>
        <Button
            v-if="escondidas > 0"
            variant="ghost"
            class="min-h-11 justify-self-center"
            :aria-expanded="todas"
            @click="todas = !todas"
        >
            {{ todas ? 'Mostrar menos' : `Ver todas (+${escondidas})` }}
        </Button>
    </div>
</template>
