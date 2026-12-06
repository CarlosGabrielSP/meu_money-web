<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Pencil } from '@lucide/vue';
import { computed } from 'vue';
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
import type { SaldosInicio } from '@/types';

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

/** Description and calculation of each value, opened by a click (RN-359, DEC-119). */
const calculos = computed(() =>
    calculosDosSaldos(props.saldos, props.mes, props.simuladas ?? null),
);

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
         given (RN-397), else the side menu color (DEC-070). Both modes show the same balances (RN-348). -->
    <section
        class="rounded-3xl bg-saldo p-5 text-saldo-foreground shadow-sm md:p-6 dark:border dark:border-saldo-borda"
        :class="fundo.classes"
        :style="fundo.estilo"
        aria-label="Saldos"
        :aria-busy="carregando || undefined"
        data-tutorial="saldos"
    >
        <!-- The month, which opens the month picker (RN-387, RN-390); the full mode adds the arrows
             to the previous and next month. -->
        <div class="mb-4 flex items-center">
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
                {{ nomeDoMes(mes) }}
            </MesDoCard>
        </div>

        <!-- Two balances, in order of importance: the realized one (what already came in and went
             out) as the card's single large figure, then the final one (end of the month, with
             everything entered) in a smaller line. Everything else is under "Mais detalhes". -->
        <div
            class="@container"
            :class="
                carregando
                    ? 'opacity-50 transition-opacity delay-150 duration-[180ms] motion-reduce:duration-0'
                    : undefined
            "
        >
            <p class="text-sm text-saldo-foreground/75">Saldo realizado</p>
            <p
                class="mt-1 font-display text-[clamp(2rem,10cqi,3.25rem)] leading-none font-semibold tracking-tight tabular-nums"
            >
                <CalculoDoValor v-bind="calculos.realizado">{{
                    formatarMoeda(saldos.acumulado.atual)
                }}</CalculoDoValor>
            </p>
            <p
                v-if="real"
                class="mt-1 text-sm text-saldo-foreground/75 tabular-nums"
            >
                Real {{ formatarMoeda(real.acumulado.atual) }}
            </p>

            <div
                class="mt-4 flex flex-wrap items-baseline justify-between gap-x-3 gap-y-0.5 rounded-xl bg-black/15 px-3 py-2"
            >
                <span class="text-sm text-saldo-foreground/75">
                    Saldo final
                    <span class="text-saldo-foreground/60">· fim do mês</span>
                </span>
                <span class="ml-auto text-right tabular-nums">
                    <span class="text-xl font-semibold">
                        <CalculoDoValor v-bind="calculos.final" discreto>{{
                            formatarMoeda(saldos.acumulado.estimado)
                        }}</CalculoDoValor>
                    </span>
                    <span
                        v-if="real"
                        class="block text-xs text-saldo-foreground/75"
                    >
                        Real {{ formatarMoeda(real.acumulado.estimado) }}
                    </span>
                </span>
            </div>
        </div>

        <DetalhesDoCard
            :class="{
                'opacity-50 transition-opacity delay-150 duration-[180ms] motion-reduce:duration-0':
                    carregando,
            }"
        >
            <!-- From the realized balance to the final one: the track (full mode only, RN-175)
                 runs from now (filled) to the end of the month (hollow); dashed parts are what is
                 still to receive and to pay (RN-169). -->
            <div class="border-t border-saldo-foreground/15 pt-3 text-sm">
                <div v-if="!simples" class="mb-3" aria-hidden="true">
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
                                class="h-0 border-t-2 border-dashed border-emerald-200"
                                :style="{ width: largura(saldos.aReceber) }"
                            />
                            <span
                                v-if="saldos.aPagar > 0"
                                class="h-0 border-t-2 border-dashed border-red-200"
                                :style="{ width: largura(saldos.aPagar) }"
                            />
                        </span>
                        <span
                            class="size-3 shrink-0 rounded-full border-2 border-saldo-foreground"
                        />
                    </div>
                    <div
                        class="mt-1 flex justify-between text-xs text-saldo-foreground/75"
                    >
                        <span>Realizado</span>
                        <span>Final</span>
                    </div>
                </div>
                <dl
                    class="grid grid-cols-[minmax(0,1fr)_auto] items-baseline gap-x-3 gap-y-1 tabular-nums"
                >
                    <dt class="text-saldo-foreground/75">A receber</dt>
                    <dd class="text-right font-medium text-emerald-200">
                        <CalculoDoValor v-bind="calculos.aReceber" discreto
                            >+
                            {{ formatarMoeda(saldos.aReceber) }}</CalculoDoValor
                        >
                    </dd>
                    <dt class="text-saldo-foreground/75">A pagar</dt>
                    <dd class="text-right font-medium text-red-200">
                        <CalculoDoValor v-bind="calculos.aPagar" discreto
                            >−
                            {{ formatarMoeda(saldos.aPagar) }}</CalculoDoValor
                        >
                    </dd>
                </dl>
            </div>

            <!-- The month on its own: result, income, expenses; the simple mode has no
                 "Movimentação do mês" (RN-344). Pending shares from earlier months only in the
                 current month (RN-349, DEC-110; the server sends null in other months). -->
            <dl
                class="mt-3 grid grid-cols-[minmax(0,1fr)_auto] items-baseline gap-x-3 gap-y-1 border-t border-saldo-foreground/15 pt-3 text-sm tabular-nums"
            >
                <dt class="font-medium">Do mês</dt>
                <dd class="text-right font-semibold">
                    <CalculoDoValor v-bind="calculos.resultado" discreto>{{
                        formatarMoeda(saldos.mes.estimado)
                    }}</CalculoDoValor>
                    <span
                        v-if="real"
                        class="block text-xs font-normal text-saldo-foreground/75"
                    >
                        Real {{ formatarMoeda(real.mes.estimado) }}
                    </span>
                </dd>
                <dt class="text-saldo-foreground/75">Receitas</dt>
                <dd class="text-right font-medium text-emerald-200">
                    <CalculoDoValor v-bind="calculos.receitas" discreto>{{
                        formatarMoeda(saldos.receitas)
                    }}</CalculoDoValor>
                </dd>
                <dt class="text-saldo-foreground/75">Despesas</dt>
                <dd class="text-right font-medium text-red-200">
                    <CalculoDoValor v-bind="calculos.despesas" discreto>{{
                        formatarMoeda(saldos.despesas)
                    }}</CalculoDoValor>
                </dd>
                <template v-if="!simples">
                    <dt class="text-saldo-foreground/75">
                        Movimentação do mês
                    </dt>
                    <dd class="text-right font-medium">
                        <CalculoDoValor
                            v-bind="calculos.movimentacao"
                            discreto
                            >{{
                                formatarMoeda(saldos.mes.atual)
                            }}</CalculoDoValor
                        >
                    </dd>
                </template>
                <template v-if="temPendentesAnteriores">
                    <dt class="text-saldo-foreground/75">
                        Pendentes anteriores
                    </dt>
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
                            formatarMoeda(
                                saldos.mes.estimado + pendentesAnteriores,
                            )
                        }}</CalculoDoValor>
                    </dd>
                </template>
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
