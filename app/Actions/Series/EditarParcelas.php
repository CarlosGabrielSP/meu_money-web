<?php

namespace App\Actions\Series;

use App\Actions\Cartoes\AtribuirFaturas;
use App\Actions\Lancamentos\SalvarLancamento;
use App\Actions\Rateio\AplicarRateio;
use App\Enums\EscopoSerie;
use App\Enums\ModoRateio;
use App\Enums\TipoLancamento;
use App\Models\Cota;
use App\Models\Lancamento;
use App\Models\Parcelamento;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Throwable;

class EditarParcelas
{
    public function __construct(
        private SalvarLancamento $salvarLancamento,
        private AplicarRateio $aplicarRateio,
        private AtribuirFaturas $atribuirFaturas,
    ) {}

    /**
     * Edit an installment with a scope (RF-053).
     *
     * "Esta" changes only the open installment (CA-053.1). The other scopes apply description, amount,
     * category, wallet, due day and split to the pending installments of the scope and to the model
     * (RN-053, RN-054, RN-084), never to executed ones (RN-049); date, note, status and attachment stay
     * on the open installment (RN-138). Type and periodicity never change (RN-055). An installment with
     * a participant share already executed keeps its amount and split (RN-085, CA-072.5). Shares
     * and the model moved to another wallet leave their group (RN-130); participants keep the group
     * of their model share (RN-127). In a card, a closed invoice does not count as executed (RN-392).
     * Moved shares then follow their wallet's invoices (RN-228).
     *
     * A member passes the wallets delegated to them: only installments with the author's share in
     * those wallets change, and the model changes only when its wallet is one of them (RN-278, RN-291).
     * Returns the ids of the installments changed, for the who-acted record (RN-293), and the
     * partial-operation warning, or null when every part of the edit was applied (RN-461).
     *
     * @param  array{tipo: TipoLancamento, descricao: string, valor: int, data: string, categoria_id: int, carteira_id: int, observacao: string|null, executado: bool|null, rateio?: array{modo: ModoRateio, participantes: list<array{user_id: int, percentual: string|null, valor: int|null}>}|null}  $dados
     * @param  list<int>|null  $carteiras  wallets delegated to the member acting; null for the author
     * @return array{alteradas: list<int>, aviso: string|null}
     *
     * @throws Throwable
     */
    public function handle(User $autor, Lancamento $parcela, EscopoSerie $escopo, array $dados, ?int $diaVencimento, ?UploadedFile $anexo = null, ?array $carteiras = null): array
    {
        /** @var Parcelamento $serie */
        $serie = $parcela->parcelamento;
        $dados['tipo'] = $serie->tipo;

        if ($escopo === EscopoSerie::Esta) {
            $this->salvarLancamento->handle($autor, $dados, $anexo, $parcela);

            return ['alteradas' => [$parcela->id], 'aviso' => null];
        }

        $diaVencimento ??= $serie->dia_vencimento;
        $cotas = $parcela->cotas()->get();
        Cota::marcarQuitadas($cotas);
        $cotaAberta = $cotas->firstWhere('user_id', $parcela->user_id);
        $abertaExecutada = $cotaAberta !== null && $cotaAberta->executado;
        $dataOriginal = $parcela->data;
        $dadosDaAberta = $dados;

        if ($abertaExecutada) {
            $dadosDaAberta = [
                ...$dados,
                'descricao' => $parcela->descricao,
                'categoria_id' => $cotaAberta->categoria_id,
                'carteira_id' => $cotaAberta->carteira_id,
            ];
        }

        $abertaComParteTravada = ! $abertaExecutada && $this->participanteExecutou($parcela, $cotas->all());

        if ($abertaExecutada || $abertaComParteTravada) {
            $dadosDaAberta = [...$dadosDaAberta, 'valor' => $parcela->valor, 'rateio' => $this->rateioAtual($parcela, $cotas->all())];
        }

        if ($dadosDaAberta['data'] === $dataOriginal->toDateString() && ! $abertaExecutada) {
            $dadosDaAberta['data'] = Parcelamento::noDia($dataOriginal, $diaVencimento)->toDateString();
        }

        // A settled contact part refused by a new due day shows on that field (RN-263).
        $campoDaQuitacao = $diaVencimento !== $serie->dia_vencimento ? 'dia_vencimento' : 'data';

        $alteradas = [$parcela->id];
        $pagas = 0;
        $semParteDoAutor = 0;
        $comParteTravada = 0;
        $foraDasCarteiras = 0;

        $this->salvarLancamento->handle(
            $autor,
            $dadosDaAberta,
            $anexo,
            $parcela,
            function (Lancamento $aberta) use ($serie, $escopo, $dados, $diaVencimento, $campoDaQuitacao, $carteiras, &$alteradas, &$pagas, &$semParteDoAutor, &$comParteTravada, &$foraDasCarteiras): void {
                $diaAnterior = $serie->dia_vencimento;
                $rateio = $dados['rateio'] ?? null;

                if ($carteiras === null || in_array($serie->carteira_id, $carteiras, true)) {
                    $gruposDoModelo = $serie->cotas()->pluck('grupo_id', 'user_id');

                    $serie->update([
                        'grupo_id' => $serie->carteira_id === $dados['carteira_id'] ? $serie->grupo_id : null,
                        'descricao' => $dados['descricao'],
                        'valor_parcela' => $dados['valor'],
                        'categoria_id' => $dados['categoria_id'],
                        'carteira_id' => $dados['carteira_id'],
                        'dia_vencimento' => $diaVencimento,
                        'modo_rateio' => $rateio['modo'] ?? null,
                    ]);
                    $serie->cotas()->delete();

                    foreach ($rateio['participantes'] ?? [] as $participante) {
                        $serie->cotas()->create([...$participante, 'grupo_id' => $gruposDoModelo[$participante['user_id']] ?? null]);
                    }
                }

                $doEscopo = fn () => $serie->lancamentos()
                    ->whereKeyNot($aberta->id)
                    ->when($escopo === EscopoSerie::Proximas, fn ($query) => $query->where('numero_parcela', '>', $aberta->numero_parcela));
                $nasCarteiras = fn () => $doEscopo()->when($carteiras !== null, fn ($query) => $query->doAutorNasCarteiras($carteiras ?? []));

                $pendentes = $nasCarteiras()
                    ->pendentesDoAutor()
                    ->with('cotas')
                    ->get();
                $alteradas = [$aberta->id, ...$pendentes->modelKeys()];
                $noEscopo = $nasCarteiras()->pluck('id')->all();
                $travadasSemParteDoAutor = $nasCarteiras()->travadosSemParteDoAutor()->pluck('id')->all();
                $semParteDoAutor = count($travadasSemParteDoAutor);
                $pagas = count(array_diff($noEscopo, $pendentes->modelKeys(), $travadasSemParteDoAutor));
                $foraDasCarteiras = $carteiras === null ? 0 : max(0, $doEscopo()->count() - count($noEscopo));
                Cota::marcarQuitadas($pendentes->flatMap->cotas);

                Lancamento::query()->whereKey($pendentes->modelKeys())->update(['descricao' => $dados['descricao']]);
                Cota::query()->whereIn('lancamento_id', $pendentes->modelKeys())->where('user_id', $serie->user_id)
                    ->where('carteira_id', '!=', $dados['carteira_id'])
                    ->update(['grupo_id' => null]);
                Cota::query()->whereIn('lancamento_id', $pendentes->modelKeys())->where('user_id', $serie->user_id)->update([
                    'categoria_id' => $dados['categoria_id'],
                    'carteira_id' => $dados['carteira_id'],
                ]);

                $simples = $rateio === null
                    ? $pendentes->filter(fn (Lancamento $pendente): bool => $pendente->modo_rateio === null)->modelKeys()
                    : [];

                Lancamento::query()->whereKey($simples)->update(['valor' => $dados['valor']]);
                Cota::query()->whereIn('lancamento_id', $simples)->update(['valor' => $dados['valor']]);

                foreach ($pendentes as $pendente) {
                    if ($diaVencimento !== $diaAnterior) {
                        $pendente->data = Parcelamento::noDia($pendente->data, $diaVencimento);
                    }

                    if (in_array($pendente->id, $simples, true)) {
                        if ($pendente->isDirty()) {
                            $pendente->save();
                        }
                    } elseif (! $this->participanteExecutou($pendente, $pendente->cotas->all())) {
                        $pendente->valor = $dados['valor'];
                        $pendente->save();

                        $this->aplicarRateio->handle($pendente, $rateio['modo'] ?? null, $rateio['participantes'] ?? [], [
                            'carteira_id' => $dados['carteira_id'],
                            'categoria_id' => $dados['categoria_id'],
                            'executado' => null,
                        ]);
                    } else {
                        $pendente->save();
                        $comParteTravada++;
                    }
                }

                $this->atribuirFaturas->porLancamentos([$aberta->id, ...$pendentes->modelKeys()], campoDaQuitacao: $campoDaQuitacao);
            },
            $campoDaQuitacao,
        );

        $modeloMantido = $carteiras !== null && ! in_array($serie->carteira_id, $carteiras, true);

        return [
            'alteradas' => $alteradas,
            'aviso' => $this->aviso($serie->tipo, $abertaExecutada || $abertaComParteTravada ? $dataOriginal->format('d/m') : null, $abertaExecutada, $pagas, $semParteDoAutor, $comParteTravada, $foraDasCarteiras, $modeloMantido),
        ];
    }

    /**
     * What the mass edit left unchanged and why, or null when nothing was left out (RN-461 item 2).
     * "Paga" or "recebida" follows the series type (DEC-093).
     */
    private function aviso(TipoLancamento $tipo, ?string $dataDaAtual, bool $abertaExecutada, int $pagas, int $semParteDoAutor, int $comParteTravada, int $foraDasCarteiras, bool $modeloMantido): ?string
    {
        $executada = $tipo->executadaNaInterface();
        $participantePagou = 'um participante já '.($tipo === TipoLancamento::Receita ? 'recebeu' : 'pagou').' a parte dele';
        $marcacao = $tipo === TipoLancamento::Receita ? 'recebimento' : 'pagamento';
        $frases = [];

        if ($dataDaAtual !== null) {
            $frases[] = $abertaExecutada
                ? "A parcela de {$dataDaAtual} não teve descrição, valor, categoria, carteira e divisão alterados porque já está {$executada}. Desmarque o {$marcacao} para alterá-la."
                : "A parcela de {$dataDaAtual} manteve valor e divisão porque {$participantePagou}.";
        }

        if ($pagas > 0) {
            $frases[] = $pagas === 1 ? "1 parcela já {$executada} não mudou." : "{$pagas} parcelas já {$executada}s não mudaram.";
        }

        if ($semParteDoAutor > 0) {
            $frases[] = $semParteDoAutor === 1
                ? "1 parcela não mudou porque {$participantePagou}."
                : "{$semParteDoAutor} parcelas não mudaram porque {$participantePagou}.";
        }

        if ($comParteTravada > 0) {
            $frases[] = $comParteTravada === 1
                ? "1 parcela manteve valor e divisão porque {$participantePagou}."
                : "{$comParteTravada} parcelas mantiveram valor e divisão porque {$participantePagou}.";
        }

        if ($foraDasCarteiras > 0) {
            $frases[] = $foraDasCarteiras === 1
                ? '1 parcela em carteira não delegada a você não mudou.'
                : "{$foraDasCarteiras} parcelas em carteiras não delegadas a você não mudaram.";
        }

        if ($modeloMantido) {
            $frases[] = 'O modelo da série não mudou, então as parcelas futuras seguem os dados antigos.';
        }

        return $frases === [] ? null : implode(' ', [...$frases, 'As demais parcelas foram atualizadas.']);
    }

    /**
     * A participant executed their share or their part was settled (RN-085, RN-250). A closed card
     * invoice does not count (RN-392).
     *
     * @param  array<int, Cota>  $cotas
     */
    private function participanteExecutou(Lancamento $parcela, array $cotas): bool
    {
        return collect($cotas)->contains(fn (Cota $cota): bool => $cota->user_id !== $parcela->user_id && $cota->isTravada());
    }

    /**
     * The split the installment has now, so an installment that cannot be recalculated keeps it.
     *
     * @param  array<int, Cota>  $cotas
     * @return array{modo: ModoRateio, participantes: list<array{user_id: int, percentual: string|null, valor: int|null}>}|null
     */
    private function rateioAtual(Lancamento $parcela, array $cotas): ?array
    {
        if ($parcela->modo_rateio === null) {
            return null;
        }

        return [
            'modo' => $parcela->modo_rateio,
            'participantes' => array_values(collect($cotas)->sortBy('id')->map(fn (Cota $cota): array => [
                'user_id' => $cota->user_id,
                'percentual' => $cota->percentual,
                'valor' => $cota->valor,
            ])->all()),
        ];
    }
}
