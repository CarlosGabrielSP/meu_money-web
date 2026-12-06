<?php

namespace App\Actions\Relatorio;

use App\Models\Carteira;
use App\Models\Cota;
use App\Models\User;
use Carbon\CarbonImmutable;

class OrigemDaVariacao
{
    /**
     * Where the change of the user's expenses against the previous period came from: installment
     * series that ended, new installment series, installments that go on, recurring and one-off
     * expenses (draft, demo). One grouped query for both periods; card purchases count on the due
     * date of their invoice (RN-199, RN-209).
     *
     * @return array{anterior: int, atual: int, terminaram: array{valor: int, quantidade: int}, novas: array{valor: int, quantidade: int}, continuam: int, recorrentes: int, avista: int}
     */
    public function handle(User $user, Carteira $carteira, CarbonImmutable $inicioAnterior, CarbonImmutable $inicio, CarbonImmutable $fim): array
    {
        $linhas = Cota::query()
            ->naCarteiraPorVencimento($carteira)
            ->leftJoin('parcelamentos', 'parcelamentos.id', '=', 'lancamentos.parcelamento_id')
            ->where('cotas.user_id', $user->id)
            ->where('lancamentos.tipo', 'despesa')
            ->whereRaw(Cota::DATA_EFETIVA.' >= ?', [$inicioAnterior->toDateString()])
            ->whereRaw(Cota::DATA_EFETIVA.' < ?', [$fim->toDateString()])
            ->groupBy('parcelamentos.id', 'parcelamentos.total_parcelas')
            ->selectRaw('parcelamentos.id, parcelamentos.total_parcelas')
            ->selectRaw('coalesce(sum(case when '.Cota::DATA_EFETIVA.' >= ? then cotas.valor else 0 end), 0) as atual', [$inicio->toDateString()])
            ->selectRaw('coalesce(sum(case when '.Cota::DATA_EFETIVA.' < ? then cotas.valor else 0 end), 0) as anterior', [$inicio->toDateString()])
            ->toBase()
            ->get();

        $origem = [
            'anterior' => 0,
            'atual' => 0,
            'terminaram' => ['valor' => 0, 'quantidade' => 0],
            'novas' => ['valor' => 0, 'quantidade' => 0],
            'continuam' => 0,
            'recorrentes' => 0,
            'avista' => 0,
        ];

        foreach ($linhas as $linha) {
            $atual = (int) $linha->atual;
            $anterior = (int) $linha->anterior;
            $origem['atual'] += $atual;
            $origem['anterior'] += $anterior;

            if ($linha->id === null) {
                $origem['avista'] += $atual - $anterior;
            } elseif ($linha->total_parcelas === null) {
                $origem['recorrentes'] += $atual - $anterior;
            } elseif ($atual === 0) {
                $origem['terminaram']['valor'] -= $anterior;
                $origem['terminaram']['quantidade']++;
            } elseif ($anterior === 0) {
                $origem['novas']['valor'] += $atual;
                $origem['novas']['quantidade']++;
            } else {
                $origem['continuam'] += $atual - $anterior;
            }
        }

        return $origem;
    }
}
