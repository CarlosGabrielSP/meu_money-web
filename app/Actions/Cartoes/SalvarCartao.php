<?php

namespace App\Actions\Cartoes;

use App\Enums\CompetenciaFatura;
use App\Models\Cartao;
use App\Models\Carteira;
use App\Models\Cota;
use App\Models\Fatura;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SalvarCartao
{
    public function __construct(
        private AtribuirFaturas $atribuirFaturas,
        private Espelhos $espelhos,
    ) {}

    /**
     * Create a card: a wallet of type `cartao`, never the default, plus its row in `cartoes`
     * (RN-190, RN-191, DEC-084).
     *
     * @param  array{nome: string, cor: mixed, icone: mixed, skin: mixed, imagem_modo: mixed, tipo: mixed}  $carteira
     * @param  array{dia_vencimento: int, dias_fechamento: int, competencia: CompetenciaFatura, carteira_vinculada_id: int|null}  $dados
     */
    public function criar(User $user, array $carteira, array $dados): Carteira
    {
        return DB::transaction(function () use ($user, $carteira, $dados): Carteira {
            $nova = $user->carteiras()->create([...$carteira, 'padrao' => false]);
            $nova->cartao()->create($dados);

            return $nova;
        });
    }

    /**
     * Change the card data (RN-220, RN-229). A new due day or closing recalculates the dates of the
     * open and future invoices, edited ones included, which lose the edit, and their purchases change
     * invoice by date; closed invoices keep their dates (RN-392 item 7, DEC-124). The open invoice may
     * then close before today, but not on or before the closing of the invoice before it: that change
     * is refused. A new linked wallet goes to the open and future invoices; payments
     * already made keep their wallet. A new competence rule only renames the invoices; no data
     * changes (RN-253, CA-177.8). The mirrors of the card copy due day, closing days, competence rule
     * and invoice dates, and their shares move the same way (RN-238, CA-181.3). A mirror's own due
     * day, closing days and competence rule never change here (the request keeps them). A change that
     * would move a contact's settled share to another invoice is refused (RN-260).
     *
     * @param  array{dia_vencimento: int, dias_fechamento: int, competencia: CompetenciaFatura, carteira_vinculada_id: int|null}  $dados
     */
    public function atualizar(Carteira $carteira, array $dados): void
    {
        DB::transaction(function () use ($carteira, $dados): void {
            /** @var Cartao $cartao */
            $cartao = $carteira->cartao()->lockForUpdate()->firstOrFail();
            $hoje = CarbonImmutable::today();
            $abertaAntes = FaturasDoCartao::carregar($carteira)->aberta($hoje)->referencia;
            $cartao->fill($dados);
            $mudouDatas = $cartao->isDirty(['dia_vencimento', 'dias_fechamento']);
            $mudouCompetencia = $cartao->isDirty('competencia');
            $mudouVinculo = $cartao->isDirty('carteira_vinculada_id');
            $cartao->save();

            if ($mudouVinculo) {
                $carteira->faturas()->naoFechadas($hoje)->update(['carteira_vinculada_id' => $cartao->carteira_vinculada_id]);
            }

            if (! $mudouDatas) {
                if ($mudouCompetencia) {
                    $this->espelhos->copiarDatas($carteira);
                }

                return;
            }

            $cotas = [...$this->cotasNaoFechadas($carteira, $hoje), ...$this->espelhos->cotasNaoFechadas($carteira, $hoje)];

            $carteira->faturas()->naoFechadas($hoje)->get()->each(function (Fatura $fatura) use ($cartao): void {
                $fatura->forceFill([
                    'fechamento' => $cartao->fechamentoPadrao($fatura->referencia),
                    'vencimento' => $cartao->vencimentoPadrao($fatura->referencia),
                    'datas_editadas' => false,
                ])->save();
            });

            $this->garantirOrdem($carteira, $abertaAntes);
            $this->espelhos->copiarDatas($carteira);
            $this->atribuirFaturas->handle($cotas, campoDaQuitacao: 'dia_vencimento');
        });
    }

    /**
     * The recalculated open invoice closes after the invoice before it, which kept its dates (RN-392
     * item 7). Otherwise the change is refused and rolled back.
     *
     * @throws ValidationException
     */
    private function garantirOrdem(Carteira $carteira, CarbonImmutable $abertaAntes): void
    {
        $calendario = FaturasDoCartao::carregar($carteira);
        $aberta = $calendario->daReferencia($abertaAntes);

        if ($aberta->fechamento->lessThanOrEqualTo($calendario->anterior($aberta)->fechamento)) {
            throw ValidationException::withMessages([
                'dia_vencimento' => 'Com esse vencimento e fechamento, a fatura aberta fecharia fora de ordem. Escolha outros dias.',
            ]);
        }
    }

    /**
     * Shares of the card outside closed invoices, taken before the dates change: only they may move
     * (RN-220, RN-392 item 7).
     *
     * @return list<int>
     */
    private function cotasNaoFechadas(Carteira $carteira, CarbonImmutable $hoje): array
    {
        return array_values(Cota::query()
            ->where('carteira_id', $carteira->id)
            ->where(fn (Builder $query) => $query->whereNull('fatura_id')->orWhereHas('fatura', fn (Builder $fatura) => $fatura->naoFechadas($hoje)))
            ->pluck('id')
            ->all());
    }
}
