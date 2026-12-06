<?php

namespace App\Actions\Relatorio;

use App\Models\Carteira;
use App\Models\User;
use Carbon\CarbonImmutable;

class Previsao
{
    /**
     * How many months after the current one the forecast shows (RN-184).
     */
    public const int MESES = 6;

    /**
     * Fewer months than this make no chart, as in the evolution (RN-431, RN-441).
     */
    public const int MINIMO_DO_GRAFICO = 3;

    public function __construct(private EvolucaoMensal $evolucaoMensal) {}

    /**
     * Estimated income, expenses, result and accumulated balance of the months after the current one,
     * only from the existing entries, and the first month with a negative balance. Independent of the
     * period (RN-184). The chart over the list shows as many months as the period, from 3 on, so it
     * gets its own list, which may be longer than the forecast (RN-441).
     * A card shows its debt and has no negative month to highlight (RN-227, R7).
     *
     * @return array{meses: list<array{mes: string, receitas: int, despesas: int, resultado: int, acumulado: int}>, primeiroNegativo: string|null, grafico: list<array{mes: string, receitas: int, despesas: int, resultado: int, acumulado: int}>}
     */
    public function handle(User $user, Carteira $carteira, CarbonImmutable $hoje, int $mesesDoGrafico = 0): array
    {
        $meses = array_map(
            fn (int $indice): CarbonImmutable => $hoje->startOfMonth()->addMonthsNoOverflow($indice),
            range(1, max(self::MESES, $mesesDoGrafico)),
        );

        $previsao = array_map(fn (array $mes): array => [
            'mes' => $mes['mes'],
            'receitas' => $mes['receitas'],
            'despesas' => $mes['despesas'],
            'resultado' => $mes['receitas'] - $mes['despesas'],
            'acumulado' => $mes['acumulado'],
        ], $this->evolucaoMensal->handle($user, $carteira, $meses));

        $grafico = $mesesDoGrafico >= self::MINIMO_DO_GRAFICO ? array_slice($previsao, 0, $mesesDoGrafico) : [];
        $previsao = array_slice($previsao, 0, self::MESES);

        $negativo = $carteira->isCartao() ? null : array_find($previsao, fn (array $mes): bool => $mes['acumulado'] < 0);

        return [
            'meses' => $previsao,
            'primeiroNegativo' => $negativo['mes'] ?? null,
            'grafico' => $grafico,
        ];
    }
}
