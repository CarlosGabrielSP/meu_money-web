<script setup lang="ts">
import VariacaoRelatorio from '@/components/relatorio/VariacaoRelatorio.vue';
import { formatarMoeda } from '@/lib/dinheiro';
import { formatarPercentual } from '@/lib/relatorio';
import type { ResumoRelatorio } from '@/types';

withDefaults(
    defineProps<{
        resumo: ResumoRelatorio;
        /** "Junho a novembro de 2026", the months of the period. */
        rotuloPeriodo: string;
        simples: boolean;
        /** A card has no savings rate (RN-227, R7). */
        semTaxa?: boolean;
        /** "Compras" on a card (nota 07). */
        rotuloDespesas?: string;
        /** "mês anterior" when the period is one month, else "período anterior". */
        comparacao?: string;
    }>(),
    { rotuloDespesas: 'Despesas', comparacao: 'período anterior' },
);
</script>

<template>
    <!-- Summary of the period (RN-180), in the main card style of the home screen (DEC-070): the
         result is the large number; each change compares with the previous period, with an arrow. -->
    <section
        class="rounded-3xl bg-saldo p-5 text-saldo-foreground shadow-sm md:p-6 dark:border dark:border-saldo-borda"
        aria-labelledby="resumo-titulo"
    >
        <h2 id="resumo-titulo" class="text-sm text-saldo-foreground/75">
            Resultado de {{ rotuloPeriodo }}
        </h2>
        <p class="mt-1 flex flex-wrap items-baseline gap-x-3 gap-y-1">
            <span
                class="font-display text-[2.5rem] leading-none font-semibold tracking-tight tabular-nums md:text-5xl"
                :class="{ 'text-red-300': resumo.resultado < 0 }"
                >{{ formatarMoeda(resumo.resultado) }}</span
            >
            <!-- No previous period: no comparison at all (RN-446). -->
            <span
                v-if="resumo.variacoes.resultado !== null"
                class="inline-flex items-center gap-1 text-sm text-saldo-foreground/75"
            >
                <VariacaoRelatorio
                    :valor="resumo.variacoes.resultado"
                    :comparacao="comparacao"
                />
                <span aria-hidden="true">vs. {{ comparacao }}</span>
            </span>
        </p>

        <dl
            class="mt-5 grid gap-3 border-t border-saldo-foreground/15 pt-4"
            :class="simples ? 'text-lg' : 'grid-cols-3 text-sm'"
        >
            <div
                :class="
                    simples
                        ? 'flex items-baseline justify-between gap-4'
                        : 'grid gap-0.5'
                "
            >
                <dt class="text-saldo-foreground/75">Receitas</dt>
                <dd class="font-medium text-emerald-300 tabular-nums">
                    {{ formatarMoeda(resumo.receitas) }}
                    <span
                        v-if="resumo.variacoes.receitas !== null"
                        class="flex text-xs font-normal text-saldo-foreground/75 simples:inline-flex simples:text-base"
                    >
                        <VariacaoRelatorio
                            :valor="resumo.variacoes.receitas"
                            :comparacao="comparacao"
                        />
                    </span>
                </dd>
            </div>
            <div
                :class="
                    simples
                        ? 'flex items-baseline justify-between gap-4'
                        : 'grid gap-0.5'
                "
            >
                <dt class="text-saldo-foreground/75">{{ rotuloDespesas }}</dt>
                <dd class="font-medium text-red-300 tabular-nums">
                    {{ formatarMoeda(resumo.despesas) }}
                    <span
                        v-if="resumo.variacoes.despesas !== null"
                        class="flex text-xs font-normal text-saldo-foreground/75 simples:inline-flex simples:text-base"
                    >
                        <VariacaoRelatorio
                            :valor="resumo.variacoes.despesas"
                            :comparacao="comparacao"
                        />
                    </span>
                </dd>
            </div>
            <div
                v-if="!semTaxa"
                :class="
                    simples
                        ? 'flex items-baseline justify-between gap-4'
                        : 'grid gap-0.5'
                "
            >
                <dt class="text-saldo-foreground/75">Taxa de poupança</dt>
                <dd class="font-medium tabular-nums">
                    {{ formatarPercentual(resumo.taxaPoupanca) }}
                </dd>
            </div>
        </dl>
    </section>
</template>
