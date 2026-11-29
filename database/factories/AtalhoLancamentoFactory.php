<?php

namespace Database\Factories;

use App\Enums\TipoCategoria;
use App\Enums\TipoLancamento;
use App\Models\AtalhoLancamento;
use App\Models\Categoria;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AtalhoLancamento>
 */
class AtalhoLancamentoFactory extends Factory
{
    /**
     * Define the model's default state: an expense category of the same user, first in the order.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'categoria_id' => fn (array $attributes) => Categoria::factory()->create([
                'user_id' => $attributes['user_id'],
                'tipo' => TipoCategoria::Despesa,
            ])->id,
            'tipo' => TipoLancamento::Despesa,
            'ordem' => 1,
        ];
    }
}
