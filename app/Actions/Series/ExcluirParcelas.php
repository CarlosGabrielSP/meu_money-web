<?php

namespace App\Actions\Series;

use App\Actions\Lancamentos\RemoverLancamentos;
use App\Enums\EscopoSerie;
use App\Enums\TipoLancamento;
use App\Models\Lancamento;
use App\Models\Parcelamento;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ExcluirParcelas
{
    public function __construct(private RemoverLancamentos $removerLancamentos) {}

    /**
     * Delete installments with a scope (RF-054).
     *
     * "Esta" removes only the open installment, also one in a closed card invoice (RN-392). The other scopes remove only pending installments
     * (RN-056); numbers are never reused (RN-057). "Esta e próximas" on a recurring series ends it on
     * the installment date. A series left without installments is removed (CA-054.4); otherwise
     * "todas" ends a recurring series on the last executed installment (RN-139).
     *
     * A member passes the wallets delegated to them: the other scopes remove only installments with
     * the author's share in those wallets, and the series ends only when its model wallet is one of
     * them (RN-278, RN-291).
     *
     * Returns the partial-operation warning, or null when every installment of the scope was
     * removed (RN-461).
     *
     * @param  list<int>|null  $carteiras  wallets delegated to the member acting; null for the author
     *
     * @throws ValidationException
     */
    public function handle(Lancamento $parcela, EscopoSerie $escopo, ?array $carteiras = null): ?string
    {
        /** @var Parcelamento $serie */
        $serie = $parcela->parcelamento;
        $atualPaga = false;
        $pagas = 0;
        $semParteDoAutor = 0;
        $foraDasCarteiras = 0;
        $serieMantida = false;

        $anexos = DB::transaction(function () use ($parcela, $serie, $escopo, $carteiras, &$atualPaga, &$pagas, &$semParteDoAutor, &$foraDasCarteiras, &$serieMantida): array {
            if ($escopo === EscopoSerie::Esta) {
                $anexos = $this->removerLancamentos->handle(new Collection([$parcela]));
            } else {
                $doEscopo = fn () => $serie->lancamentos()
                    ->when($escopo === EscopoSerie::Proximas, fn ($query) => $query->where('numero_parcela', '>=', $parcela->numero_parcela));
                $nasCarteiras = fn () => $doEscopo()->when($carteiras !== null, fn ($query) => $query->doAutorNasCarteiras($carteiras ?? []));

                $pendentes = $nasCarteiras()->pendentesDoAutor()->get();
                $noEscopo = $nasCarteiras()->pluck('id')->all();
                $travadasSemParteDoAutor = $nasCarteiras()->travadosSemParteDoAutor()->pluck('id')->all();
                $semParteDoAutor = count($travadasSemParteDoAutor);
                $pagasNoEscopo = array_diff($noEscopo, $pendentes->modelKeys(), $travadasSemParteDoAutor);
                $atualPaga = in_array($parcela->id, $pagasNoEscopo, true);
                $pagas = count($pagasNoEscopo) - ($atualPaga ? 1 : 0);
                $foraDasCarteiras = $carteiras === null ? 0 : $doEscopo()->count() - count($noEscopo);

                $anexos = $this->removerLancamentos->handle($pendentes, somentePendentes: true);
            }

            $ultimaRestante = $serie->lancamentos()->max('data');
            $encerra = $carteiras === null || in_array($serie->carteira_id, $carteiras, true);

            if ($ultimaRestante === null) {
                $serie->delete();
            } elseif (! $encerra) {
                $serieMantida = $escopo !== EscopoSerie::Esta && $serie->isRecorrente();

                return $anexos;
            } elseif ($serie->isRecorrente() && $escopo === EscopoSerie::Proximas) {
                $serie->update(['encerrado_em' => $parcela->data->toDateString()]);
            } elseif ($serie->isRecorrente() && $escopo === EscopoSerie::Todas) {
                $serie->update(['encerrado_em' => substr((string) $ultimaRestante, 0, 10)]);
            }

            return $anexos;
        });

        Storage::disk('local')->delete($anexos);

        return $this->aviso($serie->tipo, $atualPaga ? $parcela->data->format('d/m') : null, $pagas, $semParteDoAutor, $foraDasCarteiras, $serieMantida);
    }

    /**
     * What the mass deletion kept and why, or null when nothing was kept (RN-461 item 3). "Paga" or
     * "recebida" follows the series type (DEC-093).
     */
    private function aviso(TipoLancamento $tipo, ?string $dataDaAtualPaga, int $pagas, int $semParteDoAutor, int $foraDasCarteiras, bool $serieMantida): ?string
    {
        $executada = $tipo->executadaNaInterface();
        $participantePagou = 'um participante já '.($tipo === TipoLancamento::Receita ? 'recebeu' : 'pagou').' a parte dele';
        $frases = [];

        if ($dataDaAtualPaga !== null) {
            $frases[] = "A parcela de {$dataDaAtualPaga} não foi excluída porque já está {$executada}.";
        }

        if ($pagas > 0) {
            $frases[] = $pagas === 1 ? "1 parcela já {$executada} não foi excluída." : "{$pagas} parcelas já {$executada}s não foram excluídas.";
        }

        if ($semParteDoAutor > 0) {
            $frases[] = $semParteDoAutor === 1
                ? "1 parcela não foi excluída porque {$participantePagou}."
                : "{$semParteDoAutor} parcelas não foram excluídas porque {$participantePagou}.";
        }

        if ($foraDasCarteiras > 0) {
            $frases[] = $foraDasCarteiras === 1
                ? '1 parcela em carteira não delegada a você não foi excluída.'
                : "{$foraDasCarteiras} parcelas em carteiras não delegadas a você não foram excluídas.";
        }

        if ($serieMantida) {
            $frases[] = 'A série não foi encerrada, então novas parcelas continuam sendo geradas.';
        }

        return $frases === [] ? null : implode(' ', [...$frases, 'As demais parcelas foram excluídas.']);
    }
}
