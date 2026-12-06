/** Period of the report (RN-179). */
export type PeriodoRelatorio = 'mes' | '3m' | '6m' | '12m' | 'ano';

/** Month result or accumulated balance in the evolution line and the forecast (RN-252). */
export type VisaoRelatorio = 'mes' | 'acumulado';

/** Summary of the period with the change against the previous one (RN-180). */
export type ResumoRelatorio = {
    receitas: number;
    despesas: number;
    resultado: number;
    taxaPoupanca: number | null;
    variacoes: {
        receitas: number | null;
        despesas: number | null;
        resultado: number | null;
    };
};

/** One month of the monthly evolution (RN-181). */
export type MesEvolucao = {
    mes: string;
    receitas: number;
    despesas: number;
    acumulado: number;
    /** Paid on the card's invoices in the month, only on a card (RN-438). */
    pago?: number;
};

/** Expenses by category: ranking and donut (RN-182). */
export type DespesasCategoria = {
    ranking: {
        id: number;
        nome: string;
        icone: string;
        valor: number;
        percentual: number | null;
        variacao: number | null;
        /** Shares of the category in the period (draft, demo). */
        lancamentos: number;
        /** Part of the value in installments, and how many installment series (draft, demo). */
        parcelado: number;
        comprasParceladas: number;
    }[];
    rosca: { nome: string; valor: number; outras: boolean }[];
};

/** Expenses by kind (RN-183). */
export type DespesaTipo = {
    tipo: 'avista' | 'parceladas' | 'recorrentes';
    valor: number;
    percentual: number | null;
};

/** Forecast of the next months (RN-184). */
export type PrevisaoRelatorio = {
    meses: {
        mes: string;
        receitas: number;
        despesas: number;
        resultado: number;
        acumulado: number;
    }[];
    primeiroNegativo: string | null;
    /** Months of the chart, as many as the period from 3 on; empty means no chart (RN-441). */
    grafico: PrevisaoRelatorio['meses'];
};

/** Series that still bind the wallet (RN-185). */
export type CompromissosRelatorio = {
    parceladas: {
        series: {
            id: number;
            descricao: string;
            parcelasPendentes: number;
            restante: number;
            ultimaParcela: string;
        }[];
        total: number;
    };
    recorrentes: {
        series: {
            id: number;
            descricao: string;
            proximoValor: number;
            periodicidade: string;
            mensal: number;
        }[];
        total: number;
    };
};

/** Balance of one wallet until the end of the current month (RN-186). */
export type SaldoCarteira = {
    id: number;
    nome: string;
    cor: string;
    icone: string;
    atual: number;
    estimado: number;
};

export type TotaisRateio = {
    lancamentos: number;
    despesas: number;
    receitas: number;
};

/** Sharing in the period (RN-187). */
export type RateioRelatorio = {
    dividiu: TotaisRateio;
    recebeu: TotaisRateio;
};

/** Where the change of the expenses against the previous period came from (draft, demo). */
export type OrigemDaVariacao = {
    anterior: number;
    atual: number;
    terminaram: { valor: number; quantidade: number };
    novas: { valor: number; quantidade: number };
    continuam: number;
    recorrentes: number;
    avista: number;
};

/** Installments around the end of the period (draft, demo). */
export type ParcelasDoProximoMes = {
    /** Month right after the period, "2027-01". */
    mes: string;
    comprometido: { valor: number; quantidade: number };
    /** Series whose last installment is in the last month of the period. */
    terminam: { valor: number; quantidade: number };
};

/** Largest expenses of the period (draft, demo). */
export type MaioresLancamentos = {
    itens: {
        id: number;
        descricao: string;
        data: string;
        categoria: string;
        parcela: string | null;
        valor: number;
    }[];
    soma: number;
    percentual: number | null;
};
