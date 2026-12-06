<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import {
    useIntersectionObserver,
    useLocalStorage,
    useWindowScroll,
} from '@vueuse/core';
import { computed, ref, useTemplateRef, watch } from 'vue';
import BotaoPrivacidade from '@/components/BotaoPrivacidade.vue';
import CarteiraIcone from '@/components/carteiras/CarteiraIcone.vue';
import Heading from '@/components/Heading.vue';
import CartoesCarteira from '@/components/inicio/CartoesCarteira.vue';
import AlternarOpcoes from '@/components/relatorio/AlternarOpcoes.vue';
import BlocoRelatorio from '@/components/relatorio/BlocoRelatorio.vue';
import CompromissosSeries from '@/components/relatorio/CompromissosSeries.vue';
import DespesasPorCategoria from '@/components/relatorio/DespesasPorCategoria.vue';
import type { GraficoCategorias } from '@/components/relatorio/DespesasPorCategoria.vue';
import DespesasPorTipo from '@/components/relatorio/DespesasPorTipo.vue';
import OQueOlharPrimeiro from '@/components/relatorio/OQueOlharPrimeiro.vue';
import MaioresLancamentos from '@/components/relatorio/MaioresLancamentos.vue';
import OrigemDaVariacao from '@/components/relatorio/OrigemDaVariacao.vue';
import GraficoEvolucao from '@/components/relatorio/GraficoEvolucao.vue';
import PrevisaoMeses from '@/components/relatorio/PrevisaoMeses.vue';
import RateioPeriodo from '@/components/relatorio/RateioPeriodo.vue';
import ResumoRelatorio from '@/components/relatorio/ResumoRelatorio.vue';
import SecaoRelatorio from '@/components/relatorio/SecaoRelatorio.vue';
import { useModoSimples } from '@/composables/useModoSimples';
import { mesPorExtenso } from '@/lib/datas';
import { oQueOlharPrimeiro } from '@/lib/oQueOlharPrimeiro';
import { relatorio } from '@/routes';
import type {
    CarteiraResumo,
    CompromissosRelatorio,
    DespesaTipo,
    DespesasCategoria,
    MaioresLancamentos as Maiores,
    MesEvolucao,
    OrigemDaVariacao as Origem,
    ParcelasDoProximoMes,
    PeriodoRelatorio,
    PrevisaoRelatorio,
    VisaoRelatorio,
    RateioRelatorio,
    ResumoRelatorio as Resumo,
    SaldoCarteira,
} from '@/types';

const props = defineProps<{
    carteira: CarteiraResumo;
    periodo: PeriodoRelatorio;
    /** Month result or accumulated balance (RN-252). */
    visao: VisaoRelatorio;
    intervalo: { inicio: string; fim: string };
    hoje: string;
    resumo: Resumo;
    despesasPorCategoria: DespesasCategoria;
    previsao: PrevisaoRelatorio;
    /** The blocks below are not sent in the simple mode (RN-188). */
    evolucao?: MesEvolucao[];
    despesasPorTipo?: DespesaTipo[];
    compromissos?: CompromissosRelatorio;
    carteiras?: SaldoCarteira[];
    /** Cards apart from the common wallets, with their debt (RN-227). */
    cartoes?: SaldoCarteira[];
    rateio?: RateioRelatorio;
    /** Ideas from the invoice report (RN-450 to RN-456). */
    origemDaVariacao?: Origem;
    parcelasDoProximoMes?: ParcelasDoProximoMes;
    maioresLancamentos?: Maiores;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Relatório', href: relatorio() }],
    },
});

const modoSimples = useModoSimples();

/** The filters are stuck once the spot right above them leaves the screen (RN-443). */
const sentinela = useTemplateRef<HTMLElement>('sentinela');
const filtrosPresos = ref(false);
useIntersectionObserver(sentinela, ([entrada]) => {
    filtrosPresos.value = entrada !== undefined && !entrada.isIntersecting;
});

const periodos: { valor: PeriodoRelatorio; rotulo: string; nome: string }[] = [
    { valor: 'mes', rotulo: 'Mês', nome: 'Este mês' },
    { valor: '3m', rotulo: '3 meses', nome: 'Últimos 3 meses' },
    { valor: '6m', rotulo: '6 meses', nome: 'Últimos 6 meses' },
    { valor: '12m', rotulo: '12 meses', nome: 'Últimos 12 meses' },
    { valor: 'ano', rotulo: 'Ano', nome: 'Este ano' },
];

/**
 * Months of the period in words: "novembro de 2026", "junho a novembro de 2026" or
 * "dezembro de 2025 a novembro de 2026".
 */
const rotuloPeriodo = computed(() => {
    const { inicio, fim } = props.intervalo;
    if (inicio === fim) {
        return mesPorExtenso(fim);
    }

    const comeco = mesPorExtenso(
        inicio,
        inicio.slice(0, 4) !== fim.slice(0, 4),
    );

    return `${comeco} a ${mesPorExtenso(fim)}`;
});

/** Number of months between the first and the last month of the period. */
const mesesDoPeriodo = computed(() => {
    const [anoInicio, mesInicio] = props.intervalo.inicio
        .split('-')
        .map(Number);
    const [anoFim, mesFim] = props.intervalo.fim.split('-').map(Number);

    return (anoFim - anoInicio) * 12 + (mesFim - mesInicio) + 1;
});

function navegar(mudancas: {
    carteira?: number;
    periodo?: string;
    visao?: VisaoRelatorio;
}): void {
    router.get(
        relatorio.url(),
        modoSimples.value
            ? {
                  periodo: mudancas.periodo ?? props.periodo,
                  visao: mudancas.visao ?? props.visao,
              }
            : {
                  carteira: props.carteira.id,
                  periodo: props.periodo,
                  visao: props.visao,
                  ...mudancas,
              },
        { preserveScroll: true },
    );
}

/**
 * Wallets of the rail, the same as on Início: the default first, the cards after the common wallets
 * (nota 07), each with its current balance or, on a card, its current debt.
 */
const carteirasDoTrilho = computed<CarteiraResumo[]>(() => [
    ...(props.carteiras ?? []).map(({ id, nome, cor, icone }) => ({
        id,
        nome,
        cor,
        icone,
        tipo: 'comum' as const,
    })),
    ...(props.cartoes ?? []).map(({ id, nome, cor, icone }) => ({
        id,
        nome,
        cor,
        icone,
        tipo: 'cartao' as const,
    })),
]);

const saldosDoTrilho = computed(() =>
    Object.fromEntries(
        [...(props.carteiras ?? []), ...(props.cartoes ?? [])].map((item) => [
            item.id,
            item.atual,
        ]),
    ),
);
/** Final balance of each chip, or a card's estimated debt, in a smaller line (RN-445). */
const saldosFinaisDoTrilho = computed(() =>
    Object.fromEntries(
        [...(props.carteiras ?? []), ...(props.cartoes ?? [])].map((item) => [
            item.id,
            item.estimado,
        ]),
    ),
);

const ehCartao = computed(() => props.carteira.tipo === 'cartao');

/** Sharing shows only when something was shared in the period (RN-446). */
const mostrarRateio = computed(
    () =>
        props.rateio !== undefined &&
        props.rateio.dividiu.lancamentos + props.rateio.recebeu.lancamentos > 0,
);

/** Last scroll position, to tell scrolling down from scrolling up (RN-444). */
const { y: rolagem } = useWindowScroll();
const trilhoRecolhido = ref(false);

/**
 * Folding the rail changes the page height, and the browser moves the scroll to make up for it. That
 * move is not the user's: scrolls are ignored while the rail folds, or the rail would open and fold
 * forever (RN-444).
 */
const DURACAO_DA_DOBRA = 350;
let ignorarAte = 0;

function dobrarTrilho(recolhido: boolean): void {
    if (trilhoRecolhido.value !== recolhido) {
        trilhoRecolhido.value = recolhido;
        ignorarAte = performance.now() + DURACAO_DA_DOBRA;
    }
}

watch(rolagem, (atual, anterior) => {
    if (performance.now() < ignorarAte) {
        return;
    }

    if (!filtrosPresos.value) {
        dobrarTrilho(false);
    } else if (atual > anterior + 4) {
        dobrarTrilho(true);
    } else if (atual < anterior - 4) {
        dobrarTrilho(false);
    }
});

const saldoAtual = computed(
    () => props.carteiras?.find((item) => item.id === props.carteira.id)?.atual,
);

const itensParaOlhar = computed(() =>
    oQueOlharPrimeiro({
        resumo: props.resumo,
        despesasPorCategoria: props.despesasPorCategoria,
        previsao: props.previsao,
        meses: mesesDoPeriodo.value,
        ehCartao: ehCartao.value,
        saldoAtual: saldoAtual.value,
        compromissos: props.compromissos,
        parcelasDoProximoMes: props.parcelasDoProximoMes,
        simples: modoSimples.value,
    }),
);

/** The bridge needs a previous period with expenses and some change (RN-451 item 5). */
const mostrarOrigem = computed(
    () =>
        props.origemDaVariacao !== undefined &&
        props.origemDaVariacao.anterior > 0 &&
        props.origemDaVariacao.atual !== props.origemDaVariacao.anterior,
);

/** A line chart needs a few months to show a trend; one month is already the summary. */
const mostrarEvolucao = computed(
    () => props.evolucao !== undefined && props.evolucao.length >= 3,
);

const visoes: { valor: VisaoRelatorio; rotulo: string }[] = [
    { valor: 'mes', rotulo: 'Por mês' },
    { valor: 'acumulado', rotulo: 'Acumulado' },
];

const graficos: { valor: GraficoCategorias; rotulo: string }[] = [
    { valor: 'barras', rotulo: 'Barras' },
    { valor: 'rosca', rotulo: 'Rosca' },
];

/** Chart of the categories, kept in the browser like the other view choices (RN-440). */
const graficoGuardado = useLocalStorage<string>(
    'meu-money:grafico-categorias',
    'rosca',
    // Read after mount, so the first render matches the server's (SSR).
    { initOnMounted: true, writeDefaults: false },
);

/** A stored value that is not one of the options falls back to the default (RN-440). */
const graficoCategorias = computed<GraficoCategorias>({
    get: () => (graficoGuardado.value === 'barras' ? 'barras' : 'rosca'),
    set: (valor) => {
        graficoGuardado.value = valor;
    },
});

/** The previous period has the same size: one month is "mês anterior". */
const comparacao = computed(() =>
    mesesDoPeriodo.value === 1 ? 'mês anterior' : 'período anterior',
);

const rotuloDespesas = computed(() =>
    ehCartao.value ? 'Compras' : 'Despesas',
);
</script>

<template>
    <Head title="Relatório" />

    <div class="flex w-full max-w-6xl flex-col gap-6 p-4">
        <div class="flex items-start justify-between gap-4">
            <Heading
                :nivel="1"
                title="Relatório"
                description="Para onde foi seu dinheiro e o que vem pela frente"
            />
            <BotaoPrivacidade />
        </div>

        <!-- Filters first: which wallet and which period. Everything below follows them. They stay
             at the top while the page scrolls, with a shadow once stuck (RN-443). -->
        <div ref="sentinela" aria-hidden="true" class="-mb-6 h-0" />
        <div
            class="sticky top-0 z-20 -mx-4 grid gap-3 bg-background/95 px-4 py-2 backdrop-blur transition-shadow motion-reduce:transition-none"
            :class="{ 'shadow-md': filtrosPresos }"
        >
            <!-- The same rail as on Início (RN-171, RN-427). The simple mode has only the period
                 selector (RN-188). -->
            <!-- While stuck, the rail folds when scrolling down and comes back when scrolling up; the
                 period stays (RN-444). -->
            <div
                v-if="!modoSimples && carteirasDoTrilho.length > 0"
                class="-mx-1.5 -my-1.5 grid transition-[grid-template-rows] duration-200 motion-reduce:transition-none"
                :class="trilhoRecolhido ? 'grid-rows-[0fr]' : 'grid-rows-[1fr]'"
                :inert="trilhoRecolhido"
            >
                <div class="min-h-0 overflow-hidden">
                    <!-- The negative margin is on the clipping box, so the ring of the chip keeps its
                         room on every side (RN-397). -->
                    <CartoesCarteira
                        class="min-w-0"
                        :carteiras="carteirasDoTrilho"
                        :delegadas="[]"
                        :atual="carteira.id"
                        :saldos="saldosDoTrilho"
                        :saldos-finais="saldosFinaisDoTrilho"
                        @escolher="navegar({ carteira: $event })"
                    />
                </div>
            </div>
            <div v-else class="flex min-w-0 items-center gap-2">
                <CarteiraIcone :cor="carteira.cor" :icone="carteira.icone" />
                <span class="truncate text-lg font-medium">{{
                    carteira.nome
                }}</span>
            </div>
            <div
                role="group"
                aria-label="Período"
                class="-mx-4 flex gap-1.5 overflow-x-auto px-4 pb-1 sm:mx-0 sm:px-0 sm:pb-0"
            >
                <button
                    v-for="opcao in periodos"
                    :key="opcao.valor"
                    type="button"
                    class="min-h-11 shrink-0 rounded-full border px-4 text-sm font-medium whitespace-nowrap transition-colors focus-visible:ring-2 focus-visible:ring-ring focus-visible:outline-none simples:text-base"
                    :class="
                        periodo === opcao.valor
                            ? 'border-primary bg-primary text-primary-foreground'
                            : 'bg-card text-muted-foreground hover:bg-accent hover:text-foreground'
                    "
                    :aria-pressed="periodo === opcao.valor"
                    :aria-label="opcao.nome"
                    @click="
                        periodo !== opcao.valor &&
                        navegar({ periodo: opcao.valor })
                    "
                >
                    {{ opcao.rotulo }}
                </button>
            </div>
        </div>

        <ResumoRelatorio
            :resumo="resumo"
            :rotulo-periodo="rotuloPeriodo"
            :simples="modoSimples"
            :sem-taxa="ehCartao"
            :rotulo-despesas="rotuloDespesas"
            :comparacao="comparacao"
        />

        <SecaoRelatorio
            v-if="itensParaOlhar.length > 0"
            titulo="O que olhar primeiro"
        >
            <OQueOlharPrimeiro :itens-para-olhar="itensParaOlhar" />
        </SecaoRelatorio>

        <!-- The period is already in the summary title; the section does not repeat it (RN-446). -->
        <SecaoRelatorio titulo="Para onde foi o dinheiro">
            <!-- Two columns only when the full mode sends the blocks of the side (RN-428 item 7). -->
            <div
                class="grid items-start gap-4"
                :class="{
                    'lg:grid-cols-2':
                        despesasPorTipo || mostrarRateio || mostrarOrigem,
                }"
            >
                <BlocoRelatorio :titulo="`${rotuloDespesas} por categoria`">
                    <!-- Bars or donut, kept in the browser (RN-440); the simple mode has only the list. -->
                    <template
                        v-if="
                            !modoSimples &&
                            despesasPorCategoria.ranking.length > 0
                        "
                        #acao
                    >
                        <AlternarOpcoes
                            :valor="graficoCategorias"
                            :opcoes="graficos"
                            rotulo="Gráfico"
                            @mudar="(valor) => (graficoCategorias = valor)"
                        />
                    </template>
                    <p
                        v-if="despesasPorCategoria.ranking.length === 0"
                        class="text-sm text-muted-foreground"
                    >
                        Nenhuma {{ ehCartao ? 'compra' : 'despesa' }} em
                        {{ rotuloPeriodo }}.
                    </p>
                    <DespesasPorCategoria
                        v-else
                        :despesas="despesasPorCategoria"
                        :simples="modoSimples"
                        :grafico="modoSimples ? 'barras' : graficoCategorias"
                        :comparacao="comparacao"
                    />
                </BlocoRelatorio>

                <div class="grid content-start gap-4">
                    <BlocoRelatorio
                        v-if="despesasPorTipo"
                        titulo="Fixas ou do dia a dia"
                        ajuda="Parceladas e recorrentes se repetem todo mês; à vista são os gastos do dia a dia."
                    >
                        <DespesasPorTipo :tipos="despesasPorTipo" />
                    </BlocoRelatorio>
                    <BlocoRelatorio
                        v-if="rateio && mostrarRateio"
                        titulo="Divisões com contatos"
                    >
                        <RateioPeriodo :rateio="rateio" />
                    </BlocoRelatorio>
                    <BlocoRelatorio
                        v-if="origemDaVariacao && mostrarOrigem"
                        titulo="De onde veio a variação"
                        :ajuda="`Do ${comparacao} para este: parcelas que terminaram e que começaram, recorrentes e gastos à vista.`"
                    >
                        <OrigemDaVariacao
                            :origem="origemDaVariacao"
                            :comparacao="comparacao"
                            :eh-cartao="ehCartao"
                            :rotulo-atual="
                                mesesDoPeriodo === 1
                                    ? 'Este mês'
                                    : 'Este período'
                            "
                        />
                    </BlocoRelatorio>
                    <BlocoRelatorio
                        v-if="
                            maioresLancamentos &&
                            maioresLancamentos.itens.length > 0
                        "
                        :titulo="`Maiores ${rotuloDespesas.toLowerCase()}`"
                    >
                        <MaioresLancamentos
                            :maiores="maioresLancamentos"
                            :rotulo-despesas="rotuloDespesas.toLowerCase()"
                        />
                    </BlocoRelatorio>
                </div>
            </div>

            <!-- The evolution closes the section, in full width (RN-447). -->
            <BlocoRelatorio
                v-if="mostrarEvolucao && evolucao"
                :titulo="ehCartao ? 'Evolução dos gastos' : 'Evolução'"
                :ajuda="
                    ehCartao
                        ? 'Barras: compras de cada mês, pelo vencimento da fatura; reembolsos não entram. Linha: valor pago nas faturas do cartão em cada mês.'
                        : `Barras: receitas e despesas de cada mês. Linha: ${
                              visao === 'mes'
                                  ? 'resultado do mês, receitas menos despesas'
                                  : 'saldo no fim de cada mês'
                          }.`
                "
            >
                <!-- A card's line is the paid amount, which has no view (RN-438). -->
                <template v-if="!ehCartao" #acao>
                    <AlternarOpcoes
                        :valor="visao"
                        :opcoes="visoes"
                        rotulo="Mostrar valores"
                        @mudar="(valor) => navegar({ visao: valor })"
                    />
                </template>
                <GraficoEvolucao
                    :meses="evolucao"
                    :rotulo-despesas="rotuloDespesas"
                    :visao="visao"
                    :so-gastos="ehCartao"
                    :linha="ehCartao ? 'pago' : 'visao'"
                    :rotulo-linha="
                        ehCartao
                            ? 'Valor pago no mês'
                            : visao === 'mes'
                              ? 'Resultado do mês'
                              : 'Saldo no fim do mês'
                    "
                />
            </BlocoRelatorio>
        </SecaoRelatorio>

        <SecaoRelatorio
            titulo="Próximos meses"
            alcance="A partir de hoje, só com o que já está lançado"
        >
            <div
                class="grid items-start gap-4"
                :class="{ 'lg:grid-cols-2': compromissos }"
            >
                <BlocoRelatorio
                    :titulo="ehCartao ? 'Previsão dos gastos' : 'Previsão'"
                    :ajuda="`${
                        visao === 'mes'
                            ? ehCartao
                                ? 'Compras de cada um dos próximos meses, sem os reembolsos'
                                : 'Resultado de cada um dos próximos meses'
                            : ehCartao
                              ? 'Dívida do cartão no fim de cada um dos próximos meses'
                              : 'Saldo no fim de cada um dos próximos meses'
                    }, calculado só com os lançamentos já feitos. O que ainda não foi lançado não entra.`"
                >
                    <template #acao>
                        <AlternarOpcoes
                            :valor="visao"
                            :opcoes="visoes"
                            rotulo="Mostrar valores"
                            @mudar="(valor) => navegar({ visao: valor })"
                        />
                    </template>
                    <!-- The Evolução chart over the forecast months, as many as the period (RN-439,
                         RN-441). -->
                    <GraficoEvolucao
                        v-if="!modoSimples && previsao.grafico.length > 0"
                        :meses="previsao.grafico"
                        :rotulo-despesas="rotuloDespesas"
                        :visao="visao"
                        :so-gastos="ehCartao"
                        :linha="ehCartao ? 'nenhuma' : 'visao'"
                        :rotulo-linha="
                            visao === 'mes'
                                ? 'Resultado do mês'
                                : ehCartao
                                  ? 'Dívida do cartão no fim do mês'
                                  : 'Saldo no fim do mês'
                        "
                    />
                    <PrevisaoMeses
                        :previsao="previsao"
                        :simples="modoSimples"
                        :neutro="ehCartao"
                        :visao="visao"
                        :rotulo-despesas="rotuloDespesas"
                        :so-gastos="ehCartao"
                        :recolhida="!modoSimples && previsao.grafico.length > 0"
                    />
                </BlocoRelatorio>

                <BlocoRelatorio
                    v-if="compromissos"
                    titulo="Compromissos"
                    ajuda="Parcelas e despesas recorrentes que ainda vão vencer nesta carteira."
                >
                    <CompromissosSeries :compromissos="compromissos" />
                </BlocoRelatorio>
            </div>
        </SecaoRelatorio>
    </div>
</template>
