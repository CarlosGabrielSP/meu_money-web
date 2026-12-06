import type { ModoImagem } from '@/components/carteiras/aparencia';

export type TipoLancamento = 'receita' | 'despesa';

export type TipoCarteira = 'comum' | 'cartao';

export type CarteiraResumo = {
    id: number;
    nome: string;
    tipo: TipoCarteira;
    cor: string;
    icone: string;
    /** A contact's mirror of an author's card: never offered in the entry form (RN-262). */
    espelho?: boolean;
    /** The author of the selected mirror, shown on its invoice card (RN-246). */
    autorDoEspelho?: string | null;
    /** Card skin of the shown wallet, only for its owner (RN-398). */
    skin?: string | null;
    /** Card background image of the shown wallet, only for its owner, and how it sits (RN-399). */
    imagem?: string | null;
    imagemModo?: ModoImagem | null;
};

/** A wallet or card delegated to the user, with its owner (RN-383). */
export type CarteiraDelegadaResumo = CarteiraResumo & { donoNome: string };

/** Wallets of the selector and chips of Início: the user's, then the delegated ones (RN-383). */
export type SeletorCarteiras = {
    proprias: CarteiraResumo[];
    delegadas: CarteiraDelegadaResumo[];
};

/** What the entry form needs to tell the invoice of a date in a card (RN-192, RN-392). */
export type CartaoDoFormulario = {
    diaVencimento: number;
    diasFechamento: number;
    /** Stored invoices whose dates differ from the card defaults: edited one by one, or kept from before a change of the card days. */
    foraDoPadrao: {
        referencia: string;
        fechamento: string;
        vencimento: string;
    }[];
};

export type EstadoFatura = 'fechada' | 'aberta' | 'futura';

export type PagamentoFatura = {
    id: number;
    data: string;
    valor: number;
    origem: string | null;
    carteiraId: number | null;
    /** Member who paid from a delegated wallet; null is the owner (RN-306, RN-307). */
    pagoPor: string | null;
};

/** Invoice card of the card screen (RN-198, RN-223). */
export type FaturaDoMes = {
    id: number | null;
    /** Due month, the key of the invoice routes. */
    referencia: string;
    /** Month that names the invoice (RN-253). */
    competencia: string;
    estado: EstadoFatura;
    inicio: string;
    fechamento: string;
    vencimento: string;
    saldoAnterior: number;
    /** The user's own part; the contacts' parts come apart (RN-239). */
    compras: number;
    receitas: number;
    comprasContatos: number;
    receitasContatos: number;
    /** Paid by the contacts toward their parts, for the calculation (RN-359). */
    quitadoPorContatos: number;
    pagamentos: number;
    aPagar: number;
    /** To pay without the contacts' open parts, the "Pagar" suggestion (S3, RN-245). */
    aPagarAutor: number;
    editavel: boolean;
    /** Date picker limits (RN-193). */
    limites: {
        fechamentoMin: string;
        fechamentoMax: string;
        vencimentoMin: string;
        vencimentoMax: string;
    };
    pagaPor: string | null;
    pagamentosLista: PagamentoFatura[];
    /** "Partes" block: the user first, then each contact; empty without shared purchases (RN-244). */
    partes: ParteDaFatura[];
};

/** A line of the "Partes" block (RN-202, RN-244, RN-257). */
export type ParteDaFatura = {
    userId: number;
    nome: string;
    voce: boolean;
    parte: number;
    quitadoPeloContato: number;
    quitadoPeloAutor: number;
    aberto: number;
};

export type SituacaoFatura = 'a_pagar' | 'parcial' | 'quitada';

/** Row of an invoice in the list of the wallet that pays it (RN-219). */
export type FaturaVinculada = {
    chave: string;
    carteiraId: number;
    nome: string;
    cor: string;
    icone: string;
    mes: string;
    vencimento: string;
    valor: number;
    situacao: SituacaoFatura;
    itens: ItemLancamento[];
    /** The member's actions (RF-208): the invoice for "Pagar" and its payments from the delegated wallet; null for the owner. */
    faturaDoMes: FaturaDoMes | null;
};

/** "A receber" item of the wallet that paid the author's settlement (RN-216, RN-243, RN-265). */
export type ItemAReceber = {
    chave: string;
    id: number;
    data: string;
    nome: string;
    valor: number;
    recebido: number;
    /** A manual receipt exists, so unmarking undoes it (RN-242). */
    manual: boolean;
};

export type CategoriaOpcao = {
    id: number;
    nome: string;
    tipo: TipoLancamento | 'ambos';
};

export type AtalhoLancamento = {
    id: number;
    nome: string;
    tipo: TipoLancamento;
    icone: string;
};

export type LancamentoEdicao = {
    tipo: TipoLancamento;
    descricao: string;
    valor: number;
    data: string;
    categoriaId: number | null;
    carteiraId: number;
    observacao: string | null;
    executado: boolean;
    anexoNome: string | null;
    rateio: RateioEdicao | null;
};

export type ModoRateio = 'iguais' | 'percentual' | 'fixo';

export type ParticipanteRateio = {
    userId: number;
    nome: string;
    valor: number;
    percentual: string | null;
    executado: boolean;
};

export type RateioEdicao = {
    modo: ModoRateio;
    autorParticipa: boolean;
    bloqueado: boolean;
    /** Lock hint when a contact's part in the author's invoice was settled (RN-250, RN-258). */
    avisoQuitacao: string | null;
    participantes: ParticipanteRateio[];
};

export type Participacao = {
    carteiraId: number;
    categoriaId: number;
    executado: boolean;
    observacao: string | null;
    anexoNome: string | null;
};

export type ContatoOpcao = {
    id: number;
    nome: string;
};

export type SerieDaParcela = {
    id: number;
    recorrente: boolean;
    numero: number;
    total: number | null;
    diaVencimento: number;
    encerradaEm: string | null;
};

export type EscopoSerie = 'esta' | 'proximas' | 'todas';

/** Member who created and who last changed an entry (RN-274, RN-299). */
export type RegistroDeMembro = {
    lancadoPor: string | null;
    alteradoPor: string | null;
    alteradoEm: string | null;
};

/** Owner of the delegated wallet the member is viewing (RN-279, RN-280). */
export type Delegacao = {
    donoId: number;
    donoNome: string;
};

export type ItemLancamento = {
    chave: string;
    cotaId: number | null;
    grupoId: number | null;
    lancamentoId: number;
    data: string;
    descricao: string;
    tipo: TipoLancamento;
    categoria: string | null;
    /** Icon of the share category (RN-176); null for an author without a share. */
    categoriaIcone: string | null;
    valor: number;
    total: number;
    autor: string | null;
    executado: boolean;
    vencido: boolean;
    /** Share in a card: no status (RN-194). */
    cartao: boolean;
    parcela: string | null;
    recorrente: boolean;
    compartilhado: boolean;
    temAnexo: boolean;
    /** Who-acted record for the owner a member acted for (RN-274, RN-294); null when the owner acted. */
    registro: RegistroDeMembro | null;
    serie: SerieDaParcela | null;
    edicao: LancamentoEdicao | null;
    participacao: Participacao | null;
};

export type StatusGrupo = 'executado' | 'parcial' | 'pendente';

export type GrupoLinha = {
    chave: string;
    id: number;
    nome: string;
    tipo: TipoLancamento;
    quantidade: number;
    valor: number;
    /** Null in a card, which has no status (RN-211). */
    status: StatusGrupo | null;
    filtrado: boolean;
    itens: ItemLancamento[];
};

export type GrupoOpcao = {
    id: number;
    nome: string;
    tipo: TipoLancamento;
};

export type Subsecoes = {
    avista: ItemLancamento[];
    parceladas: ItemLancamento[];
    recorrentes: ItemLancamento[];
    grupos: GrupoLinha[];
};

export type VisaoSaldos = 'acumulado' | 'mes';

export type Saldo = { estimado: number; atual: number };

/** Balances of the main card (RN-092, RN-169). */
export type SaldosInicio = {
    acumulado: Saldo;
    mes: Saldo;
    receitas: number;
    despesas: number;
    aReceber: number;
    aPagar: number;
    /** A receber minus a pagar dated before the month; null outside the current month (RN-349). */
    pendentesAnteriores?: number | null;
    /** The two parts of pendentesAnteriores (RN-359). */
    anteriores?: { aReceber: number; aPagar: number } | null;
    /** The parts of each value, for the calculation popovers (RN-359). */
    composicao: ComposicaoSaldos;
};

/** Parts of the balances (RN-359); see CalcularSaldos. */
export type ComposicaoSaldos = {
    receitasRecebidas: number;
    despesasPagas: number;
    pagamentosFatura: number;
    recebidoDeContatos: number;
    receitasPendentes: number;
    partesContatosAReceber: number;
    despesasPendentes: number;
    faturasAPagar: number;
    receitasCarteira: number;
    receitasFaturas: number;
    despesasCarteira: number;
    comprasFaturas: number;
    receitasRecebidasNoMes: number;
    despesasPagasNoMes: number;
    pagamentosFaturaNoMes: number;
};

/** One pending share of the overdue or upcoming panel (RN-172, RN-173). */
export type CotaPendente = {
    cotaId: number;
    data: string;
    descricao: string;
    tipo: TipoLancamento;
    valor: number;
};

export type GastoDoMes = {
    nome: string;
    icone: string;
    valor: number;
};

/** Highlights of the main screen in the full mode (RN-171 to RN-174). */
export type DestaquesInicio = {
    /** Null on a delegated wallet, which has no wallet cards (RN-296). */
    saldosCarteiras: Record<string, number> | null;
    /** Null for a card (RN-224). */
    vencidas: { quantidade: number; receitas: number; despesas: number } | null;
    proximas: { quantidade: number; total: number } | null;
    gastosDoMes: GastoDoMes[];
};
