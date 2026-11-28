<script setup lang="ts">
import { computed } from 'vue';
import { mesPorExtenso } from '@/lib/datas';
import { formatarMoeda } from '@/lib/dinheiro';
import type { SaldosInicio, VisaoSaldos } from '@/types';

const props = defineProps<{
    saldos: SaldosInicio;
    simples: boolean;
    /** Shown month, "2026-11". */
    mes: string;
    /** Real balances under the highlight, when the Simulador has operations (RN-350). */
    real?: SaldosInicio | null;
}>();

const visao = defineModel<VisaoSaldos>({ required: true });

const pendentesAnteriores = computed(
    () => props.saldos.pendentesAnteriores ?? 0,
);
const pendente = computed(() => props.saldos.aReceber + props.saldos.aPagar);

/**
 * Share of each pending part on the track; at least 4% so a small amount stays visible (RN-169).
 */
function largura(valor: number): string {
    return `${Math.max((valor / pendente.value) * 100, 4)}%`;
}
</script>

<template>
    <!-- Main card (RN-092, RN-169): the only strong element of the screen, in the side menu color
         (DEC-070). Both modes show the same balances (RN-348); the simple one has no track (RN-175). -->
    <section
        class="rounded-3xl bg-saldo p-5 text-saldo-foreground shadow-sm md:p-6 dark:border dark:border-saldo-borda"
        aria-label="Saldos"
        data-tutorial="saldos"
    >
        <div
            role="group"
            aria-label="Visão dos saldos"
            class="mb-4 inline-flex max-w-full flex-wrap gap-1 rounded-lg bg-black/15 p-1 text-sm"
        >
            <button
                type="button"
                :aria-pressed="visao === 'acumulado'"
                class="rounded-md px-3 py-2 aria-pressed:bg-saldo-foreground aria-pressed:text-saldo"
                @click="visao = 'acumulado'"
            >
                Acumulado
            </button>
            <button
                type="button"
                :aria-pressed="visao === 'mes'"
                class="rounded-md px-3 py-2 aria-pressed:bg-saldo-foreground aria-pressed:text-saldo"
                @click="visao = 'mes'"
            >
                Resultado do mês
            </button>
        </div>

        <template v-if="visao === 'acumulado'">
            <!-- Final balance in both modes (RN-348, DEC-109): the accumulated estimated balance at
                 the end of the shown month; the realized one comes second, in the line that shows
                 how the two relate. -->
            <div class="@container grid gap-1">
                <p class="text-sm text-saldo-foreground/75">
                    Saldo final · Até o fim de {{ mesPorExtenso(mes) }}
                </p>
                <p
                    class="font-display text-[clamp(1.5rem,7.5cqi,3rem)] leading-none font-semibold tracking-tight tabular-nums"
                >
                    {{ formatarMoeda(saldos.acumulado.estimado) }}
                </p>
                <p
                    v-if="real"
                    class="text-sm text-saldo-foreground/75 tabular-nums"
                >
                    Real {{ formatarMoeda(real.acumulado.estimado) }}
                </p>
            </div>

            <!-- Month track, full mode only (RN-175): from the realized balance to the final one;
                 dashed parts are what is still to receive and to pay (RN-169). -->
            <div v-if="!simples" class="mt-4" aria-hidden="true">
                <div class="flex items-center gap-1.5">
                    <span
                        class="size-3 shrink-0 rounded-full bg-saldo-foreground"
                    />
                    <span
                        v-if="pendente === 0"
                        class="h-0.5 flex-1 rounded-full bg-saldo-foreground/40"
                    />
                    <span v-else class="flex flex-1 items-center gap-1">
                        <span
                            v-if="saldos.aReceber > 0"
                            class="h-0 border-t-2 border-dashed border-emerald-300"
                            :style="{ width: largura(saldos.aReceber) }"
                        />
                        <span
                            v-if="saldos.aPagar > 0"
                            class="h-0 border-t-2 border-dashed border-red-300"
                            :style="{ width: largura(saldos.aPagar) }"
                        />
                    </span>
                    <span
                        class="size-3 shrink-0 rounded-full border-2 border-saldo-foreground"
                    />
                </div>
            </div>

            <p class="mt-3 flex flex-wrap gap-x-2 gap-y-1 text-sm tabular-nums">
                <span class="whitespace-nowrap">
                    <span class="text-saldo-foreground/75">Realizado</span>
                    {{ formatarMoeda(saldos.acumulado.atual) }}
                </span>
                <span class="text-saldo-foreground/50" aria-hidden="true"
                    >·</span
                >
                <span class="whitespace-nowrap text-emerald-300"
                    >+ {{ formatarMoeda(saldos.aReceber) }} a receber</span
                >
                <span class="text-saldo-foreground/50" aria-hidden="true"
                    >·</span
                >
                <span class="whitespace-nowrap text-red-300"
                    >− {{ formatarMoeda(saldos.aPagar) }} a pagar</span
                >
            </p>
        </template>

        <template v-else>
            <div class="@container grid gap-1">
                <p class="text-sm text-saldo-foreground/75">Resultado do mês</p>
                <p
                    class="font-display text-[clamp(1.5rem,7.5cqi,3rem)] leading-none font-semibold tracking-tight tabular-nums"
                >
                    {{ formatarMoeda(saldos.mes.estimado) }}
                </p>
                <p
                    v-if="real"
                    class="text-sm text-saldo-foreground/75 tabular-nums"
                >
                    Real {{ formatarMoeda(real.mes.estimado) }}
                </p>
            </div>

            <!-- Month totals; the simple mode has no "Movimentação realizada no mês" (RN-344). -->
            <dl class="mt-4 flex flex-wrap gap-x-6 gap-y-3 text-sm">
                <div class="grid gap-0.5">
                    <dt class="text-saldo-foreground/75">Receitas</dt>
                    <dd class="font-medium text-emerald-300 tabular-nums">
                        {{ formatarMoeda(saldos.receitas) }}
                    </dd>
                </div>
                <div class="grid gap-0.5">
                    <dt class="text-saldo-foreground/75">Despesas</dt>
                    <dd class="font-medium text-red-300 tabular-nums">
                        {{ formatarMoeda(saldos.despesas) }}
                    </dd>
                </div>
                <div v-if="!simples" class="grid gap-0.5">
                    <dt class="text-saldo-foreground/75">
                        Movimentação realizada no mês
                    </dt>
                    <dd class="font-medium tabular-nums">
                        {{ formatarMoeda(saldos.mes.atual) }}
                    </dd>
                </div>
            </dl>

            <!-- Only in the current month, when there are pending shares from earlier months
                 (RN-349, DEC-110); the server sends null in other months. -->
            <p
                v-if="pendentesAnteriores"
                class="mt-3 flex flex-wrap gap-x-2 gap-y-1 text-sm tabular-nums"
            >
                <span class="whitespace-nowrap">
                    <span class="text-saldo-foreground/75"
                        >Pendentes anteriores</span
                    >
                    {{ formatarMoeda(pendentesAnteriores) }}
                </span>
                <span class="text-saldo-foreground/50" aria-hidden="true"
                    >·</span
                >
                <span class="whitespace-nowrap">
                    <span class="text-saldo-foreground/75">Com eles</span>
                    {{
                        formatarMoeda(saldos.mes.estimado + pendentesAnteriores)
                    }}
                </span>
            </p>
            <p class="mt-3 text-xs text-saldo-foreground/75">
                Receitas e despesas incluem lançamentos pendentes.
            </p>
        </template>
    </section>
</template>
