<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Pencil } from '@lucide/vue';
import { useResizeObserver } from '@vueuse/core';
import { computed, ref, useTemplateRef } from 'vue';
import { fundoDoCard } from '@/components/carteiras/aparencia';
import type { ModoImagem } from '@/components/carteiras/aparencia';
import CalculoDoValor from '@/components/CalculoDoValor.vue';
import DetalhesDoCard from '@/components/inicio/DetalhesDoCard.vue';
import MesDoCard from '@/components/inicio/MesDoCard.vue';
import SeletorMesCard from '@/components/inicio/SeletorMesCard.vue';
import { calculosDosSaldos } from '@/lib/calculos';
import { mesPorExtenso, nomeDoMes } from '@/lib/datas';
import type { Simuladas } from '@/lib/calculos';
import { formatarMoeda } from '@/lib/dinheiro';
import { index as carteirasIndex } from '@/routes/carteiras';
import type { SaldosInicio, VisaoSaldos } from '@/types';

const props = defineProps<{
    saldos: SaldosInicio;
    simples: boolean;
    /** Shown month, "2026-11". */
    mes: string;
    /** Real balances under the highlight, when the Simulador has operations (RN-350). */
    real?: SaldosInicio | null;
    /** Simulador operations, as lines of the calculations (RN-359). */
    simuladas?: Simuladas | null;
    /** Blocks the month picker and arrows while the page loads (RN-390). */
    mesDesabilitado?: boolean;
    /** Wallet color: the card takes it as a gradient (RN-397). */
    cor?: string | null;
    /** Card skin over the wallet color; never for a delegated wallet (RN-398). */
    skin?: string | null;
    /** Background image in place of the skin; never for a delegated wallet (RN-399). */
    imagem?: string | null;
    modoImagem?: ModoImagem | null;
    /**
     * A visit to another month or wallet is loading: the values dim after 150 ms and come back at
     * once when the new ones arrive (RN-403).
     */
    carregando?: boolean;
    /**
     * Wallet the owner can edit: "Mais detalhes" ends with "Editar carteira" (RN-425). Not for a
     * delegated wallet, nor the Simulador.
     */
    editarId?: number | null;
}>();

/** Wallet color, skin or background image of the card (RN-397 to RN-399). */
const fundo = computed(() =>
    fundoDoCard({
        cor: props.cor,
        skin: props.skin,
        imagem: props.imagem,
        modo: props.modoImagem,
    }),
);

const emit = defineEmits<{
    /** A month chosen in the simple mode picker (RN-390). */
    navegar: [mes: string];
}>();

/** "Setembro/2026" (RN-390). */
const mesDoCard = computed(() => {
    const nome = mesPorExtenso(props.mes, false);

    return `${nome.charAt(0).toUpperCase()}${nome.slice(1)}/${props.mes.slice(0, 4)}`;
});

/** "Dez 2026", for a card too narrow for the full name next to the toggle. */
const nomeDoMesCurto = computed(() => {
    const nome = nomeDoMes(props.mes);

    return `${nome.slice(0, 3)} ${props.mes.slice(0, 4)}`;
});

/** Description and calculation of each value, opened by a click (RN-359, DEC-119). */
const calculos = computed(() =>
    calculosDosSaldos(props.saldos, props.mes, props.simuladas ?? null),
);

const visao = defineModel<VisaoSaldos>({ required: true });

/**
 * Height of the shown view, so the card follows its content and animates on a view switch; the
 * leaving view is out of the flow, so only the new one counts. Null until measured.
 */
const conteudo = useTemplateRef<HTMLElement>('conteudo');
const altura = ref<number | null>(null);

useResizeObserver(conteudo, ([entrada]) => {
    altura.value = entrada.contentRect.height;
});

const pendentesAnteriores = computed(
    () => props.saldos.pendentesAnteriores ?? 0,
);

/**
 * The line shows when either previous part is not zero, even when they cancel out (RN-349); the
 * server sends no parts outside the current month.
 */
const temPendentesAnteriores = computed(() => {
    const anteriores = props.saldos.anteriores;

    return (
        anteriores !== null &&
        anteriores !== undefined &&
        (anteriores.aReceber !== 0 || anteriores.aPagar !== 0)
    );
});
const pendente = computed(() => props.saldos.aReceber + props.saldos.aPagar);

/**
 * Share of each pending part on the track; at least 4% so a small amount stays visible (RN-169).
 */
function largura(valor: number): string {
    return `${Math.max((valor / pendente.value) * 100, 4)}%`;
}
</script>

<template>
    <!-- Main card (RN-092, RN-169): the only strong element of the screen, in the wallet color when
         given (RN-397), else the side menu color (DEC-070). Both modes show the same balances (RN-348); the simple one has no track (RN-175). -->
    <section
        class="rounded-3xl bg-saldo p-5 text-saldo-foreground shadow-sm md:p-6 dark:border dark:border-saldo-borda"
        :class="fundo.classes"
        :style="fundo.estilo"
        aria-label="Saldos"
        :aria-busy="carregando || undefined"
        data-tutorial="saldos"
    >
        <!-- The month, which opens the month picker (RN-387, RN-390), then the view toggle with
             "Do mês" first, as the default view (RN-391). -->
        <!-- Month and view toggle always share one line: the toggle is compact on phones, and a
             card under 21rem (the longest month, "Novembro 2026", no longer fits) shortens the
             month name to "Nov 2026". Fits down to a 360 px phone. -->
        <div
            class="@container mb-4 flex items-center justify-between gap-1 sm:gap-2"
        >
            <!-- The month first, on the left; the full mode adds the arrows to the previous and
                 next month (RN-390). -->
            <SeletorMesCard
                v-if="simples"
                :disabled="mesDesabilitado"
                :mes="mes"
                alinhar="start"
                class="-ml-1.5 text-sm"
                data-tutorial="mes"
                @navegar="emit('navegar', $event)"
            >
                {{ mesDoCard }}
            </SeletorMesCard>
            <MesDoCard
                v-else
                :disabled="mesDesabilitado"
                :mes="mes"
                class="-ml-3 text-sm"
                data-tutorial="mes"
                @navegar="emit('navegar', $event)"
            >
                <span class="@max-[21rem]:hidden">{{ nomeDoMes(mes) }}</span>
                <span class="hidden @max-[21rem]:inline">{{
                    nomeDoMesCurto
                }}</span>
            </MesDoCard>
            <div
                role="group"
                aria-label="Visão dos saldos"
                class="ml-auto inline-flex shrink-0 gap-0.5 rounded-lg bg-black/15 p-0.5 text-xs sm:gap-1 sm:p-1 sm:text-sm"
            >
                <button
                    type="button"
                    :aria-pressed="visao === 'mes'"
                    class="min-h-11 rounded-md px-2 font-medium transition-colors aria-pressed:bg-saldo-foreground aria-pressed:text-saldo motion-reduce:transition-none sm:min-h-9 sm:px-4"
                    @click="visao = 'mes'"
                >
                    Do mês
                </button>
                <button
                    type="button"
                    :aria-pressed="visao === 'acumulado'"
                    class="min-h-11 rounded-md px-2 font-medium transition-colors aria-pressed:bg-saldo-foreground aria-pressed:text-saldo motion-reduce:transition-none sm:min-h-9 sm:px-4"
                    @click="visao = 'acumulado'"
                >
                    Saldo
                </button>
            </div>
        </div>

        <!-- Each view keeps its own height; the box animates the height and the views cross-fade
             in 180 ms, like the "Repetir" expansion, and respect reduced motion. -->
        <div
            class="relative overflow-clip duration-[180ms] ease-out [overflow-clip-margin:0.25rem] motion-reduce:duration-0"
            :class="
                carregando
                    ? 'opacity-50 transition-[height,opacity] [transition-delay:0ms,150ms]'
                    : 'transition-[height]'
            "
            :style="altura === null ? undefined : { height: `${altura}px` }"
        >
            <div ref="conteudo">
                <Transition
                    enter-active-class="transition-opacity duration-[180ms] ease-out motion-reduce:transition-none"
                    enter-from-class="opacity-0"
                    leave-active-class="absolute inset-x-0 top-0 transition-opacity duration-[180ms] ease-in motion-reduce:transition-none"
                    leave-to-class="opacity-0"
                >
                    <div v-if="visao === 'acumulado'" key="saldo">
                        <!-- Full mode (RN-356, DEC-117): final balance on the left and realized balance on the
                 right, both large; the realized one wraps below when both do not fit. -->
                        <div
                            v-if="!simples"
                            class="@container flex flex-wrap items-end justify-between gap-x-4 gap-y-3"
                        >
                            <div class="grid gap-1">
                                <p class="text-sm text-saldo-foreground/75">
                                    Saldo final
                                </p>
                                <p
                                    class="font-display text-[clamp(1.5rem,7.5cqi,3rem)] leading-none font-semibold tracking-tight tabular-nums"
                                >
                                    <CalculoDoValor v-bind="calculos.final">{{
                                        formatarMoeda(saldos.acumulado.estimado)
                                    }}</CalculoDoValor>
                                </p>
                                <p
                                    v-if="real"
                                    class="text-sm text-saldo-foreground/75 tabular-nums"
                                >
                                    Real
                                    {{ formatarMoeda(real.acumulado.estimado) }}
                                </p>
                            </div>
                            <div class="ml-auto grid gap-1 text-right">
                                <p class="text-sm text-saldo-foreground/75">
                                    Saldo realizado
                                </p>
                                <p
                                    class="font-display text-[clamp(1.5rem,7.5cqi,3rem)] leading-none font-semibold tracking-tight tabular-nums"
                                >
                                    <CalculoDoValor
                                        v-bind="calculos.realizado"
                                        >{{
                                            formatarMoeda(
                                                saldos.acumulado.atual,
                                            )
                                        }}</CalculoDoValor
                                    >
                                </p>
                                <p
                                    v-if="real"
                                    class="text-sm text-saldo-foreground/75 tabular-nums"
                                >
                                    Real
                                    {{ formatarMoeda(real.acumulado.atual) }}
                                </p>
                            </div>
                        </div>

                        <!-- Simple mode (RN-348): final balance only; the realized one comes second, in the line
                 that shows how the two relate. -->
                        <div v-else class="@container grid gap-1">
                            <p class="text-sm text-saldo-foreground/75">
                                Saldo final
                            </p>
                            <p
                                class="font-display text-[clamp(1.5rem,7.5cqi,3rem)] leading-none font-semibold tracking-tight tabular-nums"
                            >
                                <CalculoDoValor v-bind="calculos.final">{{
                                    formatarMoeda(saldos.acumulado.estimado)
                                }}</CalculoDoValor>
                            </p>
                            <p
                                v-if="real"
                                class="text-sm text-saldo-foreground/75 tabular-nums"
                            >
                                Real
                                {{ formatarMoeda(real.acumulado.estimado) }}
                            </p>
                        </div>

                        <template v-if="!simples">
                            <!-- Month track, full mode only (RN-175), mirrored under the balances (RN-356): the
                     final balance (hollow) on the left, the realized one (filled) on the right;
                     dashed parts are what is still to receive and to pay (RN-169). -->
                            <div class="mt-4" aria-hidden="true">
                                <div
                                    class="flex flex-row-reverse items-center gap-1.5"
                                >
                                    <span
                                        class="size-3 shrink-0 rounded-full bg-saldo-foreground"
                                    />
                                    <span
                                        v-if="pendente === 0"
                                        class="h-0.5 flex-1 rounded-full bg-saldo-foreground/40"
                                    />
                                    <span
                                        v-else
                                        class="flex flex-1 flex-row-reverse items-center gap-1"
                                    >
                                        <span
                                            v-if="saldos.aReceber > 0"
                                            class="h-0 border-t-2 border-dashed border-emerald-200"
                                            :style="{
                                                width: largura(saldos.aReceber),
                                            }"
                                        />
                                        <span
                                            v-if="saldos.aPagar > 0"
                                            class="h-0 border-t-2 border-dashed border-red-200"
                                            :style="{
                                                width: largura(saldos.aPagar),
                                            }"
                                        />
                                    </span>
                                    <span
                                        class="size-3 shrink-0 rounded-full border-2 border-saldo-foreground"
                                    />
                                </div>
                            </div>
                            <p
                                class="mt-3 flex flex-wrap justify-between gap-x-4 gap-y-1 text-sm tabular-nums"
                            >
                                <span class="whitespace-nowrap text-red-200"
                                    ><CalculoDoValor
                                        v-bind="calculos.aPagar"
                                        discreto
                                        >− {{ formatarMoeda(saldos.aPagar) }} a
                                        pagar</CalculoDoValor
                                    ></span
                                >
                                <span class="whitespace-nowrap text-emerald-200"
                                    ><CalculoDoValor
                                        v-bind="calculos.aReceber"
                                        discreto
                                        >+
                                        {{ formatarMoeda(saldos.aReceber) }} a
                                        receber</CalculoDoValor
                                    ></span
                                >
                            </p>
                        </template>

                        <!-- Simple mode: the realized balance, then what is left to receive and pay (RN-386). -->
                        <div v-else class="tabular-nums">
                            <span class="whitespace-nowrap">
                                <CalculoDoValor
                                    v-bind="calculos.realizado"
                                    discreto
                                    >{{ formatarMoeda(saldos.acumulado.atual) }}
                                    <span
                                        class="text-sm text-saldo-foreground/75"
                                    >
                                        - Realizado</span
                                    ></CalculoDoValor
                                >
                            </span>
                            <div
                                class="mt-3 flex flex-wrap gap-x-2 gap-y-2 text-sm"
                            >
                                <span
                                    class="whitespace-nowrap text-emerald-200"
                                >
                                    <CalculoDoValor
                                        v-bind="calculos.aReceber"
                                        discreto
                                        >+
                                        {{ formatarMoeda(saldos.aReceber) }} a
                                        receber</CalculoDoValor
                                    ></span
                                >
                                <span
                                    class="text-saldo-foreground/50"
                                    aria-hidden="true"
                                >
                                </span>
                                <span class="whitespace-nowrap text-red-200"
                                    ><CalculoDoValor
                                        v-bind="calculos.aPagar"
                                        discreto
                                        >− {{ formatarMoeda(saldos.aPagar) }} a
                                        pagar</CalculoDoValor
                                    ></span
                                >
                            </div>
                        </div>
                    </div>

                    <div v-else key="mes">
                        <div class="@container grid gap-1">
                            <p class="text-sm text-saldo-foreground/75">
                                Do mês
                            </p>
                            <p
                                class="font-display text-[clamp(1.5rem,7.5cqi,3rem)] leading-none font-semibold tracking-tight tabular-nums"
                            >
                                <CalculoDoValor v-bind="calculos.resultado">{{
                                    formatarMoeda(saldos.mes.estimado)
                                }}</CalculoDoValor>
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
                                <dt class="text-saldo-foreground/75">
                                    Receitas
                                </dt>
                                <dd
                                    class="font-medium text-emerald-200 tabular-nums"
                                >
                                    <CalculoDoValor
                                        v-bind="calculos.receitas"
                                        discreto
                                        >{{
                                            formatarMoeda(saldos.receitas)
                                        }}</CalculoDoValor
                                    >
                                </dd>
                            </div>
                            <div class="grid gap-0.5">
                                <dt class="text-saldo-foreground/75">
                                    Despesas
                                </dt>
                                <dd
                                    class="font-medium text-red-200 tabular-nums"
                                >
                                    <CalculoDoValor
                                        v-bind="calculos.despesas"
                                        discreto
                                        >{{
                                            formatarMoeda(saldos.despesas)
                                        }}</CalculoDoValor
                                    >
                                </dd>
                            </div>
                            <div v-if="!simples" class="grid gap-0.5">
                                <dt class="text-saldo-foreground/75">
                                    Movimentação do mês
                                </dt>
                                <dd class="font-medium tabular-nums">
                                    <CalculoDoValor
                                        v-bind="calculos.movimentacao"
                                        discreto
                                        >{{
                                            formatarMoeda(saldos.mes.atual)
                                        }}</CalculoDoValor
                                    >
                                </dd>
                            </div>
                        </dl>
                    </div>
                </Transition>
            </div>
        </div>
        <!-- Only in the current month, when there are pending shares from earlier months (RN-349,
             DEC-110; the server sends null in other months), folded behind "Mais detalhes". -->
        <DetalhesDoCard
            v-if="(visao === 'mes' && temPendentesAnteriores) || editarId"
            :class="{
                'opacity-50 transition-opacity delay-150 duration-[180ms] motion-reduce:duration-0':
                    carregando,
            }"
        >
            <dl
                v-if="visao === 'mes' && temPendentesAnteriores"
                class="grid grid-cols-[minmax(0,1fr)_auto] items-baseline gap-x-3 gap-y-1 border-t border-saldo-foreground/15 pt-3 text-sm tabular-nums"
            >
                <dt class="text-saldo-foreground/75">Pendentes anteriores</dt>
                <dd class="text-right">
                    <CalculoDoValor
                        v-bind="calculos.pendentesAnteriores"
                        discreto
                        >{{
                            formatarMoeda(pendentesAnteriores)
                        }}</CalculoDoValor
                    >
                </dd>
                <dt class="text-saldo-foreground/75">Com os pendentes</dt>
                <dd class="text-right font-semibold">
                    <CalculoDoValor v-bind="calculos.comEles" discreto>{{
                        formatarMoeda(saldos.mes.estimado + pendentesAnteriores)
                    }}</CalculoDoValor>
                </dd>
            </dl>
            <div v-if="editarId" class="mt-2 flex justify-end">
                <Link
                    :href="carteirasIndex({ query: { editar: editarId } })"
                    class="-mr-2 inline-flex min-h-11 items-center gap-1.5 rounded-md px-2 text-sm font-medium hover:bg-saldo-foreground/10 focus-visible:ring-2 focus-visible:ring-current/60 focus-visible:outline-none"
                >
                    <Pencil class="size-4" aria-hidden="true" />
                    Editar carteira
                </Link>
            </div>
        </DetalhesDoCard>
    </section>
</template>
