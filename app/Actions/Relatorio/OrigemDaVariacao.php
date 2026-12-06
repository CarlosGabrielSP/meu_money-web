<?php

namespace App\Actions\Relatorio;

use App\Models\Carteira;
use App\Models\Cota;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;

class OrigemDaVariacao
{
    /**
     * Where the change of the user's expenses against the previous period came from: installment
     * series whose last installment is in the previous period (ended), whose first installment is in
     * this period (new), the other installment series, recurring and one-off expenses (RN-451). One
     * grouped query: the shares of both periods plus every share of the installment series, for
     * their first and last installment. Card purchases count on the due date of their invoice
     * (RN-199, RN-209).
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
            ->where(fn (Builder $query) => $query
                ->whereNotNull('parcelamentos.total_parcelas')
                ->orWhere(fn (Builder $doPeriodo) => $doPeriodo
                    ->whereRaw(Cota::DATA_EFETIVA.' >= ?', [$inicioAnterior->toDateString()])
                    ->whereRaw(Cota::DATA_EFETIVA.' < ?', [$fim->toDateString()])))
            ->groupBy('parcelamentos.id', 'parcelamentos.total_parcelas')
            ->selectRaw('parcelamentos.id, parcelamentos.total_parcelas')
            ->selectRaw('coalesce(sum(case when '.Cota::DATA_EFETIVA.' >= ? and '.Cota::DATA_EFETIVA.' < ? then cotas.valor else 0 end), 0) as atual', [$inicio->toDateString(), $fim->toDateString()])
            ->selectRaw('coalesce(sum(case when '.Cota::DATA_EFETIVA.' >= ? and '.Cota::DATA_EFETIVA.' < ? then cotas.valor else 0 end), 0) as anterior', [$inicioAnterior->toDateString(), $inicio->toDateString()])
            ->selectRaw('min('.Cota::DATA_EFETIVA.') as primeira')
            ->selectRaw('max('.Cota::DATA_EFETIVA.') as ultima')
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

            if ($atual === 0 && $anterior === 0) {
                continue;
            }

            $origem['atual'] += $atual;
            $origem['anterior'] += $anterior;

            if ($linha->id === null) {
                $origem['avista'] += $atual - $anterior;
            } elseif ($linha->total_parcelas === null) {
                $origem['recorrentes'] += $atual - $anterior;
            } elseif (substr((string) $linha->primeira, 0, 10) >= $inicio->toDateString()) {
                $origem['novas']['valor'] += $atual;
                $origem['novas']['quantidade']++;
            } elseif (substr((string) $linha->ultima, 0, 10) < $inicio->toDateString()) {
                $origem['terminaram']['valor'] -= $anterior;
                $origem['terminaram']['quantidade']++;
            } else {
                $origem['continuam'] += $atual - $anterior;
            }
        }

        return $origem;
    }
}
