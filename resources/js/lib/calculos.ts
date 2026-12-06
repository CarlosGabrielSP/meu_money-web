import { diaEMes, mesPorExtenso } from '@/lib/datas';
import type { FaturaDoMes, SaldosInicio } from '@/types';

/** A signed part of a value; optional parts are hidden at zero (RN-359). */
export type LinhaDoCalculo = {
    rotulo: string;
    valor: number;
    opcional?: boolean;
};

/** Money that comes in (green) or goes out or is owed (red); anything else is neutral (RN-359). */
export type TomDaLinha = 'entrada' | 'saida';

const TONS: Record<string, TomDaLinha> = {
    'A receber': 'entrada',
    'A receber anterior': 'entrada',
    'Partes de contatos a receber': 'entrada',
    'Recebido de contatos': 'entrada',
    Receitas: 'entrada',
    'Receitas da carteira': 'entrada',
    'Receitas das faturas': 'entrada',
    'Receitas de contatos': 'entrada',
    'Receitas pendentes': 'entrada',
    'Receitas recebidas': 'entrada',
    'Receitas recebidas no mês': 'entrada',
    'Receitas simuladas': 'entrada',
    'Suas receitas': 'entrada',
    Reembolsos: 'entrada',
    'Reembolsos de contatos': 'entrada',
    'Reembolsos simulados': 'entrada',
    'Seus reembolsos': 'entrada',
    'A pagar': 'saida',
    'A pagar anterior': 'saida',
    Compras: 'saida',
    'Compras das faturas': 'saida',
    'Compras de contatos': 'saida',
    'Compras simuladas': 'saida',
    Despesas: 'saida',
    'Despesas da carteira': 'saida',
    'Despesas pagas': 'saida',
    'Despesas pagas no mês': 'saida',
    'Despesas pendentes': 'saida',
    'Despesas simuladas': 'saida',
    'Faturas a pagar': 'saida',
    'Pagamentos de fatura': 'saida',
    'Pagamentos de fatura no mês': 'saida',
    'Suas compras': 'saida',
};

/**
 * The colour of a part by the nature of its money, not by its sign (RN-359 item 7). In a wallet,
 * invoice payments leave it (red) and what contacts paid back enters it (green); positions,
 * results and, in the invoice card, its payments and what contacts paid stay neutral.
 */
export function tomDaLinha(rotulo: string): TomDaLinha | null {
    return TONS[rotulo] ?? null;
}

export type Calculo = {
    titulo: string;
    descricao: string;
    linhas: LinhaDoCalculo[];
    total: number;
    /** Note under the total, moved out of the card (RN-381). */
    nota?: string;
};

/** Income and expenses the Simulador adds as executed entries of the month (RN-350). */
export type Simuladas = { receitas: number; despesas: number };

type ChaveSaldo =
    | 'final'
    | 'realizado'
    | 'aReceber'
    | 'aPagar'
    | 'resultado'
    | 'receitas'
    | 'despesas'
    | 'movimentacao'
    | 'pendentesAnteriores'
    | 'comEles';

/**
 * Description and exact calculation of each value of the balances card (RN-359, DEC-119). The
 * totals are the values on screen; the parts come from the server, plus the Simulador operations.
 */
export function calculosDosSaldos(
    saldos: SaldosInicio,
    mes: string,
    simuladas: Simuladas | null = null,
): Record<ChaveSaldo, Calculo> {
    const c = saldos.composicao;
    const nomeDoMes = mesPorExtenso(mes);
    const linhasSimuladas: LinhaDoCalculo[] = simuladas
        ? [
              {
                  rotulo: 'Receitas simuladas',
                  valor: simuladas.receitas,
                  opcional: true,
              },
              {
                  rotulo: 'Despesas simuladas',
                  valor: -simuladas.despesas,
                  opcional: true,
              },
          ]
        : [];
    const anteriores = saldos.anteriores ?? { aReceber: 0, aPagar: 0 };
    const pendentesAnteriores = saldos.pendentesAnteriores ?? 0;

    return {
        final: {
            titulo: 'Saldo final',
            descricao: `O que você terá no fim de ${nomeDoMes} com tudo o que lançou.`,
            linhas: [
                { rotulo: 'Saldo realizado', valor: saldos.acumulado.atual },
                { rotulo: 'A receber', valor: saldos.aReceber },
                { rotulo: 'A pagar', valor: -saldos.aPagar },
            ],
            total: saldos.acumulado.estimado,
            nota: `Até o fim de ${nomeDoMes}`,
        },
        realizado: {
            titulo: 'Saldo realizado',
            descricao: `O que já entrou e saiu da carteira até o fim de ${nomeDoMes}.`,
            linhas: [
                { rotulo: 'Receitas recebidas', valor: c.receitasRecebidas },
                { rotulo: 'Despesas pagas', valor: -c.despesasPagas },
                {
                    rotulo: 'Pagamentos de fatura',
                    valor: -c.pagamentosFatura,
                    opcional: true,
                },
                {
                    rotulo: 'Recebido de contatos',
                    valor: c.recebidoDeContatos,
                    opcional: true,
                },
                ...linhasSimuladas,
            ],
            total: saldos.acumulado.atual,
        },
        aReceber: {
            titulo: 'A receber',
            descricao: `Receitas ainda não recebidas até o fim de ${nomeDoMes}, deste mês ou de antes.`,
            linhas: [
                { rotulo: 'Receitas pendentes', valor: c.receitasPendentes },
                {
                    rotulo: 'Partes de contatos a receber',
                    valor: c.partesContatosAReceber,
                    opcional: true,
                },
            ],
            total: saldos.aReceber,
        },
        aPagar: {
            titulo: 'A pagar',
            descricao: `Despesas ainda não pagas até o fim de ${nomeDoMes}, deste mês ou de antes.`,
            linhas: [
                { rotulo: 'Despesas pendentes', valor: c.despesasPendentes },
                {
                    rotulo: 'Faturas a pagar',
                    valor: c.faturasAPagar,
                    opcional: true,
                },
            ],
            total: saldos.aPagar,
        },
        resultado: {
            titulo: 'Do mês',
            descricao: `Diferença entre receitas e despesas de ${nomeDoMes}, pagas ou não.`,
            linhas: [
                { rotulo: 'Receitas', valor: saldos.receitas },
                { rotulo: 'Despesas', valor: -saldos.despesas },
            ],
            total: saldos.mes.estimado,
            nota: 'Receitas e despesas incluem lançamentos pendentes.',
        },
        receitas: {
            titulo: 'Receitas',
            descricao: `Receitas de ${nomeDoMes}, recebidas ou pendentes.`,
            linhas: [
                { rotulo: 'Receitas da carteira', valor: c.receitasCarteira },
                {
                    rotulo: 'Receitas das faturas',
                    valor: c.receitasFaturas,
                    opcional: true,
                },
                ...linhasSimuladas.slice(0, 1),
            ],
            total: saldos.receitas,
        },
        despesas: {
            titulo: 'Despesas',
            descricao: `Despesas de ${nomeDoMes}, pagas ou pendentes.`,
            linhas: [
                { rotulo: 'Despesas da carteira', valor: c.despesasCarteira },
                {
                    rotulo: 'Compras das faturas',
                    valor: c.comprasFaturas,
                    opcional: true,
                },
                ...linhasSimuladas.slice(1).map((linha) => ({
                    ...linha,
                    valor: -linha.valor,
                })),
            ],
            total: saldos.despesas,
        },
        movimentacao: {
            titulo: 'Movimentação do mês',
            descricao: `O que de fato entrou e saiu somente em ${nomeDoMes}.`,
            linhas: [
                {
                    rotulo: 'Receitas recebidas no mês',
                    valor: c.receitasRecebidasNoMes,
                },
                {
                    rotulo: 'Despesas pagas no mês',
                    valor: -c.despesasPagasNoMes,
                },
                {
                    rotulo: 'Pagamentos de fatura no mês',
                    valor: -c.pagamentosFaturaNoMes,
                    opcional: true,
                },
                ...linhasSimuladas,
            ],
            total: saldos.mes.atual,
        },
        pendentesAnteriores: {
            titulo: 'Pendentes anteriores',
            descricao: 'O que ficou pendente de meses anteriores.',
            linhas: [
                { rotulo: 'A receber anterior', valor: anteriores.aReceber },
                { rotulo: 'A pagar anterior', valor: -anteriores.aPagar },
            ],
            total: pendentesAnteriores,
        },
        comEles: {
            titulo: 'Com os pendentes',
            descricao: 'Do mês somado aos pendentes anteriores.',
            linhas: [
                { rotulo: 'Do mês', valor: saldos.mes.estimado },
                { rotulo: 'Pendentes anteriores', valor: pendentesAnteriores },
            ],
            total: saldos.mes.estimado + pendentesAnteriores,
        },
    };
}

type ChaveFatura =
    | 'total'
    | 'aPagar'
    | 'soEsta'
    | 'saldoAnterior'
    | 'compras'
    | 'receitas'
    | 'pagamentos';

/**
 * Description and exact calculation of each value of the invoice card (RN-359). In the Simulador
 * the purchases and income of the invoice already include the operations, which come apart here.
 */
export function calculosDaFatura(
    fatura: FaturaDoMes,
    simuladas: Simuladas | null = null,
): Record<ChaveFatura, Calculo> {
    const comprasSimuladas = simuladas?.despesas ?? 0;
    const receitasSimuladas = simuladas?.receitas ?? 0;
    const suasCompras = fatura.compras - comprasSimuladas;
    const suasReceitas = fatura.receitas - receitasSimuladas;
    const compras = fatura.compras + fatura.comprasContatos;
    const receitas = fatura.receitas + fatura.receitasContatos;
    const linhasDoCiclo: LinhaDoCalculo[] = [
        { rotulo: 'Compras', valor: compras },
        { rotulo: 'Reembolsos', valor: -receitas },
        {
            rotulo: 'Pago por contatos',
            valor: -fatura.quitadoPorContatos,
            opcional: true,
        },
        { rotulo: 'Pagamento', valor: -fatura.pagamentos },
    ];
    const somaDaLista = fatura.pagamentosLista.reduce(
        (soma, pagamento) => soma + pagamento.valor,
        0,
    );

    return {
        total: {
            titulo: 'Total da fatura',
            descricao: 'Compras menos reembolsos deste ciclo.',
            linhas: [
                { rotulo: 'Suas compras', valor: suasCompras },
                {
                    rotulo: 'Compras de contatos',
                    valor: fatura.comprasContatos,
                    opcional: true,
                },
                {
                    rotulo: 'Compras simuladas',
                    valor: comprasSimuladas,
                    opcional: true,
                },
                { rotulo: 'Seus reembolsos', valor: -suasReceitas },
                {
                    rotulo: 'Reembolsos de contatos',
                    valor: -fatura.receitasContatos,
                    opcional: true,
                },
                {
                    rotulo: 'Reembolsos simulados',
                    valor: -receitasSimuladas,
                    opcional: true,
                },
            ],
            total: compras - receitas,
        },
        aPagar: {
            titulo:
                fatura.aPagar < 0 ? 'Crédito acumulado' : 'A pagar acumulado',
            descricao:
                fatura.aPagar < 0
                    ? 'O que falta pagar, com o saldo das faturas anteriores. Valor negativo é crédito.'
                    : 'O que falta pagar, com o saldo das faturas anteriores.',
            linhas: [
                { rotulo: 'Saldo anterior', valor: fatura.saldoAnterior },
                ...linhasDoCiclo,
            ],
            total: fatura.aPagar,
        },
        soEsta: {
            titulo: 'Só esta fatura',
            descricao: 'O que falta pagar deste ciclo, sem o saldo anterior.',
            linhas: linhasDoCiclo,
            total: fatura.aPagar - fatura.saldoAnterior,
        },
        saldoAnterior: {
            titulo: 'Saldo anterior',
            descricao: 'A pagar acumulado da fatura anterior.',
            linhas: [],
            total: fatura.saldoAnterior,
        },
        compras: {
            titulo: 'Compras',
            descricao: 'Total do ciclo.',
            linhas: [
                { rotulo: 'Suas compras', valor: suasCompras },
                {
                    rotulo: 'Compras de contatos',
                    valor: fatura.comprasContatos,
                    opcional: true,
                },
                {
                    rotulo: 'Compras simuladas',
                    valor: comprasSimuladas,
                    opcional: true,
                },
            ],
            total: compras,
        },
        receitas: {
            titulo: 'Reembolsos',
            descricao: 'Total do ciclo.',
            linhas: [
                { rotulo: 'Seus reembolsos', valor: suasReceitas },
                {
                    rotulo: 'Reembolsos de contatos',
                    valor: fatura.receitasContatos,
                    opcional: true,
                },
                {
                    rotulo: 'Reembolsos simulados',
                    valor: receitasSimuladas,
                    opcional: true,
                },
            ],
            total: receitas,
        },
        pagamentos: {
            titulo: 'Pagamento',
            descricao: 'Pagamentos desta fatura.',
            // One line per payment when the list adds up to the total; otherwise the total alone.
            linhas:
                somaDaLista === fatura.pagamentos
                    ? fatura.pagamentosLista.map((pagamento) => ({
                          rotulo: `Pagamento de ${diaEMes(pagamento.data)}`,
                          valor: pagamento.valor,
                      }))
                    : [],
            total: fatura.pagamentos,
        },
    };
}
