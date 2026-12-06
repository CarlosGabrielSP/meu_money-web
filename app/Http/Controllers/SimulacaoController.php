<?php

namespace App\Http\Controllers;

use App\Actions\Cartoes\CalcularFaturas;
use App\Actions\Cartoes\FaturaDoMes;
use App\Actions\Cartoes\SaldosVinculados;
use App\Actions\Inicio\CalcularSaldos;
use App\Enums\TipoCarteira;
use App\Http\Requests\SimulacaoRequest;
use App\Models\Carteira;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Inertia\Inertia;
use Inertia\Response;

class SimulacaoController extends Controller
{
    /**
     * Data of the Início card for the chosen month of an own wallet or card (mirrors included) or
     * of an actively delegated one (RN-341, RN-345, RN-350): the balances of a common wallet, with the
     * earlier pending shares in the current month (RN-349), or the invoice of a card, which opens on
     * the month of its open invoice (RN-223). Simulations run in the browser and this route only
     * reads the data (RN-342). The card skin and background image go only to the owner of the wallet (RN-398, RN-399).
     */
    public function __invoke(
        SimulacaoRequest $request,
        CalcularSaldos $calcularSaldos,
        FaturaDoMes $faturaDoMes,
        CalcularFaturas $calcularFaturas,
        SaldosVinculados $saldosVinculados,
    ): Response {
        /** @var User $user */
        $user = $request->user();

        $carteiras = Carteira::query()
            ->where(fn (Builder $consulta) => $consulta
                ->where('user_id', $user->id)
                ->orWhereIn('id', $user->carteirasDelegadas()->select('carteiras.id')))
            ->with('user:id,name')
            ->orderBy('nome')
            ->orderBy('id')
            ->get(['id', 'user_id', 'nome', 'tipo', 'padrao', 'cor', 'skin', 'imagem_caminho', 'imagem_modo', 'updated_at']);

        $informada = $request->query('carteira');
        $comuns = $carteiras->where('tipo', TipoCarteira::Comum);
        $proprias = $comuns->where('user_id', $user->id);

        if (is_string($informada) && ctype_digit($informada)) {
            $carteira = $carteiras->find((int) $informada);
            abort_if($carteira === null, 404);
        } else {
            $carteira = $proprias->find($user->ultima_carteira_id)
                ?? $proprias->firstWhere('padrao', true)
                ?? $comuns->first()
                ?? $carteiras->first();
        }

        $doDono = $carteira !== null && $carteira->user_id === $user->id;
        $hoje = CarbonImmutable::today();
        $noCartao = $carteira?->isCartao() ?? false;
        $mes = match (true) {
            $request->mesInformado() => $request->mes(),
            $carteira !== null && $noCartao => $faturaDoMes->mesDaAberta($carteira, $hoje),
            default => $hoje->startOfMonth(),
        };
        $dono = $carteira?->user;
        // Invoice amounts of the owner's cards, computed once for the card and the linked wallet part.
        $faturas = $dono === null ? [] : $calcularFaturas->handle($dono, ate: $mes->endOfMonth());

        return Inertia::render('Simulacoes', [
            'carteiraId' => $carteira?->id,
            'skin' => $doDono ? $carteira->skin->value : null,
            'imagem' => $doDono ? $carteira->urlDaImagem() : null,
            'imagemModo' => $carteira?->imagem_modo->value,
            'mes' => $mes->format('Y-m'),
            'carteiras' => $carteiras->map(fn (Carteira $opcao): array => [
                'id' => $opcao->id,
                'nome' => $opcao->user_id === $user->id ? $opcao->nome : "{$opcao->nome} · de {$opcao->user->name}",
                'tipo' => $opcao->tipo->value,
                'cor' => $opcao->cor->value,
            ])->values(),
            'cartao' => $carteira !== null && $noCartao ? [
                'nome' => $carteira->nome,
                'autorDoEspelho' => Carteira::autorDoEspelho($carteira->id),
            ] : null,
            'saldos' => $carteira === null || $dono === null || $noCartao ? null : [
                ...$calcularSaldos->handle($dono, $carteira, $mes, $saldosVinculados->handle($dono, $mes, $faturas)),
                ...$calcularSaldos->pendentesDoMes($dono, $carteira, $mes, $hoje),
            ],
            'fatura' => $carteira !== null && $dono !== null && $noCartao ? $faturaDoMes->handle($dono, $carteira, $mes, $hoje, $faturas) : null,
            'hoje' => $hoje->toDateString(),
        ]);
    }
}
