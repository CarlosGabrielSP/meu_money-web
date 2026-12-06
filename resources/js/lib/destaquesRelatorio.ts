import { mesPorExtenso } from '@/lib/datas';
import { formatarMoeda } from '@/lib/dinheiro';
import { formatarPercentual } from '@/lib/relatorio';
import type {
    CompromissosRelatorio,
    DespesasCategoria,
    PrevisaoRelatorio,
    ResumoRelatorio,
} from '@/types';

/** "bom" good news, "atencao" something to look at, "neutro" a plain fact. */
export type TomDestaque = 'bom' | 'atencao' | 'neutro';

export type Destaque = {
    id: string;
    tom: TomDestaque;
    titulo: string;
    texto: string;
};

export type DadosDestaques = {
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
};

/** Savings rate considered healthy (50/30/20 budget: 20% or more saved). */
const TAXA_SAUDAVEL = 20;
const TAXA_MINIMA = 10;
/** A category that grew this much against the previous period is pointed out. */
const ALTA_RELEVANTE = 20;
/** Categories below this share of the expenses are too small to point out. */
const PESO_MINIMO = 5;

const ordemDoTom: Record<TomDestaque, number> = {
    atencao: 0,
    bom: 1,
    neutro: 2,
};

function vezes(numero: number): string {
    return new Intl.NumberFormat('pt-BR', { maximumFractionDigits: 1 }).format(
        numero,
    );
}

function taxaDePoupanca(dados: DadosDestaques): Destaque | null {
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

    if (taxa >= TAXA_SAUDAVEL) {
        return {
            id: 'poupanca',
            tom: 'bom',
            titulo: `Guardou ${formatarPercentual(taxa)} do que recebeu`,
            texto: `Acima da referência de ${TAXA_SAUDAVEL}%: sobraram ${formatarMoeda(resumo.resultado)}.`,
        };
    }

    return {
        id: 'poupanca',
        tom: taxa < TAXA_MINIMA ? 'atencao' : 'neutro',
        titulo: `Guardou ${formatarPercentual(taxa)} do que recebeu`,
        texto: `A referência é guardar ${TAXA_SAUDAVEL}% ou mais. Sobraram ${formatarMoeda(resumo.resultado)}.`,
    };
}

function maiorCategoria(dados: DadosDestaques): Destaque | null {
    const primeira = dados.despesasPorCategoria.ranking[0];

    if (primeira === undefined || primeira.percentual === null) {
        return null;
    }

    return {
        id: 'maior-categoria',
        tom: 'neutro',
        titulo: `${primeira.nome} é o maior gasto`,
        texto: `${formatarPercentual(primeira.percentual)} das despesas, ${formatarMoeda(primeira.valor)} no período.`,
    };
}

/** The category that grew the most, or the fall of the expenses when nothing grew. */
function variacaoDasDespesas(dados: DadosDestaques): Destaque | null {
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

function previsao(dados: DadosDestaques): Destaque | null {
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
function reserva(dados: DadosDestaques): Destaque | null {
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
function recorrentes(dados: DadosDestaques): Destaque | null {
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

/**
 * Plain-language highlights of the report, things to look at first.
 */
export function gerarDestaques(dados: DadosDestaques): Destaque[] {
    return [
        taxaDePoupanca(dados),
        variacaoDasDespesas(dados),
        previsao(dados),
        reserva(dados),
        maiorCategoria(dados),
        recorrentes(dados),
    ]
        .filter((destaque): destaque is Destaque => destaque !== null)
        .sort((a, b) => ordemDoTom[a.tom] - ordemDoTom[b.tom]);
}
