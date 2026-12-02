<?php

namespace App\Actions\Cartoes;

use App\Models\Cartao;
use App\Models\Fatura;
use App\Models\User;

class CartoesDoFormulario
{
    /**
     * What the entry form needs to tell the invoice of a date in each card of the user (RN-192, nota
     * 07): due day and closing days for the default dates, and the stored invoices whose dates differ
     * from the defaults, closed ones included (RN-392): those edited one by one and closed ones kept
     * from before a change of the card days. Two queries whatever the number of cards. A member gets
     * only the owner's cards delegated to the member, passed as wallet ids (RN-321, RN-331).
     *
     * @param  list<int>|null  $somenteCarteiras  wallet ids to keep; null keeps every card of the user
     * @return array<int, array{diaVencimento: int, diasFechamento: int, foraDoPadrao: list<array{referencia: string, fechamento: string, vencimento: string}>}> by card wallet id
     */
    public function handle(User $user, ?array $somenteCarteiras = null): array
    {
        $cartoes = Cartao::query()
            ->whereHas('carteira', fn ($carteira) => $carteira->where('user_id', $user->id))
            ->when($somenteCarteiras !== null, fn ($cartoes) => $cartoes->whereIn('carteira_id', $somenteCarteiras))
            ->get();

        if ($cartoes->isEmpty()) {
            return [];
        }

        $faturas = Fatura::query()
            ->whereIn('carteira_id', $cartoes->pluck('carteira_id'))
            ->get(['carteira_id', 'referencia', 'fechamento', 'vencimento'])
            ->groupBy('carteira_id');

        return $cartoes->mapWithKeys(fn (Cartao $cartao): array => [$cartao->carteira_id => [
            'diaVencimento' => $cartao->dia_vencimento,
            'diasFechamento' => $cartao->dias_fechamento,
            'foraDoPadrao' => array_values($faturas->get($cartao->carteira_id, collect())
                ->reject(fn (Fatura $fatura): bool => $fatura->fechamento->equalTo($cartao->fechamentoPadrao($fatura->referencia))
                    && $fatura->vencimento->equalTo($cartao->vencimentoPadrao($fatura->referencia)))
                ->map(fn (Fatura $fatura): array => [
                    'referencia' => $fatura->referencia->format('Y-m'),
                    'fechamento' => $fatura->fechamento->toDateString(),
                    'vencimento' => $fatura->vencimento->toDateString(),
                ])
                ->all()),
        ]])->all();
    }
}
