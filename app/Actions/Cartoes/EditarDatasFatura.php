<?php

namespace App\Actions\Cartoes;

use App\Models\Cartao;
use App\Models\Carteira;
use App\Models\Cota;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EditarDatasFatura
{
    public function __construct(
        private AtribuirFaturas $atribuirFaturas,
        private Espelhos $espelhos,
    ) {}

    /**
     * Change closing and due date of any invoice, closed ones included (RN-193, RN-392, DEC-124). The
     * closing stays after the previous closing and before the next one, the due date stays between
     * the due dates of the previous and the next invoice, and the due date is not before the closing.
     * The invoice is marked as edited (R2) until the card's days change (RN-392 item 7), and
     * purchases move between invoices by date. The mirrors of the card copy the new dates and their
     * shares move the same way (RN-238); a mirror's own dates never change (CA-181.4). A change that
     * would move a contact's settled share to another invoice is refused (RN-260).
     *
     * @throws ValidationException
     */
    public function handle(Carteira $cartao, CarbonImmutable $referencia, CarbonImmutable $fechamento, CarbonImmutable $vencimento): void
    {
        DB::transaction(function () use ($cartao, $referencia, $fechamento, $vencimento): void {
            $calendario = FaturasDoCartao::carregar($cartao);
            $this->impedirNoEspelho($calendario);
            $fatura = $calendario->daReferencia($referencia);

            $faturaAnterior = $calendario->anterior($fatura);
            $faturaProxima = $calendario->proxima($fatura);
            $anterior = $faturaAnterior->fechamento;
            $proximo = $faturaProxima->fechamento;

            if ($fechamento->lessThanOrEqualTo($anterior) || $fechamento->greaterThanOrEqualTo($proximo)) {
                throw ValidationException::withMessages([
                    'fechamento' => "O fechamento precisa ficar entre {$anterior->format('d/m/Y')} e {$proximo->format('d/m/Y')}.",
                ]);
            }

            if ($vencimento->lessThan($fechamento)) {
                throw ValidationException::withMessages(['vencimento' => 'O vencimento não pode ser antes do fechamento.']);
            }

            $vencimentoAnterior = $faturaAnterior->vencimento;
            $vencimentoProximo = $faturaProxima->vencimento;

            if ($vencimento->lessThanOrEqualTo($vencimentoAnterior) || $vencimento->greaterThanOrEqualTo($vencimentoProximo)) {
                throw ValidationException::withMessages([
                    'vencimento' => "O vencimento precisa ficar entre {$vencimentoAnterior->format('d/m/Y')} e {$vencimentoProximo->format('d/m/Y')}.",
                ]);
            }

            $cotas = $this->cotasQuePodemMudar($cartao, $fatura->fechamento, $fechamento);

            $fatura->fill(['fechamento' => $fechamento, 'vencimento' => $vencimento]);
            $fatura->datas_editadas = true;
            $fatura->save();

            $this->espelhos->copiarDatas($cartao);
            $this->atribuirFaturas->handle($cotas, campoDaQuitacao: 'fechamento');
        });
    }

    /**
     * Shares of the card and its mirrors dated between the old and the new closing: only they change
     * invoice (RN-192). Taken before the dates change.
     *
     * @return list<int>
     */
    private function cotasQuePodemMudar(Carteira $cartao, CarbonImmutable $antes, CarbonImmutable $depois): array
    {
        [$de, $ate] = $antes->lessThan($depois) ? [$antes, $depois] : [$depois, $antes];

        return array_values(Cota::query()
            ->where(fn (Builder $doCartao) => $doCartao
                ->where('carteira_id', $cartao->id)
                ->orWhereIn('carteira_id', Cartao::query()->where('cartao_origem_id', $cartao->id)->select('carteira_id')))
            ->whereHas('lancamento', fn (Builder $lancamento) => $lancamento
                ->whereDate('data', '>', $de->toDateString())
                ->whereDate('data', '<=', $ate->toDateString()))
            ->pluck('id')
            ->all());
    }

    /**
     * A mirror follows the dates of the author's card (RN-203, RN-238, CA-181.4).
     *
     * @throws ValidationException
     */
    private function impedirNoEspelho(FaturasDoCartao $calendario): void
    {
        if ($calendario->origem === null) {
            return;
        }

        $autor = Carteira::autorDoEspelho($calendario->cartao->carteira_id);

        throw ValidationException::withMessages([
            'fechamento' => "Definidos pelo cartão de {$autor}.",
        ]);
    }
}
