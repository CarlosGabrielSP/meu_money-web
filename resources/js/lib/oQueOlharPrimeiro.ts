import { deslocarMes, mesPorExtenso } from '@/lib/datas';
import { formatarMoeda } from '@/lib/dinheiro';
import { formatarPercentual } from '@/lib/relatorio';
import type {
    CompromissosRelatorio,
    DespesasCategoria,
    ParcelasDoProximoMes,
    PrevisaoRelatorio,
    ResumoRelatorio,
} from '@/types';

/** "bom" good news, "atencao" something to look at, "neutro" a plain fact. */
export type TomDoItem = 'bom' | 'atencao' | 'neutro';

export type ItemParaOlhar = {
    id: string;
    tom: TomDoItem;
    titulo: string;
    texto: string;
};

export type DadosParaOlhar = {
    resumo: ResumoRelatorio;
    despesasPorCategoria: DespesasCategoria;
    previsao: PrevisaoRelatorio;
    /** Number of months of the period, to turn totals into monthly averages. */
    meses: number;
    /** A card has no savings rate nor reserve; its forecast is debt (RN-227). */
    ehCartao: boolean;
    /** Realized balance of the wallet now (full mode only). */
    saldoAtual?: number;
    compromissos?: CompromissosRelatorio;
    /** Installments around the end of the period (full mode only, RN-450, RN-452). */
    parcelasDoProximoMes?: ParcelasDoProximoMes;
    /** The items of RN-450 to RN-456 are only in the full mode. */
    simples: boolean;
};

/** Savings rate considered healthy (50/30/20 budget: 20% or more saved). */
const TAXA_SAUDAVEL = 20;
const TAXA_MINIMA = 10;
/** A category that grew this much against the previous period is pointed out. */
const ALTA_RELEVANTE = 20;
/** Categories below this share of the expenses are too small to point out. */
const PESO_MINIMO = 5;
/** A category with this many shares a month is a frequent expense (RN-454). */
const FREQUENTE_POR_MES = 10;
/** A category this much in installments, in this many series, is everyday spending split (RN-455). */
const PARCELADO_RELEVANTE = 50;
const COMPRAS_PARCELADAS_MINIMAS = 3;

const ordemDoTom: Record<TomDoItem, number> = {
    atencao: 0,
    bom: 1,
    neutro: 2,
};

function vezes(numero: number): string {
    return new Intl.NumberFormat('pt-BR', { maximumFractionDigits: 1 }).format(
        numero,
    );
}

function taxaDePoupanca(dados: DadosParaOlhar): ItemParaOlhar | null {
    const { resumo } = dados;

    if (dados.ehCartao || resumo.receitas <= 0) {
        return null;
    }

    if (resumo.resultado < 0) {
        return {
            id: 'poupanca',
            tom: 'atencao',
            titulo: 'Gastou mais do que recebeu',
            texto: `As despesas passaram as receitas em ${formatarMoeda(-resumo.resultado)}.`,
        };
    }

    const taxa = resumo.taxaPoupanca ?? 0;

    // The rate itself is already in the summary; only a low one is worth pointing out (RN-445).
    if (taxa >= TAXA_MINIMA) {
        return null;
    }

    return {
        id: 'poupanca',
        tom: 'atencao',
        titulo: `Guardou só ${formatarPercentual(taxa)} do que recebeu`,
        texto: `A referência é guardar ${TAXA_SAUDAVEL}% ou mais. Sobraram ${formatarMoeda(resumo.resultado)}.`,
    };
}

/** The category that grew the most, or the fall of the expenses when nothing grew. */
function variacaoDasDespesas(dados: DadosParaOlhar): ItemParaOlhar | null {
    const alta = dados.despesasPorCategoria.ranking
        .filter(
            (categoria) =>
                categoria.variacao !== null &&
                categoria.variacao >= ALTA_RELEVANTE &&
                (categoria.percentual ?? 0) >= PESO_MINIMO,
        )
        .sort((a, b) => (b.variacao ?? 0) - (a.variacao ?? 0))[0];

    if (alta !== undefined) {
        return {
            id: 'alta',
            tom: 'atencao',
            titulo: `${alta.nome} subiu ${formatarPercentual(alta.variacao)}`,
            texto: 'Em relação ao período anterior de mesmo tamanho.',
        };
    }

    const variacao = dados.resumo.variacoes.despesas;

    if (variacao !== null && variacao < 0) {
        return {
            id: 'queda',
            tom: 'bom',
            titulo: `${dados.ehCartao ? 'Compras' : 'Despesas'} caíram ${formatarPercentual(-variacao)}`,
            texto: 'Em relação ao período anterior de mesmo tamanho.',
        };
    }

    return null;
}

function previsao(dados: DadosParaOlhar): ItemParaOlhar | null {
    const ultimo = dados.previsao.meses.at(-1);

    if (dados.ehCartao || ultimo === undefined) {
        return null;
    }

    if (dados.previsao.primeiroNegativo !== null) {
        return {
            id: 'previsao',
            tom: 'atencao',
            titulo: `Saldo negativo em ${mesPorExtenso(dados.previsao.primeiroNegativo)}`,
            texto: 'Pelo que já está lançado. Veja "Próximos meses".',
        };
    }

    return {
        id: 'previsao',
        tom: 'bom',
        titulo: 'Saldo positivo nos próximos meses',
        texto: `Pelo que já está lançado, até ${mesPorExtenso(ultimo.mes)}.`,
    };
}

/** How many months of the average expenses the current balance pays (emergency reserve). */
function reserva(dados: DadosParaOlhar): ItemParaOlhar | null {
    if (
        dados.ehCartao ||
        dados.saldoAtual === undefined ||
        dados.saldoAtual <= 0 ||
        dados.resumo.despesas <= 0
    ) {
        return null;
    }

    const mediaMensal = dados.resumo.despesas / dados.meses;
    const cobertura = dados.saldoAtual / mediaMensal;

    return {
        id: 'reserva',
        tom: cobertura >= 6 ? 'bom' : cobertura < 3 ? 'atencao' : 'neutro',
        titulo:
            cobertura < 1
                ? 'Saldo cobre menos de 1 mês'
                : `Saldo cobre ${vezes(cobertura)} meses`,
        texto: `De despesas na média do período (${formatarMoeda(mediaMensal)} por mês). A referência é de 3 a 6 meses.`,
    };
}

/** Share of the average monthly income already taken by recurring expenses. */
function recorrentes(dados: DadosParaOlhar): ItemParaOlhar | null {
    const total = dados.compromissos?.recorrentes.total ?? 0;

    if (dados.ehCartao || total <= 0 || dados.resumo.receitas <= 0) {
        return null;
    }

    const peso = (total / (dados.resumo.receitas / dados.meses)) * 100;

    return {
        id: 'recorrentes',
        tom: peso >= 50 ? 'atencao' : 'neutro',
        titulo: `Recorrentes levam ${formatarPercentual(peso)} da receita`,
        texto: `${formatarMoeda(total)} por mês em despesas que se repetem.`,
    };
}

function plural(quantidade: number, singular: string, varios: string): string {
    return `${quantidade} ${quantidade === 1 ? singular : varios}`;
}

/** "despesa(s) parcelada(s)" in a common wallet, "compra(s) parcelada(s)" on a card (RN-450). */
function parceladas(quantidade: number, ehCartao: boolean): string {
    const nome = ehCartao ? 'compra' : 'despesa';

    return plural(quantidade, `${nome} parcelada`, `${nome}s parceladas`);
}

/** The month after the period already starts with installments (RN-450). */
function comprometido(dados: DadosParaOlhar): ItemParaOlhar | null {
    const parcelas = dados.parcelasDoProximoMes;

    if (parcelas === undefined || parcelas.comprometido.valor <= 0) {
        return null;
    }

    const mes = mesPorExtenso(parcelas.mes, false);

    return {
        id: 'comprometido',
        tom: 'neutro',
        titulo: `${mes.charAt(0).toUpperCase()}${mes.slice(1)} já começa com ${formatarMoeda(parcelas.comprometido.valor)} em parcelas`,
        texto: `${parceladas(parcelas.comprometido.quantidade, dados.ehCartao)} já ${parcelas.comprometido.quantidade === 1 ? 'cobra' : 'cobram'} esse mês, antes de qualquer gasto novo.`,
    };
}

/** Installment series that end in the last month of the period, the good news (RN-452). */
function terminam(dados: DadosParaOlhar): ItemParaOlhar | null {
    const parcelas = dados.parcelasDoProximoMes;

    if (parcelas === undefined || parcelas.terminam.valor <= 0) {
        return null;
    }

    const ultimo = mesPorExtenso(deslocarMes(parcelas.mes, -1), false);

    return {
        id: 'terminam',
        tom: 'bom',
        titulo: `${parceladas(parcelas.terminam.quantidade, dados.ehCartao)} ${parcelas.terminam.quantidade === 1 ? 'termina' : 'terminam'} em ${ultimo}`,
        texto: `${formatarMoeda(parcelas.terminam.valor)} a menos por mês a partir de ${mesPorExtenso(parcelas.mes, false)}.`,
    };
}

/** The category with many shares, the expense the donut hides (RN-454). */
function frequente(dados: DadosParaOlhar): ItemParaOlhar | null {
    if (dados.simples) {
        return null;
    }

    const categoria = [...dados.despesasPorCategoria.ranking]
        .filter((item) => item.lancamentos >= FREQUENTE_POR_MES * dados.meses)
        .sort((a, b) => b.lancamentos - a.lancamentos)[0];

    if (categoria === undefined) {
        return null;
    }

    const porMes = Math.round(categoria.lancamentos / dados.meses);

    return {
        id: 'frequente',
        tom: 'neutro',
        titulo: `${categoria.nome}: ${categoria.lancamentos} lançamentos`,
        texto: `Média de ${formatarMoeda(Math.round(categoria.valor / categoria.lancamentos))} cada${dados.meses > 1 ? `, cerca de ${porMes} por mês` : ''}. Gastos pequenos e frequentes somaram ${formatarMoeda(categoria.valor)}.`,
    };
}

/** A category mostly paid in installments over several series (RN-455). */
function diaADiaParcelado(dados: DadosParaOlhar): ItemParaOlhar | null {
    if (dados.simples) {
        return null;
    }

    const categoria = dados.despesasPorCategoria.ranking
        .map((item) => ({
            ...item,
            pesoParcelado:
                item.valor > 0 ? (item.parcelado / item.valor) * 100 : 0,
        }))
        .filter(
            (item) =>
                item.comprasParceladas >= COMPRAS_PARCELADAS_MINIMAS &&
                item.pesoParcelado >= PARCELADO_RELEVANTE &&
                (item.percentual ?? 0) >= PESO_MINIMO,
        )
        .sort((a, b) => b.parcelado - a.parcelado)[0];

    if (categoria === undefined) {
        return null;
    }

    return {
        id: 'parcelado',
        tom: 'atencao',
        titulo: `${formatarPercentual(categoria.pesoParcelado)} de ${categoria.nome} em parcelas`,
        texto: `${parceladas(categoria.comprasParceladas, dados.ehCartao)}. Parcelar gasto do dia a dia junta parcelas de vários meses na mesma conta.`,
    };
}

/**
 * Plain-language highlights of the report, things to look at first.
 */
export function oQueOlharPrimeiro(dados: DadosParaOlhar): ItemParaOlhar[] {
    return [
        taxaDePoupanca(dados),
        variacaoDasDespesas(dados),
        previsao(dados),
        reserva(dados),
        recorrentes(dados),
        comprometido(dados),
        terminam(dados),
        frequente(dados),
        diaADiaParcelado(dados),
    ]
        .filter((item): item is ItemParaOlhar => item !== null)
        .sort((a, b) => ordemDoTom[a.tom] - ordemDoTom[b.tom]);
}
