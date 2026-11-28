<?php

namespace App\Http\Requests;

use App\Concerns\EscolheCarteira;
use App\Concerns\EscolheMes;
use App\Enums\TipoLancamento;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Query string of the main screen (RN-115). Invalid values fall back to defaults instead of failing,
 * except a wallet of another user (CA-080.4).
 */
class InicioRequest extends FormRequest
{
    use EscolheCarteira;
    use EscolheMes;

    /**
     * A member opens a delegated wallet on the home screen (RN-279, CA-203.1).
     */
    protected function habilidadeDaCarteira(): string
    {
        return 'operar';
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * List filters; unknown values are ignored (RN-094).
     *
     * @return array{tipo: string|null, categoria: int|null, status: string|null, compartilhado: string|null}
     */
    public function filtros(): array
    {
        $tipo = $this->query('tipo');
        $categoria = $this->query('categoria');
        $status = $this->query('status');
        $compartilhado = $this->query('compartilhado');

        return [
            'tipo' => is_string($tipo) && TipoLancamento::tryFrom($tipo) !== null ? $tipo : null,
            'categoria' => is_string($categoria) && ctype_digit($categoria) ? (int) $categoria : null,
            'status' => in_array($status, ['executado', 'pendente'], true) ? $status : null,
            'compartilhado' => in_array($compartilhado, ['sim', 'nao'], true) ? $compartilhado : null,
        ];
    }
}
