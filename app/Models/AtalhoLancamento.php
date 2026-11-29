<?php

namespace App\Models;

use App\Enums\TipoLancamento;
use Carbon\CarbonImmutable;
use Database\Factories\AtalhoLancamentoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A quick entry pinned by the user, with one type and a position (RN-360, DEC-120).
 *
 * @property int $id
 * @property int $user_id
 * @property int $categoria_id
 * @property TipoLancamento $tipo
 * @property int $ordem
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read User $user
 * @property-read Categoria $categoria
 */
#[Fillable(['categoria_id', 'tipo', 'ordem'])]
class AtalhoLancamento extends Model
{
    /** @use HasFactory<AtalhoLancamentoFactory> */
    use HasFactory;

    protected $table = 'atalhos_lancamento';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tipo' => TipoLancamento::class,
            'ordem' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Categoria, $this>
     */
    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class);
    }
}
