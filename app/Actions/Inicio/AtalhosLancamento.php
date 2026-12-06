<?php

namespace App\Actions\Inicio;

use App\Models\AtalhoLancamento;
use App\Models\Categoria;
use App\Models\User;

class AtalhosLancamento
{
    /**
     * How many quick entries Início shows: the pinned ones first, filled with the automatic ones
     * (RN-351, RN-360).
     */
    public const int NO_INICIO = 4;

    /**
     * The user's first 4 pinned quick entries in their order, filled up to 4 with the automatic ones
     * not pinned; with none pinned, the automatic ones alone (RN-360, DEC-120). Pins stored beyond the
     * 4th, from the old limit of 8, stay stored but do not show.
     *
     * @return list<array{id: int, nome: string, icone: string, tipo: string}>
     */
    public function handle(User $user): array
    {
        $fixados = array_values($user->atalhosLancamento()
            ->with('categoria:id,nome,icone')
            ->limit(self::NO_INICIO)
            ->get()
            ->map(fn (AtalhoLancamento $atalho): array => [
                'id' => $atalho->categoria_id,
                'nome' => $atalho->categoria->nome,
                'icone' => $atalho->categoria->icone->value,
                'tipo' => $atalho->tipo->value,
            ])
            ->all());
        $faltam = self::NO_INICIO - count($fixados);

        if ($faltam <= 0) {
            return $fixados;
        }

        return [...$fixados, ...$this->automaticos($user, $faltam, array_column($fixados, 'id'))];
    }

    /**
     * The most used categories in the user's single entries, with the type of the latest entry
     * (RN-351), leaving out the pinned ones.
     *
     * @param  list<int>  $excluidas
     * @return list<array{id: int, nome: string, icone: string, tipo: string}>
     */
    private function automaticos(User $user, int $quantidade, array $excluidas): array
    {
        $frequencias = Categoria::query()
            ->whereIn('categorias.id', Categoria::query()->visiveisPara($user)->select('id'))
            ->join('cotas', 'cotas.categoria_id', '=', 'categorias.id')
            ->join('lancamentos', 'lancamentos.id', '=', 'cotas.lancamento_id')
            ->where('cotas.user_id', $user->id)
            ->where('lancamentos.user_id', $user->id)
            ->whereNull('lancamentos.parcelamento_id')
            ->whereNotIn('categorias.id', $excluidas)
            ->where(fn ($query) => $query->where('categorias.tipo', 'ambos')->orWhereColumn('categorias.tipo', 'lancamentos.tipo'))
            ->select('categorias.id', 'categorias.nome', 'categorias.icone')
            ->selectRaw('count(*) as frequencia, max(lancamentos.id) as ultimo_id')
            ->groupBy('categorias.id', 'categorias.nome', 'categorias.icone')
            ->orderByDesc('frequencia')
            ->orderBy('categorias.id')
            ->limit($quantidade)
            ->toBase();

        return array_values(Categoria::query()
            ->fromSub($frequencias, 'atalhos')
            ->join('lancamentos', 'lancamentos.id', '=', 'atalhos.ultimo_id')
            ->orderByDesc('atalhos.frequencia')
            ->orderBy('atalhos.id')
            ->get(['atalhos.id', 'atalhos.nome', 'atalhos.icone', 'lancamentos.tipo'])
            ->map(fn (Categoria $atalho): array => [
                'id' => $atalho->id,
                'nome' => $atalho->nome,
                'icone' => $atalho->icone->value,
                'tipo' => $atalho->tipo->value,
            ])
            ->all());
    }
}
