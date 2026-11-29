<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\LancamentosRapidosUpdateRequest;
use App\Models\AtalhoLancamento;
use App\Models\Categoria;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class LancamentosRapidosController extends Controller
{
    /**
     * The categories the user may pin and the current pinned list (RN-360).
     */
    public function edit(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('settings/LancamentosRapidos', [
            'categorias' => Categoria::query()
                ->visiveisPara($user)
                ->orderBy('nome')
                ->get(['id', 'nome', 'tipo', 'icone'])
                ->map(fn (Categoria $categoria): array => [
                    'id' => $categoria->id,
                    'nome' => $categoria->nome,
                    'tipo' => $categoria->tipo->value,
                    'icone' => $categoria->icone->value,
                ]),
            'atalhos' => $user->atalhosLancamento()
                ->get(['categoria_id', 'tipo'])
                ->map(fn (AtalhoLancamento $atalho): array => [
                    'categoriaId' => $atalho->categoria_id,
                    'tipo' => $atalho->tipo->value,
                ]),
        ]);
    }

    /**
     * Replace the pinned list with the one sent, in its order; an empty list goes back to the
     * automatic quick entries (RN-360).
     */
    public function update(LancamentosRapidosUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();

        DB::transaction(function () use ($request, $user): void {
            $user->atalhosLancamento()->delete();

            foreach ($request->atalhos() as $indice => $atalho) {
                $user->atalhosLancamento()->create([...$atalho, 'ordem' => $indice + 1]);
            }
        });

        return to_route('lancamentos-rapidos.edit');
    }
}
