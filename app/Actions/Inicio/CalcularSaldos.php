<?php

namespace App\Actions\Inicio;

use App\Actions\Cartoes\SaldosVinculados;
use App\Models\Carteira;
use App\Models\Cota;
use App\Models\User;
use Carbon\CarbonImmutable;

class CalcularSaldos
{
    public function __construct(private SaldosVinculados $saldosVinculados) {}

    /**
     * Balances of the user's shares in one wallet for one month (RN-020 to RN-026, RN-092), plus what is
     * still to receive and to pay until the end of the month, from this month or earlier ones (RN-169).
     *
     * Estimated balances count executed and pending shares; current balances only executed ones.
     * Filters never apply here (RN-097). Dates are compared against the next month start because
     * the date cast stores "Y-m-d 00:00:00", which is greater than the bare last day string.
     *
     * A wallet that pays card invoices works on a cash basis (RN-196, RN-226, DEC-087): payments
     * leave the current balance on their date; income and purchases of the invoices due in the month
     * enter income and expenses; what the invoices still have to pay enters "a pagar"; the estimated
     * balance is the current one plus "a receber" minus "a pagar" (data model 05, R5). The month
     * result is income minus expenses, and the current one also loses the payments of the month.
     * The "a receber" items of the contacts' parts the user settled (RN-216, RN-245): their receipts
     * enter the current balance and what is still pending enters "a receber", so the estimated
     * balance gains their total; they stay out of the month income and result (RN-243, P-047).
     * The parts of each value go in "composicao", so the card can show the exact calculation (RN-359).
     *
     * @param  array<int, array{pagamentosAte: int, pagamentosNoMes: int, aPagar: int, receitas: int, despesas: int, quitacoesAte: int, recebimentosAte: int}>|null  $vinculados  SaldosVinculados of the month, to reuse in the request
     * @return array{acumulado: array{estimado: int, atual: int}, mes: array{estimado: int, atual: int}, receitas: int, despesas: int, aReceber: int, aPagar: int, composicao: array{receitasRecebidas: int, despesasPagas: int, pagamentosFatura: int, recebidoDeContatos: int, receitasPendentes: int, partesContatosAReceber: int, despesasPendentes: int, faturasAPagar: int, receitasCarteira: int, receitasFaturas: int, despesasCarteira: int, comprasFaturas: int, receitasRecebidasNoMes: int, despesasPagasNoMes: int, pagamentosFaturaNoMes: int}}
     */
    public function handle(User $user, Carteira $carteira, CarbonImmutable $mes, ?array $vinculados = null): array
    {
        $inicio = $mes->startOfMonth()->toDateString();
        $proximoMes = $mes->startOfMonth()->addMonth()->toDateString();

        $saldos = Cota::query()
            ->join('lancamentos', 'lancamentos.id', '=', 'cotas.lancamento_id')
            ->where('cotas.user_id', $user->id)
            ->where('cotas.carteira_id', $carteira->id)
            ->where('lancamentos.data', '<', $proximoMes)
            ->selectRaw("coalesce(sum(case when cotas.executado and lancamentos.tipo = 'receita' then cotas.valor else 0 end), 0) as receitas_recebidas")
            ->selectRaw("coalesce(sum(case when cotas.executado and lancamentos.tipo = 'despesa' then cotas.valor else 0 end), 0) as despesas_pagas")
            ->selectRaw("coalesce(sum(case when lancamentos.data >= ? and cotas.executado and lancamentos.tipo = 'receita' then cotas.valor else 0 end), 0) as receitas_recebidas_mes", [$inicio])
            ->selectRaw("coalesce(sum(case when lancamentos.data >= ? and cotas.executado and lancamentos.tipo = 'despesa' then cotas.valor else 0 end), 0) as despesas_pagas_mes", [$inicio])
            ->selectRaw("coalesce(sum(case when lancamentos.data >= ? and lancamentos.tipo = 'receita' then cotas.valor else 0 end), 0) as receitas", [$inicio])
            ->selectRaw("coalesce(sum(case when lancamentos.data >= ? and lancamentos.tipo = 'despesa' then cotas.valor else 0 end), 0) as despesas", [$inicio])
            ->selectRaw("coalesce(sum(case when not cotas.executado and lancamentos.tipo = 'receita' then cotas.valor else 0 end), 0) as a_receber")
            ->selectRaw("coalesce(sum(case when not cotas.executado and lancamentos.tipo = 'despesa' then cotas.valor else 0 end), 0) as a_pagar")
            ->toBase()
            ->first();

        $cartoes = ($vinculados ?? $this->saldosVinculados->handle($user, $mes))[$carteira->id]
            ?? ['pagamentosAte' => 0, 'pagamentosNoMes' => 0, 'aPagar' => 0, 'receitas' => 0, 'despesas' => 0, 'quitacoesAte' => 0, 'recebimentosAte' => 0];
        $composicao = [
            'receitasRecebidas' => (int) $saldos?->receitas_recebidas,
            'despesasPagas' => (int) $saldos?->despesas_pagas,
            'pagamentosFatura' => $cartoes['pagamentosAte'],
            'recebidoDeContatos' => $cartoes['recebimentosAte'],
            'receitasPendentes' => (int) $saldos?->a_receber,
            'partesContatosAReceber' => $cartoes['quitacoesAte'] - $cartoes['recebimentosAte'],
            'despesasPendentes' => (int) $saldos?->a_pagar,
            'faturasAPagar' => $cartoes['aPagar'],
            'receitasCarteira' => (int) $saldos?->receitas,
            'receitasFaturas' => $cartoes['receitas'],
            'despesasCarteira' => (int) $saldos?->despesas,
            'comprasFaturas' => $cartoes['despesas'],
            'receitasRecebidasNoMes' => (int) $saldos?->receitas_recebidas_mes,
            'despesasPagasNoMes' => (int) $saldos?->despesas_pagas_mes,
            'pagamentosFaturaNoMes' => $cartoes['pagamentosNoMes'],
        ];
        $atual = $composicao['receitasRecebidas'] - $composicao['despesasPagas'] - $composicao['pagamentosFatura'] + $composicao['recebidoDeContatos'];
        $receitas = $composicao['receitasCarteira'] + $composicao['receitasFaturas'];
        $despesas = $composicao['despesasCarteira'] + $composicao['comprasFaturas'];
        $aReceber = $composicao['receitasPendentes'] + $composicao['partesContatosAReceber'];
        $aPagar = $composicao['despesasPendentes'] + $composicao['faturasAPagar'];
        $mesAtual = $composicao['receitasRecebidasNoMes'] - $composicao['despesasPagasNoMes'] - $composicao['pagamentosFaturaNoMes'];

        return [
            'acumulado' => ['estimado' => $atual + $aReceber - $aPagar, 'atual' => $atual],
            'mes' => ['estimado' => $receitas - $despesas, 'atual' => $mesAtual],
            'receitas' => $receitas,
            'despesas' => $despesas,
            'aReceber' => $aReceber,
            'aPagar' => $aPagar,
            'composicao' => $composicao,
        ];
    }

    /**
     * The previous pending shares of the card (RN-349), only in the current month, with their two
     * parts for the calculation (RN-359); null in other months.
     *
     * @return array{pendentesAnteriores: int|null, anteriores: array{aReceber: int, aPagar: int}|null}
     */
    public function pendentesDoMes(User $user, Carteira $carteira, CarbonImmutable $mes, CarbonImmutable $hoje): array
    {
        if (! $mes->isSameMonth($hoje)) {
            return ['pendentesAnteriores' => null, 'anteriores' => null];
        }

        $anteriores = $this->anteriores($user, $carteira, $mes);

        return ['pendentesAnteriores' => $anteriores['aReceber'] - $anteriores['aPagar'], 'anteriores' => $anteriores];
    }

    /**
     * The two parts of the previous pending shares (RN-349, DEC-110): what is still to receive and to
     * pay at the end of the previous month, with the composition of RN-169 and the linked cards' part
     * (RN-226); the card part is a state on a date (the last invoice due until then), not a sum of
     * dated items. The calculation of the card shows both (RN-359).
     *
     * @return array{aReceber: int, aPagar: int}
     */
    public function anteriores(User $user, Carteira $carteira, CarbonImmutable $mes): array
    {
        $anterior = $this->handle($user, $carteira, $mes->startOfMonth()->subMonth());

        return ['aReceber' => $anterior['aReceber'], 'aPagar' => $anterior['aPagar']];
    }
}
