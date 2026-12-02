<?php

namespace App\Actions\Cartoes;

use App\Models\Cartao;
use App\Models\Cota;
use App\Models\Fatura;
use App\Models\QuitacaoContato;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class AtribuirFaturas
{
    public function __construct(private Espelhos $espelhos) {}

    /**
     * Bring the invoice and status of shares in line with their wallet and date, inside the caller's
     * transaction (RN-192, RN-194, RN-228).
     *
     * A share in a card enters the invoice of its date, created when needed with the current linked
     * wallet, and has no status. A share that left a card loses its invoice and gets the status by
     * date (RN-013). A closed invoice is no exception: shares enter, leave and change it like any
     * other (RN-392). A contact's share whose part was settled never changes invoice (RN-250, RN-260,
     * RN-263): the change fails with the message of RN-258 on the field $campoDaQuitacao;
     * $permitirQuitadas lifts this when the card is deleted (RN-234, RN-235) or the account (RN-248,
     * RN-268).
     *
     * @param  iterable<int>  $cotaIds
     *
     * @throws ValidationException
     */
    public function handle(iterable $cotaIds, string $campoDaQuitacao = 'data', bool $permitirQuitadas = false): void
    {
        $ids = collect($cotaIds)->values()->all();

        if ($ids === []) {
            return;
        }

        $cotas = Cota::query()
            ->whereKey($ids)
            ->with(['lancamento:id,tipo,data', 'fatura', 'carteira:id,tipo', 'user:id,name'])
            ->get()
            ->filter(fn (Cota $cota): bool => $cota->carteira->isCartao() || $cota->fatura_id !== null);

        if ($cotas->isEmpty()) {
            return;
        }

        Cota::marcarQuitadas($cotas);
        $quitadas = [];

        $calendarios = $this->calendarios($cotas);
        $agora = CarbonImmutable::now();

        foreach ($cotas as $cota) {
            if (! $cota->carteira->isCartao()) {
                $executado = $cota->lancamento->tipo->executadoPorPadrao($cota->lancamento->data, $agora);
                $cota->forceFill(['fatura_id' => null, 'executado' => $executado, 'executado_em' => $executado ? $agora : null])->save();

                continue;
            }

            $atual = $cota->fatura;
            $calendario = $calendarios[$cota->carteira_id];
            $alvo = $calendario->daData($cota->lancamento->data);

            if (! $permitirQuitadas && $atual !== null && $cota->isQuitada() && ! $alvo->referencia->equalTo($atual->referencia)) {
                $quitadas[] = $cota->user->name;

                continue;
            }

            $alvo = $calendario->salvar($alvo);
            $cota->forceFill(['fatura_id' => $alvo->id, 'executado' => false, 'executado_em' => null])->save();
        }

        if ($quitadas !== []) {
            throw ValidationException::withMessages([$campoDaQuitacao => QuitacaoContato::mensagemDeTrava($quitadas)]);
        }
    }

    /**
     * The same for every share of the entries, after the contact shares follow the entry's wallet into
     * or out of the mirrors (RN-203, RN-254). Mirrors left without shares and payments are deleted
     * (RN-237, RN-261 c).
     *
     * @param  iterable<int>  $lancamentoIds
     *
     * @throws ValidationException
     */
    public function porLancamentos(iterable $lancamentoIds, string $campoDaQuitacao = 'data'): void
    {
        $ids = collect($lancamentoIds)->values()->all();
        $deixadas = $this->espelhos->acompanharLancamentos($ids);

        $this->handle(Cota::query()->whereIn('lancamento_id', $ids)->pluck('id'), $campoDaQuitacao);

        $this->espelhos->excluirVazios($deixadas);
    }

    /**
     * The invoices of every card the shares are in, loaded once.
     *
     * @param  Collection<int, Cota>  $cotas
     * @return array<int, FaturasDoCartao> by card wallet id
     */
    private function calendarios(Collection $cotas): array
    {
        $cartoes = $cotas->filter(fn (Cota $cota): bool => $cota->carteira->isCartao())->pluck('carteira_id')->unique()->values()->all();
        $dados = Cartao::query()->whereIn('carteira_id', $cartoes)->get();
        $origens = $dados->pluck('cartao_origem_id')->filter()->unique()->diff($cartoes)->values()->all();
        $dados = $dados->concat(Cartao::query()->whereIn('carteira_id', $origens)->get())->keyBy('carteira_id');
        $faturas = Fatura::query()->whereIn('carteira_id', $dados->keys()->all())->get()->groupBy('carteira_id');
        $calendarios = [];

        // Origin cards first, so each mirror shares the calendar of its origin (RN-238).
        foreach ($dados->sortBy(fn (Cartao $cartao): int => $cartao->cartao_origem_id === null ? 0 : 1) as $cartao) {
            $calendarios[$cartao->carteira_id] = new FaturasDoCartao(
                $cartao,
                $faturas->get($cartao->carteira_id, collect()),
                $cartao->cartao_origem_id === null ? null : $calendarios[$cartao->cartao_origem_id] ?? null,
            );
        }

        return $calendarios;
    }
}
