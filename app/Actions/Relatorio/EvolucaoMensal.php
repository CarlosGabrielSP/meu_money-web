<?php

namespace App\Actions\Relatorio;

use App\Actions\Cartoes\DividaDosCartoes;
use App\Enums\OrigemQuitacao;
use App\Models\Carteira;
use App\Models\Cota;
use App\Models\PagamentoFatura;
use App\Models\QuitacaoContato;
use App\Models\User;
use Carbon\CarbonImmutable;

class EvolucaoMensal
{
    /**
     * Column aliases of each month, at most 12 (RN-179, RN-184); literal so the SQL stays literal.
     */
    private const array RECEITAS = ['receitas_0', 'receitas_1', 'receitas_2', 'receitas_3', 'receitas_4', 'receitas_5', 'receitas_6', 'receitas_7', 'receitas_8', 'receitas_9', 'receitas_10', 'receitas_11'];

    private const array DESPESAS = ['despesas_0', 'despesas_1', 'despesas_2', 'despesas_3', 'despesas_4', 'despesas_5', 'despesas_6', 'despesas_7', 'despesas_8', 'despesas_9', 'despesas_10', 'despesas_11'];

    private const string NO_MES = Cota::DATA_EFETIVA.' >= ? and '.Cota::DATA_EFETIVA.' < ?';

    public function __construct(private DividaDosCartoes $dividaDosCartoes) {}

    /**
     * Estimated income and expenses of each month and the estimated accumulated balance on its last
     * day, for the user's shares in the wallet (RN-178, RN-181, RN-184). One query whatever the number
     * of months: one pair of sums per month and the balance before the first one (RNF-030, RNF-031).
     * Card purchases count on the due date of their invoice (RN-199, RN-209); for a card the line is
     * its debt at the end of each month, by purchase date (RN-227, R7, DEC-087), and what was paid on
     * its invoices in each month, by payment date (RN-438).
     *
     * @param  non-empty-list<CarbonImmutable>  $meses  first day of each month, in order, at most 12
     * @return list<array{mes: string, receitas: int, despesas: int, acumulado: int, pago?: int}>
     */
    public function handle(User $user, Carteira $carteira, array $meses): array
    {
        $primeiro = $meses[0]->startOfMonth()->toDateString();
        $fim = end($meses)->startOfMonth()->addMonth()->toDateString();

        $consulta = Cota::query()
            ->naCarteiraPorVencimento($carteira)
            ->where('cotas.user_id', $user->id)
            ->whereRaw(Cota::DATA_EFETIVA.' < ?', [$fim])
            ->selectRaw('coalesce(sum(case when '.Cota::DATA_EFETIVA." < ? then (case when lancamentos.tipo = 'receita' then cotas.valor else -cotas.valor end) else 0 end), 0) as anterior", [$primeiro]);

        foreach ($meses as $indice => $mes) {
            $intervalo = [$mes->startOfMonth()->toDateString(), $mes->startOfMonth()->addMonth()->toDateString()];

            $consulta
                ->selectRaw('coalesce(sum(case when '.self::NO_MES." and lancamentos.tipo = 'receita' then cotas.valor else 0 end), 0) as ".self::RECEITAS[$indice], $intervalo)
                ->selectRaw('coalesce(sum(case when '.self::NO_MES." and lancamentos.tipo = 'despesa' then cotas.valor else 0 end), 0) as ".self::DESPESAS[$indice], $intervalo);
        }

        $totais = (array) $consulta->toBase()->first();
        $acumulado = (int) ($totais['anterior'] ?? 0);
        $evolucao = [];
        $dividas = $carteira->isCartao()
            ? ($this->dividaDosCartoes->handle($user, array_map(fn (CarbonImmutable $mes): CarbonImmutable => $mes->endOfMonth(), $meses), [$carteira->id])[$carteira->id] ?? [])
            : null;

        $pagos = $carteira->isCartao() ? $this->pagosNoMes($carteira, $meses) : null;

        foreach ($meses as $indice => $mes) {
            $receitas = (int) ($totais[self::RECEITAS[$indice]] ?? 0);
            $despesas = (int) ($totais[self::DESPESAS[$indice]] ?? 0);
            $acumulado += $receitas - $despesas;

            $evolucao[] = [
                'mes' => $mes->format('Y-m'),
                'receitas' => $receitas,
                'despesas' => $despesas,
                'acumulado' => $dividas === null ? $acumulado : ($dividas[$indice] ?? 0),
                ...($pagos === null ? [] : ['pago' => $pagos[$indice]]),
            ];
        }

        return $evolucao;
    }

    /**
     * Sum of the payments of the card's invoices made in each month, by payment date (RN-438), only
     * the user's part: the contacts' parts the author settled in the same payment are left out, as
     * the bars hold only the user's shares (RN-448).
     *
     * @param  non-empty-list<CarbonImmutable>  $meses
     * @return list<int>
     */
    private function pagosNoMes(Carteira $carteira, array $meses): array
    {
        $partesDosContatos = QuitacaoContato::query()
            ->where('origem', OrigemQuitacao::Autor->value)
            ->groupBy('pagamento_fatura_id')
            ->selectRaw('pagamento_fatura_id, sum(valor) as soma');

        $consulta = PagamentoFatura::query()
            ->join('faturas', 'faturas.id', '=', 'pagamentos_fatura.fatura_id')
            ->leftJoinSub($partesDosContatos, 'partes', 'partes.pagamento_fatura_id', '=', 'pagamentos_fatura.id')
            ->where('faturas.carteira_id', $carteira->id);

        foreach ($meses as $indice => $mes) {
            $consulta->selectRaw(
                'coalesce(sum(case when pagamentos_fatura.data >= ? and pagamentos_fatura.data < ? then pagamentos_fatura.valor - coalesce(partes.soma, 0) else 0 end), 0) as '.self::RECEITAS[$indice],
                [$mes->startOfMonth()->toDateString(), $mes->startOfMonth()->addMonth()->toDateString()],
            );
        }

        $totais = (array) $consulta->toBase()->first();

        return array_map(fn (int $indice): int => (int) ($totais[self::RECEITAS[$indice]] ?? 0), array_keys($meses));
    }
}
