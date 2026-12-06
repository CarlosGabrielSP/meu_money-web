<?php

namespace App\Models;

use App\Enums\CorCarteira;
use App\Enums\IconeCarteira;
use App\Enums\ModoImagemCarteira;
use App\Enums\SkinCarteira;
use App\Enums\TipoCarteira;
use Carbon\CarbonImmutable;
use Database\Factories\CarteiraFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property int $user_id
 * @property string $nome
 * @property TipoCarteira $tipo
 * @property bool $padrao
 * @property CorCarteira $cor
 * @property IconeCarteira $icone
 * @property SkinCarteira $skin
 * @property string|null $imagem_caminho
 * @property ModoImagemCarteira $imagem_modo
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Cartao|null $cartao
 */
#[Fillable(['nome', 'tipo', 'padrao', 'cor', 'icone', 'skin', 'imagem_modo'])]
class Carteira extends Model
{
    /** @use HasFactory<CarteiraFactory> */
    use HasFactory;

    public const int LIMITE_NOME = 20;

    /**
     * Defaults matching the database, so a wallet built in memory is a common one (RN-190).
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'tipo' => 'comum',
        'skin' => 'simples',
        'imagem_modo' => 'veu',
    ];

    /**
     * A deleted wallet takes its card background image along, once the deletion is committed
     * (RN-399 item 8, CA-225.7). This also covers the mirrors deleted with an author's card.
     */
    protected static function booted(): void
    {
        static::deleted(function (Carteira $carteira): void {
            $caminho = $carteira->imagem_caminho;

            if ($caminho !== null) {
                DB::afterCommit(fn () => Storage::disk('local')->delete($caminho));
            }
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tipo' => TipoCarteira::class,
            'padrao' => 'boolean',
            'cor' => CorCarteira::class,
            'icone' => IconeCarteira::class,
            'skin' => SkinCarteira::class,
            'imagem_modo' => ModoImagemCarteira::class,
        ];
    }

    /**
     * Address of the card background image, which changes with the update time so a new image is
     * never served from the browser cache; null without an image (RN-399).
     */
    public function urlDaImagem(): ?string
    {
        if ($this->imagem_caminho === null) {
            return null;
        }

        return route('carteiras.imagem', ['carteira' => $this->id, 'v' => $this->updated_at?->getTimestamp()]);
    }

    /**
     * Skin and background image of the card, only for the owner; a member sees the plain card in the
     * wallet color (RN-398, RN-399).
     *
     * @return array{skin: string|null, imagem: string|null, imagemModo: string|null}
     */
    public function aparenciaDoCard(bool $doDono): array
    {
        return [
            'skin' => $doDono ? $this->skin->value : null,
            'imagem' => $doDono ? $this->urlDaImagem() : null,
            'imagemModo' => $doDono ? $this->imagem_modo->value : null,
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
     * @return HasMany<Cota, $this>
     */
    public function cotas(): HasMany
    {
        return $this->hasMany(Cota::class);
    }

    /**
     * @return HasMany<Parcelamento, $this>
     */
    public function parcelamentos(): HasMany
    {
        return $this->hasMany(Parcelamento::class);
    }

    /**
     * @return HasMany<Grupo, $this>
     */
    public function grupos(): HasMany
    {
        return $this->hasMany(Grupo::class);
    }

    /**
     * Card data, only for a wallet of type `cartao` (DEC-084).
     *
     * @return HasOne<Cartao, $this>
     */
    public function cartao(): HasOne
    {
        return $this->hasOne(Cartao::class);
    }

    /**
     * The contacts' mirrors of an author's card (RN-203).
     *
     * @return HasMany<Cartao, $this>
     */
    public function espelhos(): HasMany
    {
        return $this->hasMany(Cartao::class, 'cartao_origem_id');
    }

    /**
     * Invoices of a card (RN-192).
     *
     * @return HasMany<Fatura, $this>
     */
    public function faturas(): HasMany
    {
        return $this->hasMany(Fatura::class);
    }

    /**
     * Members and member invitations of a delegated wallet (RN-269, RN-270).
     *
     * @return HasMany<CarteiraMembro, $this>
     */
    public function membros(): HasMany
    {
        return $this->hasMany(CarteiraMembro::class);
    }

    /**
     * The user is an accepted member of this wallet and its owner is active (RN-272, RN-284).
     */
    public function isDelegadaA(User $user): bool
    {
        return $this->user_id !== $user->id && $user->carteirasDelegadas()->whereKey($this->id)->exists();
    }

    public function isCartao(): bool
    {
        return $this->tipo === TipoCarteira::Cartao;
    }

    /**
     * Whether the wallet is a contact's mirror of an author's card (RN-203).
     */
    public function isEspelho(): bool
    {
        return $this->isCartao() && $this->cartao?->cartao_origem_id !== null;
    }

    /**
     * Name of the author whose card the wallet mirrors; null when it is no mirror (RN-203).
     */
    public static function autorDoEspelho(mixed $carteiraId): ?string
    {
        if (! is_numeric($carteiraId)) {
            return null;
        }

        $nome = User::query()
            ->join('carteiras', 'carteiras.user_id', '=', 'users.id')
            ->join('cartoes', 'cartoes.cartao_origem_id', '=', 'carteiras.id')
            ->where('cartoes.carteira_id', (int) $carteiraId)
            ->value('users.name');

        return is_string($nome) ? $nome : null;
    }
}
