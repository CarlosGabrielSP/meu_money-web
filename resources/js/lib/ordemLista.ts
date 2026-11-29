import type { GrupoLinha, ItemLancamento, StatusGrupo } from '@/types';

export type CriterioOrdem =
    | 'data'
    | 'criacao'
    | 'descricao'
    | 'valor'
    | 'parcelas'
    | 'categoria'
    | 'status';

export type SentidoOrdem = 'asc' | 'desc';

export type OrdemLista = { criterio: CriterioOrdem; sentido: SentidoOrdem };

export const ORDEM_PADRAO: OrdemLista = { criterio: 'data', sentido: 'asc' };

/**
 * Options of the "Ordenar" menu with their default direction (RN-379 items 1 and 2).
 */
export const criteriosOrdem: {
    criterio: CriterioOrdem;
    rotulo: string;
    sentido: SentidoOrdem;
}[] = [
    { criterio: 'data', rotulo: 'Data', sentido: 'asc' },
    { criterio: 'criacao', rotulo: 'Data de criação', sentido: 'asc' },
    { criterio: 'descricao', rotulo: 'Descrição (A a Z)', sentido: 'asc' },
    { criterio: 'valor', rotulo: 'Valor', sentido: 'desc' },
    { criterio: 'parcelas', rotulo: 'Parcelas', sentido: 'desc' },
    { criterio: 'categoria', rotulo: 'Categoria', sentido: 'asc' },
    { criterio: 'status', rotulo: 'Status', sentido: 'asc' },
];

/**
 * A choice read from the browser, or the default one when it is not valid (RN-379 item 9).
 */
export function ordemValida(valor: unknown): OrdemLista {
    const ordem = valor as Partial<OrdemLista> | null;

    return criteriosOrdem.some(
        ({ criterio }) => criterio === ordem?.criterio,
    ) &&
        (ordem?.sentido === 'asc' || ordem?.sentido === 'desc')
        ? { criterio: ordem.criterio!, sentido: ordem.sentido }
        : ORDEM_PADRAO;
}

const comparadorTexto = new Intl.Collator('pt-BR', {
    sensitivity: 'base',
    numeric: true,
});

const pesoStatusGrupo: Record<StatusGrupo, number> = {
    pendente: 0,
    parcial: 1,
    executado: 2,
};

type Chave = number | string;

function comparar(a: Chave, b: Chave): number {
    return typeof a === 'string' && typeof b === 'string'
        ? comparadorTexto.compare(a, b)
        : Number(a) - Number(b);
}

/**
 * Total of installments of the series; a single entry counts as 1 (RN-379 item 5).
 */
function totalParcelas(item: ItemLancamento): number {
    return item.parcela === null ? 1 : Number(item.parcela.split('/')[1]);
}

/**
 * The amount the row shows: the user's share, or the whole purchase for the author of a shared
 * purchase in a card (RN-379 item 5).
 */
function valorMostrado(item: ItemLancamento): number {
    return item.cartao && item.compartilhado && item.autor === null
        ? item.total
        : item.valor;
}

/**
 * Creation order: entry ids grow with each new entry, so they follow the creation date
 * (RN-379 item 5).
 */
function chaveItem(item: ItemLancamento, criterio: CriterioOrdem): Chave {
    switch (criterio) {
        case 'data':
            return item.data;
        case 'criacao':
            return item.lancamentoId;
        case 'descricao':
            return item.descricao;
        case 'valor':
            return valorMostrado(item);
        case 'parcelas':
            return totalParcelas(item);
        case 'categoria':
            return item.categoria ?? '';
        case 'status':
            return item.executado ? 1 : 0;
    }
}

/**
 * Items that go to the end in either direction: a recurring entry in "Parcelas" and an entry
 * without a category in "Categoria" (RN-379 item 5).
 */
function itemNoFim(item: ItemLancamento, criterio: CriterioOrdem): boolean {
    return (
        (criterio === 'parcelas' && item.recorrente) ||
        (criterio === 'categoria' && item.categoria === null)
    );
}

/**
 * Compares by the chosen key, keeping the rows marked for the end after the others; zero means
 * a tie, which the caller breaks without inverting (RN-379 item 4).
 */
function compararEscolhida(
    a: { chave: Chave; noFim: boolean },
    b: { chave: Chave; noFim: boolean },
    sinal: number,
): number {
    if (a.noFim !== b.noFim) {
        return a.noFim ? 1 : -1;
    }

    return a.noFim ? 0 : sinal * comparar(a.chave, b.chave);
}

/**
 * The chosen order, then date and creation (RN-379 item 4).
 */
export function ordenarItens(
    itens: ItemLancamento[],
    ordem: OrdemLista,
): ItemLancamento[] {
    const sinal = ordem.sentido === 'asc' ? 1 : -1;
    const posicao = (item: ItemLancamento) => ({
        chave: chaveItem(item, ordem.criterio),
        noFim: itemNoFim(item, ordem.criterio),
    });

    return [...itens].sort(
        (a, b) =>
            compararEscolhida(posicao(a), posicao(b), sinal) ||
            comparar(a.data, b.data) ||
            a.lancamentoId - b.lancamentoId,
    );
}

function dataMaisAntiga(grupo: GrupoLinha): string {
    return grupo.itens.reduce(
        (menor, item) => (item.data < menor ? item.data : menor),
        grupo.itens[0]?.data ?? '',
    );
}

/**
 * The group row with the same order (RN-379 item 6).
 */
function chaveGrupo(grupo: GrupoLinha, criterio: CriterioOrdem): Chave {
    switch (criterio) {
        case 'data':
            return dataMaisAntiga(grupo);
        case 'criacao':
            return grupo.id;
        case 'descricao':
        case 'categoria':
            return grupo.nome;
        case 'valor':
            return grupo.valor;
        case 'parcelas':
            return Math.max(
                ...grupo.itens
                    .filter((item) => !item.recorrente)
                    .map(totalParcelas),
                1,
            );
        case 'status':
            return grupo.status === null ? 0 : pesoStatusGrupo[grupo.status];
    }
}

/**
 * A group with only recurring items goes after the others in "Parcelas" (RN-379 item 6).
 */
function grupoNoFim(grupo: GrupoLinha, criterio: CriterioOrdem): boolean {
    return (
        criterio === 'parcelas' &&
        grupo.itens.length > 0 &&
        grupo.itens.every((item) => item.recorrente)
    );
}

/**
 * Group rows in the chosen order, each with its items in the same order, for the panel and the
 * expanded row (RN-379 item 6).
 */
export function ordenarGrupos(
    grupos: GrupoLinha[],
    ordem: OrdemLista,
): GrupoLinha[] {
    const sinal = ordem.sentido === 'asc' ? 1 : -1;
    const posicao = (grupo: GrupoLinha) => ({
        chave: chaveGrupo(grupo, ordem.criterio),
        noFim: grupoNoFim(grupo, ordem.criterio),
    });

    return grupos
        .map((grupo) => ({ ...grupo, itens: ordenarItens(grupo.itens, ordem) }))
        .sort(
            (a, b) =>
                compararEscolhida(posicao(a), posicao(b), sinal) ||
                comparar(dataMaisAntiga(a), dataMaisAntiga(b)) ||
                a.id - b.id,
        );
}
