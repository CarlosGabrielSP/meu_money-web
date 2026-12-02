import type { CartaoDoFormulario } from '@/types';

/**
 * The due day in the month, or its last day when shorter (RN-052).
 */
function noDia(ano: number, mes: number, dia: number): Date {
    const ultimo = new Date(Date.UTC(ano, mes + 1, 0)).getUTCDate();

    return new Date(Date.UTC(ano, mes, Math.min(dia, ultimo)));
}

/** Most invoices the search walks each way, as the server (FaturasDoCartao::daData). */
const MAXIMO_DE_PASSOS = 24;

function texto(data: Date): string {
    return data.toISOString().slice(0, 10);
}

/**
 * Closing and due date of the invoice due in the month: its stored dates when they differ from the
 * defaults, else the default dates of the card.
 */
function datasDaFatura(
    cartao: CartaoDoFormulario,
    ano: number,
    mes: number,
): { fechamento: string; vencimento: string } {
    const referencia = new Date(Date.UTC(ano, mes, 1));
    const chave = texto(referencia).slice(0, 7);
    const editada = cartao.foraDoPadrao.find(
        (fatura) => fatura.referencia === chave,
    );
    const vencimento =
        editada?.vencimento ??
        texto(
            noDia(
                referencia.getUTCFullYear(),
                referencia.getUTCMonth(),
                cartao.diaVencimento,
            ),
        );
    const fechamento =
        editada?.fechamento ??
        texto(
            new Date(
                Date.parse(vencimento) -
                    cartao.diasFechamento * 24 * 60 * 60 * 1000,
            ),
        );

    return { fechamento, vencimento };
}

/**
 * Due date of the invoice whose period contains the date (RN-192), as the server computes it,
 * closed invoices included (RN-392). Closings are in order, so the search walks back and forth from
 * the invoice due in the date's month, at most MAXIMO_DE_PASSOS invoices each way.
 */
export function vencimentoDaCompra(
    cartao: CartaoDoFormulario,
    data: string,
): string {
    const [ano, mesDaData] = data.split('-').map(Number);
    let mes = mesDaData - 1;

    for (
        let passo = 0;
        passo < MAXIMO_DE_PASSOS &&
        datasDaFatura(cartao, ano, mes - 1).fechamento >= data;
        passo++
    ) {
        mes--;
    }

    for (
        let passo = 0;
        passo < MAXIMO_DE_PASSOS &&
        datasDaFatura(cartao, ano, mes).fechamento < data;
        passo++
    ) {
        mes++;
    }

    return datasDaFatura(cartao, ano, mes).vencimento;
}
