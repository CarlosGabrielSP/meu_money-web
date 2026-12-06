<script setup lang="ts">
import type { ModoImagem } from '@/components/carteiras/aparencia';
import { Head, router } from '@inertiajs/vue3';
import { Minus, Plus, X } from '@lucide/vue';
import { computed, ref } from 'vue';
import BotaoPrivacidade from '@/components/BotaoPrivacidade.vue';
import CampoSelecao from '@/components/CampoSelecao.vue';
import CardFatura from '@/components/cartoes/CardFatura.vue';
import CardSaldos from '@/components/inicio/CardSaldos.vue';
import NavegacaoMes from '@/components/NavegacaoMes.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useModoSimples } from '@/composables/useModoSimples';
import { centavosDe, formatarMoeda, mascararValor } from '@/lib/dinheiro';
import { simulacoes } from '@/routes';
import type { FaturaDoMes, SaldosInicio, VisaoSaldos } from '@/types';

/** Positive is a simulated income ("Somar"), negative a simulated expense ("Subtrair") (RN-350). */
type Operacao = { id: number; valor: number };

const props = defineProps<{
    carteiraId: number | null;
    /** Card skin of the simulated wallet, only for its owner (RN-398). */
    skin: string | null;
    /** Card background image of the simulated wallet, only for its owner, and how it sits (RN-399). */
    imagem: string | null;
    imagemModo: ModoImagem | null;
    mes: string;
    carteiras: { id: number; nome: string; tipo: string; cor: string }[];
    cartao: { nome: string; autorDoEspelho: string | null } | null;
    saldos: SaldosInicio | null;
    fatura: FaturaDoMes | null;
    hoje: string;
}>();

const modoSimples = useModoSimples();
const valor = ref('');
const operacoes = ref<Operacao[]>([]);
const carregando = ref(false);
/** "Do mês" is the default view in both modes (RN-391). */
const visaoSaldos = ref<VisaoSaldos>('mes');
let proximaOperacao = 1;

const valorEmCentavos = computed(() => centavosDe(valor.value));
const receitasSimuladas = computed(() =>
    operacoes.value.reduce(
        (total, operacao) => total + Math.max(operacao.valor, 0),
        0,
    ),
);
const despesasSimuladas = computed(() =>
    operacoes.value.reduce(
        (total, operacao) => total + Math.max(-operacao.valor, 0),
        0,
    ),
);
const ajuste = computed(
    () => receitasSimuladas.value - despesasSimuladas.value,
);
const simulando = computed(() => operacoes.value.length > 0);
/** The simulated wallet or card color, for the card (RN-397). */
const corDaCarteira = computed(
    () =>
        props.carteiras.find((carteira) => carteira.id === props.carteiraId)
            ?.cor ?? null,
);
const disponivel = computed(
    () => props.saldos !== null || props.fatura !== null,
);
const opcoes = computed(() =>
    props.carteiras.map((carteira) => ({
        valor: carteira.id,
        rotulo: carteira.nome,
    })),
);

/**
 * A common wallet takes each operation as an executed entry of the shown month: it moves both
 * accumulated balances, the month results and the month totals; pending amounts stay (RN-350).
 */
const saldosSimulados = computed<SaldosInicio | null>(() => {
    const saldos = props.saldos;

    if (saldos === null) {
        return null;
    }

    return {
        ...saldos,
        acumulado: {
            estimado: saldos.acumulado.estimado + ajuste.value,
            atual: saldos.acumulado.atual + ajuste.value,
        },
        mes: {
            estimado: saldos.mes.estimado + ajuste.value,
            atual: saldos.mes.atual + ajuste.value,
        },
        receitas: saldos.receitas + receitasSimuladas.value,
        despesas: saldos.despesas + despesasSimuladas.value,
    };
});

/**
 * A card takes each operation as an item of the shown invoice: an income lowers the total and
 * what is to pay, a purchase raises them; payments and the previous balance stay (RN-350).
 */
const faturaSimulada = computed<FaturaDoMes | null>(() => {
    const fatura = props.fatura;

    if (fatura === null) {
        return null;
    }

    return {
        ...fatura,
        compras: fatura.compras + despesasSimuladas.value,
        receitas: fatura.receitas + receitasSimuladas.value,
        aPagar: fatura.aPagar - ajuste.value,
    };
});

/**
 * Reloads the base of another wallet or month; the operations stay and apply to the new base
 * (RN-342, RN-346). The month stays on a wallet or card change, as on Início (RN-350).
 */
function navegar(mudancas: { carteira?: number; mes?: string }): void {
    router.get(
        simulacoes.url(),
        { carteira: props.carteiraId, mes: props.mes, ...mudancas },
        {
            preserveState: true,
            preserveScroll: true,
            onStart: () => {
                carregando.value = true;
            },
            onFinish: () => {
                carregando.value = false;
            },
        },
    );
}

function trocarCarteira(id: number | null): void {
    if (id !== null && id !== props.carteiraId) {
        navegar({ carteira: id });
    }
}

function adicionarOperacao(sinal: 1 | -1): void {
    if (valorEmCentavos.value <= 0 || !disponivel.value) {
        return;
    }

    operacoes.value.push({
        id: proximaOperacao++,
        valor: sinal * valorEmCentavos.value,
    });
    valor.value = '';
}

function removerOperacao(id: number): void {
    operacoes.value = operacoes.value.filter((operacao) => operacao.id !== id);
}
</script>

<template>
    <Head title="Simulador" />

    <div class="mx-auto grid w-full max-w-5xl gap-4 p-4 md:gap-6 md:p-6">
        <header class="flex items-center justify-between gap-3">
            <h1 class="font-display text-2xl font-semibold tracking-tight">
                Simulador
            </h1>
            <BotaoPrivacidade />
        </header>

        <p
            v-if="!disponivel"
            class="rounded-2xl border border-dashed p-6 text-sm text-muted-foreground"
        >
            Nenhuma carteira está disponível para simular.
        </p>

        <template v-else>
            <div class="grid gap-2 sm:max-w-xs">
                <Label for="carteira-simulacao">Carteira</Label>
                <CampoSelecao
                    id="carteira-simulacao"
                    :model-value="carteiraId"
                    :opcoes="opcoes"
                    :disabled="carregando"
                    @update:model-value="trocarCarteira"
                />
            </div>

            <NavegacaoMes
                :mes="mes"
                :disabled="carregando"
                @navegar="(novo) => navegar({ mes: novo })"
            />

            <!-- The Início card with the simulated values and the real highlight under it (RN-350). -->
            <div :aria-busy="carregando" aria-live="polite">
                <CardFatura
                    v-if="faturaSimulada && fatura && cartao && carteiraId"
                    :cartao-id="carteiraId"
                    :cartao-nome="cartao.nome"
                    :autor-do-espelho="cartao.autorDoEspelho"
                    :cor="corDaCarteira"
                    :skin="skin"
                    :imagem="imagem"
                    :modo-imagem="imagemModo"
                    :fatura="faturaSimulada"
                    :hoje="hoje"
                    :simples="modoSimples"
                    :real="simulando ? fatura : null"
                    :simuladas="
                        simulando
                            ? {
                                  receitas: receitasSimuladas,
                                  despesas: despesasSimuladas,
                              }
                            : null
                    "
                    somente-leitura
                    :mes-desabilitado="carregando"
                    @navegar="(novo) => navegar({ mes: novo })"
                />
                <CardSaldos
                    v-else-if="saldosSimulados"
                    v-model="visaoSaldos"
                    :cor="corDaCarteira"
                    :skin="skin"
                    :imagem="imagem"
                    :modo-imagem="imagemModo"
                    :saldos="saldosSimulados"
                    :simples="modoSimples"
                    :mes="mes"
                    :mes-desabilitado="carregando"
                    @navegar="(novo) => navegar({ mes: novo })"
                    :real="simulando ? saldos : null"
                    :simuladas="
                        simulando
                            ? {
                                  receitas: receitasSimuladas,
                                  despesas: despesasSimuladas,
                              }
                            : null
                    "
                />
            </div>

            <div
                class="grid items-start gap-4 md:grid-cols-[minmax(0,1fr)_minmax(0,1.3fr)]"
            >
                <section class="grid gap-3 rounded-2xl border bg-card p-4">
                    <form
                        class="grid gap-3"
                        @submit.prevent="adicionarOperacao(1)"
                    >
                        <div class="grid gap-2">
                            <Label for="valor-simulacao">Valor (R$)</Label>
                            <Input
                                id="valor-simulacao"
                                :model-value="valor"
                                inputmode="numeric"
                                autocomplete="off"
                                placeholder="0,00"
                                @update:model-value="
                                    valor = mascararValor(String($event))
                                "
                            />
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <Button
                                type="submit"
                                :disabled="valorEmCentavos <= 0"
                            >
                                <Plus aria-hidden="true" /> Somar
                            </Button>
                            <Button
                                type="button"
                                variant="outline"
                                :disabled="valorEmCentavos <= 0"
                                @click="adicionarOperacao(-1)"
                            >
                                <Minus aria-hidden="true" /> Subtrair
                            </Button>
                        </div>
                    </form>
                </section>

                <section class="grid gap-3 rounded-2xl border bg-card p-4">
                    <header
                        class="flex flex-wrap items-center justify-between gap-2"
                    >
                        <h2 class="text-base font-semibold">Operações</h2>
                        <Button
                            v-if="operacoes.length > 0"
                            type="button"
                            variant="ghost"
                            size="sm"
                            @click="operacoes = []"
                        >
                            Limpar operações
                        </Button>
                    </header>
                    <p
                        v-if="operacoes.length === 0"
                        class="text-sm text-muted-foreground"
                    >
                        Digite um valor para somar ou subtrair.
                    </p>
                    <ol v-else class="divide-y rounded-xl border">
                        <li
                            v-for="(operacao, indice) in operacoes"
                            :key="operacao.id"
                            class="flex items-center justify-between gap-2 px-3 py-1.5 text-sm"
                        >
                            <span class="text-muted-foreground">
                                {{ operacao.valor > 0 ? 'Receita' : 'Despesa' }}
                            </span>
                            <span class="ml-auto font-medium tabular-nums">
                                {{ formatarMoeda(operacao.valor) }}
                            </span>
                            <Button
                                type="button"
                                variant="ghost"
                                size="icon"
                                :aria-label="'Remover operação ' + (indice + 1)"
                                @click="removerOperacao(operacao.id)"
                            >
                                <X aria-hidden="true" />
                            </Button>
                        </li>
                    </ol>
                </section>
            </div>
        </template>
    </div>
</template>
