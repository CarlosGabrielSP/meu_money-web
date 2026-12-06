<?php

namespace App\Actions\Relatorio;

use App\Models\Carteira;
use App\Models\Cota;
use App\Models\User;
use Carbon\CarbonImmutable;

class MaioresLancamentos
{
    /**
     * How many of the largest expenses the report lists (RN-456).
     */
    public const int QUANTIDADE = 5;

    /**
     * The user's largest expense shares in the wallet in the period, with the share of the
     * expenses they sum (RN-456): largest first, then the latest date, then the latest entry. Card purchases count on the due date of their invoice.
     *
     * @return array{itens: list<array{id: int, descricao: string, data: string, categoria: string, parcela: string|null, valor: int}>, soma: int, percentual: float|null}
     */
    public function handle(User $user, Carteira $carteira, CarbonImmutable $inicio, CarbonImmutable $fim): array
    {
        $doPeriodo = fn () => Cota::query()
            ->naCarteiraPorVencimento($carteira)
            ->where('cotas.user_id', $user->id)
            ->where('lancamentos.tipo', 'despesa')
            ->whereRaw(Cota::DATA_EFETIVA.' >= ?', [$inicio->toDateString()])
            ->whereRaw(Cota::DATA_EFETIVA.' < ?', [$fim->toDateString()]);

        $total = (int) $doPeriodo()->sum('cotas.valor');

        $itens = $doPeriodo()
            ->join('categorias', 'categorias.id', '=', 'cotas.categoria_id')
            ->leftJoin('parcelamentos', 'parcelamentos.id', '=', 'lancamentos.parcelamento_id')
            ->orderByDesc('cotas.valor')
            ->orderByDesc('lancamentos.data')
            ->orderByDesc('lancamentos.id')
            ->limit(self::QUANTIDADE)
            ->selectRaw('lancamentos.id, lancamentos.descricao, lancamentos.data, lancamentos.numero_parcela, parcelamentos.total_parcelas, categorias.nome as categoria, cotas.valor')
            ->toBase()
            ->get()
            ->map(fn (object $linha): array => [
                'id' => (int) $linha->id,
                'descricao' => (string) $linha->descricao,
                'data' => substr((string) $linha->data, 0, 10),
                'categoria' => (string) $linha->categoria,
                'parcela' => $linha->total_parcelas !== null ? $linha->numero_parcela.'/'.$linha->total_parcelas : null,
                'valor' => (int) $linha->valor,
            ])
            ->all();

        $soma = (int) array_sum(array_column($itens, 'valor'));

        return ['itens' => array_values($itens), 'soma' => $soma, 'percentual' => Porcentagem::de($soma, $total)];
    }
}
