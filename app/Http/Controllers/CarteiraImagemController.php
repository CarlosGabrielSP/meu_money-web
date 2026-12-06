<?php

namespace App\Http\Controllers;

use App\Models\Carteira;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CarteiraImagemController extends Controller
{
    /**
     * The card background image, only for the owner of the wallet; a member or anyone else gets 403
     * (RN-399 item 7, CA-225.6). The URL carries the update time, so the browser may keep it.
     */
    public function __invoke(Carteira $carteira): StreamedResponse
    {
        Gate::authorize('view', $carteira);

        abort_if($carteira->imagem_caminho === null || ! Storage::disk('local')->exists($carteira->imagem_caminho), 404);

        return Storage::disk('local')->response($carteira->imagem_caminho, headers: [
            'Content-Type' => 'image/webp',
            'Cache-Control' => 'private, max-age=31536000, immutable',
        ]);
    }
}
