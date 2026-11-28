<?php

namespace App\Http\Requests;

use App\Concerns\EscolheMes;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Query string of the Simulador (RN-341, RN-345). An invalid month falls back to the current one, as
 * on Início; the controller resolves the wallet.
 */
class SimulacaoRequest extends FormRequest
{
    use EscolheMes;

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [];
    }
}
