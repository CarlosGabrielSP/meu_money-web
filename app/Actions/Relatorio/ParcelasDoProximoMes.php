<?php

namespace App\Actions\Relatorio;

use App\Enums\Periodicidade;
use App\Models\Carteira;
use App\Models\Cota;
use App\Models\User;
use Carbon\CarbonImmutable;

class ParcelasDoProximoMes
{
    /**
     * Installments of the user's shares around the end of the period (RN-450, RN-452): how much the
     * month right after the period already has in installments, and the series whose last
     * installment falls in the last month of the period, which leave the next month; only monthly
     * series, since the others are not paid every month (RN-452 item 2). One grouped
     * query; card purchases count on the due date of their invoice (RN-199, RN-209).
     *
     * @return array{mes: string, comprometido: array{valor: int, quantidade: int}, terminam: array{valor: int, quantidade: int}}
     */
    public function handle(User $user, Carteira $carteira, CarbonImmutable $fim): array
    {
        $ultimoMes = $fim->subMonth();
        $proximoMes = $fim->addMonth();

        $linhas = Cota::query()
            ->naCarteiraPorVencimento($carteira)
            ->join('parcelamentos', 'parcelamentos.id', '=', 'lancamentos.parcelamento_id')
            ->where('cotas.user_id', $user->id)
            ->where('lancamentos.tipo', 'despesa')
            ->whereNotNull('parcelamentos.total_parcelas')
            ->whereRaw(Cota::DATA_EFETIVA.' >= ?', [$ultimoMes->toDateString()])
            ->groupBy('parcelamentos.id', 'parcelamentos.periodicidade')
            ->havingRaw('min('.Cota::DATA_EFETIVA.') < ?', [$proximoMes->toDateString()])
            ->selectRaw('parcelamentos.id, parcelamentos.periodicidade')
            ->selectRaw('coalesce(sum(case when '.Cota::DATA_EFETIVA.' < ? then cotas.valor else 0 end), 0) as no_ultimo_mes', [$fim->toDateString()])
            ->selectRaw('coalesce(sum(case when '.Cota::DATA_EFETIVA.' >= ? and '.Cota::DATA_EFETIVA.' < ? then cotas.valor else 0 end), 0) as no_proximo_mes', [$fim->toDateString(), $proximoMes->toDateString()])
            ->selectRaw('max('.Cota::DATA_EFETIVA.') as ultima')
            ->toBase()
            ->get();

        $parcelas = [
            'mes' => $fim->format('Y-m'),
            'comprometido' => ['valor' => 0, 'quantidade' => 0],
            'terminam' => ['valor' => 0, 'quantidade' => 0],
        ];

        foreach ($linhas as $linha) {
            if ((int) $linha->no_proximo_mes > 0) {
                $parcelas['comprometido']['valor'] += (int) $linha->no_proximo_mes;
                $parcelas['comprometido']['quantidade']++;
            }

            $mensal = $linha->periodicidade === Periodicidade::Mensal->value;

            if ($mensal && substr((string) $linha->ultima, 0, 10) < $fim->toDateString() && (int) $linha->no_ultimo_mes > 0) {
                $parcelas['terminam']['valor'] += (int) $linha->no_ultimo_mes;
                $parcelas['terminam']['quantidade']++;
            }
        }

        return $parcelas;
    }
}
