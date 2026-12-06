<?php

namespace App\Http\Requests\Settings;

use App\Actions\Inicio\AtalhosLancamento;
use App\Enums\TipoLancamento;
use App\Models\Categoria;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class LancamentosRapidosUpdateRequest extends FormRequest
{
    /**
     * The whole pinned list in the user's order, up to 4, each category once with one type; an empty
     * list goes back to the automatic quick entries (RN-360).
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'atalhos' => ['present', 'array', 'max:'.AtalhosLancamento::NO_INICIO],
            'atalhos.*.categoria_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists(Categoria::class, 'id')->where(
                    fn (QueryBuilder $query) => $query->where(fn (QueryBuilder $query) => $query->whereNull('user_id')->orWhere('user_id', $this->user()?->id)),
                ),
            ],
            'atalhos.*.tipo' => ['required', Rule::enum(TipoLancamento::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'atalhos.max' => 'Fixe no máximo '.AtalhosLancamento::NO_INICIO.' categorias. Remova as que passam disso para salvar.',
        ];
    }

    /**
     * Each type must fit its category: a "Ambos" category takes either (RN-033, RN-360).
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $categorias = Categoria::query()->whereKey(collect($this->atalhos())->pluck('categoria_id'))->get()->keyBy('id');

            foreach ($this->atalhos() as $indice => $atalho) {
                $categoria = $categorias->get($atalho['categoria_id']);

                if ($categoria !== null && ! $categoria->tipo->aceita($atalho['tipo'])) {
                    $validator->errors()->add("atalhos.{$indice}.tipo", 'Este tipo não combina com a categoria.');
                }
            }
        }];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'atalhos' => 'lançamentos rápidos',
            'atalhos.*.categoria_id' => 'categoria',
            'atalhos.*.tipo' => 'tipo',
        ];
    }

    /**
     * The validated list, in order.
     *
     * @return list<array{categoria_id: int, tipo: TipoLancamento}>
     */
    public function atalhos(): array
    {
        /** @var array<int, array{categoria_id: int|string, tipo: string}> $atalhos */
        $atalhos = $this->input('atalhos', []);

        return array_map(fn (array $atalho): array => [
            'categoria_id' => (int) $atalho['categoria_id'],
            'tipo' => TipoLancamento::from($atalho['tipo']),
        ], array_values($atalhos));
    }
}
