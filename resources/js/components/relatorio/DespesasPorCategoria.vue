<script lang="ts">
/** Ranked bars or donut (RN-440). */
export type GraficoCategorias = 'barras' | 'rosca';
</script>

<script setup lang="ts">
import VisDonut from '@unovis/vue/components/donut';
import VisSingleContainer from '@unovis/vue/containers/single-container';
import { computed, ref, watch } from 'vue';
import CategoriaIcone from '@/components/categorias/CategoriaIcone.vue';
import VariacaoRelatorio from '@/components/relatorio/VariacaoRelatorio.vue';
import { Button } from '@/components/ui/button';
import { formatarMoeda } from '@/lib/dinheiro';
import {
    coresCategorias,
    corOutras,
    formatarPercentual,
} from '@/lib/relatorio';
import type { DespesasCategoria } from '@/types';

const props = defineProps<{
    despesas: DespesasCategoria;
    /** The simple mode hides the change against the previous period (RN-188). */
    simples: boolean;
    /** "mês anterior" or "período anterior". */
    comparacao: string;
    grafico: GraficoCategorias;
}>();

type Fatia = DespesasCategoria['rosca'][number];

/** Categories shown before "Ver todas". */
const VISIVEIS = 5;

const todas = ref(false);

/** Another period or wallet starts folded again; the page instance is kept between visits. */
watch(
    () => props.despesas,
    () => {
        todas.value = false;
    },
);

const maior = computed(() =>
    Math.max(1, ...props.despesas.ranking.map((categoria) => categoria.valor)),
);

const mostradas = computed(() =>
    todas.value
        ? props.despesas.ranking
        : props.despesas.ranking.slice(0, VISIVEIS),
);

const escondidas = computed(() => props.despesas.ranking.length - VISIVEIS);

const total = computed(() =>
    props.despesas.ranking.reduce(
        (soma, categoria) => soma + categoria.valor,
        0,
    ),
);

function corDaFatia(fatia: Fatia, indice: number): string {
    return fatia.outras ? corOutras : coresCategorias[indice];
}

/** Categories with their own slice; the others are inside "Outras" (RN-440). */
const comFatia = computed(
    () => props.despesas.rosca.filter((fatia) => !fatia.outras).length,
);

/** Color of a row: the same as its slice, or the "Outras" one. */
function corDaPosicao(indice: number): string {
    return indice < comFatia.value ? coresCategorias[indice] : corOutras;
}

function largura(valor: number): string {
    return `${Math.max(2, (valor / maior.value) * 100)}%`;
}
</script>

<template>
    <!-- Expenses by category in the period, largest first (RN-182), as ranked bars or a donut
         (RN-430, RN-440). -->
    <div class="grid gap-3">
        <!-- Donut with the five largest and "Outras" (RN-182, RN-440); the list below is its
             accessible version (RNF-008). -->
        <div
            v-if="grafico === 'rosca'"
            aria-hidden="true"
            class="grafico relative mx-auto size-44"
        >
            <VisSingleContainer :data="despesas.rosca" :height="176">
                <VisDonut
                    :value="(fatia: Fatia) => fatia.valor"
                    :color="corDaFatia"
                    :arc-width="22"
                    :pad-angle="0.02"
                    :corner-radius="3"
                    :sort-function="() => 0"
                />
            </VisSingleContainer>
            <span
                class="pointer-events-none absolute inset-0 grid place-content-center text-center"
            >
                <span class="text-xs text-muted-foreground">Total</span>
                <span class="font-display text-base font-semibold tabular-nums">
                    {{ formatarMoeda(total) }}
                </span>
            </span>
        </div>
        <ol class="grid gap-3.5">
            <li
                v-for="(categoria, indice) in mostradas"
                :key="categoria.id"
                class="flex items-center gap-3"
            >
                <span class="relative shrink-0">
                    <CategoriaIcone
                        :icone="categoria.icone"
                        class="size-9 simples:size-11"
                    />
                    <span
                        v-if="grafico === 'rosca'"
                        aria-hidden="true"
                        class="absolute -right-0.5 -bottom-0.5 size-3 rounded-full ring-2 ring-card"
                        :style="{ backgroundColor: corDaPosicao(indice) }"
                    />
                </span>
                <span class="grid min-w-0 flex-1 gap-1.5">
                    <span class="flex items-baseline justify-between gap-3">
                        <span class="truncate">{{ categoria.nome }}</span>
                        <span class="shrink-0 font-medium tabular-nums">{{
                            formatarMoeda(categoria.valor)
                        }}</span>
                    </span>
                    <span
                        v-if="grafico === 'barras'"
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
                            class="flex items-center gap-1"
                        >
                            <VariacaoRelatorio
                                :valor="categoria.variacao"
                                :comparacao="comparacao"
                            />
                            <span aria-hidden="true">vs. {{ comparacao }}</span>
                        </span>
                    </span>
                    <!-- How many shares and their average, the small frequent expenses (draft). -->
                    <span
                        v-if="!simples && categoria.lancamentos > 0"
                        class="text-xs text-muted-foreground tabular-nums"
                    >
                        {{ categoria.lancamentos }}
                        {{
                            categoria.lancamentos === 1
                                ? 'lançamento'
                                : 'lançamentos'
                        }}
                        · média de
                        {{
                            formatarMoeda(
                                Math.round(
                                    categoria.valor / categoria.lancamentos,
                                ),
                            )
                        }}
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
