<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Banknote, Pencil } from '@lucide/vue';
import { computed, ref } from 'vue';
import { fundoDoCard } from '@/components/carteiras/aparencia';
import type { ModoImagem } from '@/components/carteiras/aparencia';
import DatasFaturaDialog from '@/components/cartoes/DatasFaturaDialog.vue';
import PagarFaturaPainel from '@/components/cartoes/PagarFaturaPainel.vue';
import CalculoDoValor from '@/components/CalculoDoValor.vue';
import DetalhesDoCard from '@/components/inicio/DetalhesDoCard.vue';
import MesDoCard from '@/components/inicio/MesDoCard.vue';
import SeletorMesCard from '@/components/inicio/SeletorMesCard.vue';
import { Button } from '@/components/ui/button';
import { calculosDaFatura } from '@/lib/calculos';
import type { Simuladas } from '@/lib/calculos';
import { diaEMes, mesPorExtenso } from '@/lib/datas';
import { formatarMoeda } from '@/lib/dinheiro';
import { index as carteirasIndex } from '@/routes/carteiras';
import type { FaturaDoMes } from '@/types';

const props = defineProps<{
    cartaoId: number;
    cartaoNome: string;
    autorDoEspelho: string | null;
    fatura: FaturaDoMes;
    hoje: string;
    simples: boolean;
    /** A member of the card pays only an invoice already stored (RN-316, RN-333). */
    membro?: boolean;
    /** Real invoice under the total, when the Simulador has operations (RN-350). */
    real?: FaturaDoMes | null;
    /** The Simulador never writes: no "Pagar" and no date editing (RN-350). */
    somenteLeitura?: boolean;
    /** Simulador operations, as lines of the calculations (RN-359). */
    simuladas?: Simuladas | null;
    /** Blocks the month picker and arrows while the page loads (RN-390). */
    mesDesabilitado?: boolean;
    /**
     * A visit to another month or wallet is loading: everything under the header dims after 150 ms
     * and comes back at once when the new values arrive (RN-403).
     */
    carregando?: boolean;
    /** Wallet color: the card takes it as a gradient (RN-397). */
    cor?: string | null;
    /** Card skin over the wallet color; never for a delegated wallet (RN-398). */
    skin?: string | null;
    /** Background image in place of the skin; never for a delegated wallet (RN-399). */
    imagem?: string | null;
    modoImagem?: ModoImagem | null;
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

/** Description and calculation of each value, opened by a click (RN-359, DEC-119). */
const calculos = computed(() =>
    calculosDaFatura(props.fatura, props.simuladas ?? null),
);

const pagando = ref(false);
const editandoDatas = ref(false);

const estados = {
    aberta: { rotulo: 'Aberta', classe: 'bg-emerald-200 text-emerald-950' },
    fechada: { rotulo: 'Fechada', classe: 'bg-amber-200 text-amber-950' },
    futura: { rotulo: 'Futura', classe: 'bg-slate-200 text-slate-950' },
};

const compras = computed(
    () => props.fatura.compras + props.fatura.comprasContatos,
);
const receitas = computed(
    () => props.fatura.receitas + props.fatura.receitasContatos,
);
const totalDaFatura = computed(() => compras.value - receitas.value);
const totalReal = computed(() =>
    props.real
        ? props.real.compras +
          props.real.comprasContatos -
          props.real.receitas -
          props.real.receitasContatos
        : 0,
);

/** Balance of this cycle with the existing payment allocations (RN-343). */
const saldoSoDestaFatura = computed(
    () => props.fatura.aPagar - props.fatura.saldoAnterior,
);

/** The card owner edits it in Carteiras; not a member of a delegated card, nor the Simulador. */
const podeEditar = computed(() => !props.membro && !props.somenteLeitura);

/** A negative "to pay" is a credit (nota 07). */
const credito = computed(() => props.fatura.aPagar < 0);
</script>

<template>
    <!-- Invoice card of the card screen (RN-198, RN-223), in place of the balances card. Purchases and
         income are the invoice totals, with the contacts' parts (RN-239, CA-183.1). -->
    <section
        class="rounded-3xl bg-saldo p-5 text-saldo-foreground shadow-sm md:p-6 dark:border dark:border-saldo-borda"
        :style="fundo.estilo"
        aria-label="Fatura"
        :aria-busy="carregando || undefined"
        :class="[
            fundo.classes,
            {
                '*:not-first:opacity-50 *:not-first:transition-opacity *:not-first:delay-150 *:not-first:duration-[180ms] motion-reduce:*:not-first:duration-0':
                    carregando,
            },
        ]"
        data-tutorial="saldos"
    >
        <!-- Only the month on top, so it never shares a line with anything else; "Pagar" sits by
             the total and the state by its label. -->
        <div class="flex items-center">
            <!-- The invoice name opens the month picker (RN-390); the full mode adds the arrows. -->
            <SeletorMesCard
                v-if="simples"
                :disabled="mesDesabilitado"
                :mes="fatura.competencia"
                alinhar="start"
                class="-ml-2 text-sm"
                data-tutorial="mes"
                @navegar="emit('navegar', $event)"
            >
                Fatura de {{ mesPorExtenso(fatura.competencia, false) }}
            </SeletorMesCard>
            <MesDoCard
                v-else
                :disabled="mesDesabilitado"
                :mes="fatura.competencia"
                class="-ml-2 text-sm"
                data-tutorial="mes"
                @navegar="emit('navegar', $event)"
            >
                Fatura de {{ mesPorExtenso(fatura.competencia, false) }}
            </MesDoCard>
        </div>
        <!-- The contact's mirror names the card and its author (RN-246, nota 07). -->
        <p v-if="autorDoEspelho" class="mt-1 text-sm font-medium">
            {{ cartaoNome }}
            <span class="font-normal text-saldo-foreground/75"
                >de {{ autorDoEspelho }}</span
            >
        </p>
        <p
            class="mt-3 flex items-center gap-2 text-sm text-saldo-foreground/75"
        >
            Total da fatura
            <span
                v-if="!simples"
                class="rounded-full px-2.5 py-0.5 text-xs font-semibold"
                :class="estados[fatura.estado].classe"
            >
                {{ estados[fatura.estado].rotulo }}
            </span>
        </p>
        <div
            class="mt-1 flex flex-wrap items-center justify-between gap-x-3 gap-y-2"
        >
            <p
                class="font-display text-[2.5rem] leading-none font-semibold tracking-tight tabular-nums md:text-5xl"
            >
                <CalculoDoValor v-bind="calculos.total">{{
                    formatarMoeda(totalDaFatura)
                }}</CalculoDoValor>
            </p>
            <Button
                v-if="
                    !somenteLeitura &&
                    fatura.aPagar > 0 &&
                    !(membro && fatura.id === null)
                "
                class="group ml-auto h-11 rounded-full bg-saldo-foreground px-5 font-semibold text-saldo shadow-lg shadow-black/30 duration-200 ease-out hover:-translate-y-0.5 hover:bg-saldo-foreground hover:shadow-xl hover:shadow-black/40 focus-visible:ring-2 focus-visible:ring-saldo-foreground focus-visible:ring-offset-2 focus-visible:ring-offset-saldo active:translate-y-0 active:shadow-md motion-reduce:hover:translate-y-0"
                :disabled="carregando"
                data-test="pagar-fatura"
                @click="pagando = true"
            >
                <!-- Raised "Pagar" (RN-460): lifts with a deeper shadow on hover while the note swings
                     once; with reduced motion only the shadow changes. -->
                <Banknote
                    class="size-5 group-hover:animate-[balancar_0.6s_ease-in-out_1] motion-reduce:group-hover:animate-none"
                    aria-hidden="true"
                />
                Pagar
            </Button>
        </div>
        <p
            v-if="real"
            class="mt-1 text-sm text-saldo-foreground/75 tabular-nums"
        >
            Real {{ formatarMoeda(totalReal) }}
        </p>

        <p class="mt-4 flex items-center gap-2 text-sm">
            <template v-if="!simples">
                Fecha {{ diaEMes(fatura.fechamento) }} ·
            </template>
            Vence {{ diaEMes(fatura.vencimento) }}
            <Button
                v-if="!simples && fatura.editavel && !somenteLeitura"
                variant="ghost"
                size="icon"
                class="size-8 text-saldo-foreground hover:bg-saldo-foreground/10 hover:text-saldo-foreground"
                aria-label="Editar datas da fatura"
                @click="editandoDatas = true"
            >
                <Pencil class="size-4" />
            </Button>
        </p>

        <template v-if="!simples">
            <p class="text-sm text-saldo-foreground/75">
                Compras de {{ diaEMes(fatura.inicio) }} a
                {{ diaEMes(fatura.fechamento) }}
            </p>
        </template>

        <!-- The cycle figures and what is owed with the earlier invoices fold behind "Mais
             detalhes"; so does the way to edit the card. -->
        <DetalhesDoCard>
            <dl
                v-if="!simples"
                class="mb-3 grid grid-cols-2 gap-3 border-t border-saldo-foreground/15 pt-3 text-sm sm:grid-cols-4"
            >
                <div class="grid gap-0.5">
                    <dt class="text-saldo-foreground/75">Saldo anterior</dt>
                    <dd class="font-medium tabular-nums">
                        <CalculoDoValor
                            v-bind="calculos.saldoAnterior"
                            discreto
                            >{{
                                formatarMoeda(fatura.saldoAnterior)
                            }}</CalculoDoValor
                        >
                    </dd>
                </div>
                <div class="grid gap-0.5">
                    <dt class="text-saldo-foreground/75">Pagamento</dt>
                    <dd class="font-medium tabular-nums">
                        <CalculoDoValor v-bind="calculos.pagamentos" discreto>{{
                            formatarMoeda(fatura.pagamentos)
                        }}</CalculoDoValor>
                    </dd>
                </div>
                <div class="grid gap-0.5">
                    <dt class="text-saldo-foreground/75">Compras</dt>
                    <dd class="font-medium text-red-200 tabular-nums">
                        <CalculoDoValor v-bind="calculos.compras" discreto>{{
                            formatarMoeda(compras)
                        }}</CalculoDoValor>
                    </dd>
                </div>
                <div class="grid gap-0.5">
                    <dt class="text-saldo-foreground/75">Reembolsos</dt>
                    <dd class="font-medium text-emerald-200 tabular-nums">
                        <CalculoDoValor v-bind="calculos.receitas" discreto>{{
                            formatarMoeda(receitas)
                        }}</CalculoDoValor>
                    </dd>
                </div>
            </dl>
            <dl
                class="grid grid-cols-[minmax(0,1fr)_auto] items-baseline gap-x-3 gap-y-1 border-t border-saldo-foreground/15 pt-3 text-sm"
            >
                <dt class="text-saldo-foreground/75">
                    {{ credito ? 'Crédito acumulado' : 'A pagar acumulado' }}
                </dt>
                <dd class="text-right font-semibold tabular-nums">
                    <CalculoDoValor v-bind="calculos.aPagar" discreto>{{
                        formatarMoeda(Math.abs(fatura.aPagar))
                    }}</CalculoDoValor>
                </dd>
                <dt class="text-saldo-foreground/75">
                    Só esta fatura · sem saldo anterior
                </dt>
                <dd class="text-right font-semibold tabular-nums">
                    <CalculoDoValor v-bind="calculos.soEsta" discreto>{{
                        formatarMoeda(saldoSoDestaFatura)
                    }}</CalculoDoValor>
                </dd>
            </dl>
            <div v-if="podeEditar" class="mt-2 flex justify-end">
                <Link
                    :href="carteirasIndex({ query: { editar: cartaoId } })"
                    class="-mr-2 inline-flex min-h-11 items-center gap-1.5 rounded-md px-2 text-sm font-medium hover:bg-saldo-foreground/10 focus-visible:ring-2 focus-visible:ring-current/60 focus-visible:outline-none"
                >
                    <Pencil class="size-4" aria-hidden="true" />
                    Editar cartão
                </Link>
            </div>
        </DetalhesDoCard>
    </section>

    <PagarFaturaPainel
        v-if="!somenteLeitura"
        v-model:open="pagando"
        :cartao-id="cartaoId"
        :cartao-nome="cartaoNome"
        :fatura="fatura"
        :hoje="hoje"
    />
    <DatasFaturaDialog
        v-if="fatura.editavel && !somenteLeitura"
        v-model:open="editandoDatas"
        :cartao-id="cartaoId"
        :fatura="fatura"
        :hoje="hoje"
    />
</template>
