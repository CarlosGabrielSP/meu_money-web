<?php

namespace App\Http\Requests\Carteiras;

use App\Enums\CompetenciaFatura;
use App\Enums\CorCarteira;
use App\Enums\IconeCarteira;
use App\Enums\ModoImagemCarteira;
use App\Enums\SkinCarteira;
use App\Enums\TipoCarteira;
use App\Models\Cartao;
use App\Models\Carteira;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;

class SalvarCarteiraRequest extends FormRequest
{
    /**
     * Creating is open to any user; updating only to the owner (RN-001).
     */
    public function authorize(): bool
    {
        $carteira = $this->carteiraAtual();

        return $carteira === null || ($this->user()?->can('update', $carteira) ?? false);
    }

    /**
     * The type is chosen only on create and never changes (RN-190, CA-161.1). Card fields apply only
     * to a card (CA-160.5): due day 1 to 31, closing 1 to 25 days before it, the invoice competence
     * rule and an optional linked wallet that is a common wallet of the user (RN-191, RN-253,
     * CA-160.3, CA-160.4, CA-177.8). The simple mode never changes the competence rule (RN-253).
     * A mirror keeps the due day, closing days and competence rule of the author's card and always has
     * a linked wallet (RN-205, RN-237, CA-181.4, CA-182.2).
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $cartao = $this->isCartao() ? [] : ['exclude'];
        $nomeAtual = $this->carteiraAtual()?->nome;
        $nomeManteve = $nomeAtual !== null && $this->input('nome') === $nomeAtual;
        $limiteNome = $nomeManteve ? max(Carteira::LIMITE_NOME, mb_strlen($nomeAtual)) : Carteira::LIMITE_NOME;
        $nome = ['required', 'string', 'max:'.$limiteNome];

        if ($this->autorDoEspelho() !== null) {
            return [
                'nome' => $nome,
                'cor' => ['nullable', Rule::enum(CorCarteira::class)],
                'icone' => ['nullable', Rule::enum(IconeCarteira::class)],
                'skin' => ['nullable', Rule::enum(SkinCarteira::class)],
                ...$this->regrasDaImagem(),
                'tipo' => ['exclude'],
                'dia_vencimento' => ['prohibited'],
                'dias_fechamento' => ['prohibited'],
                'competencia' => ['prohibited'],
                'carteira_vinculada_id' => [
                    'required',
                    'integer',
                    Rule::exists(Carteira::class, 'id')
                        ->where('user_id', $this->user()?->id)
                        ->where('tipo', TipoCarteira::Comum->value),
                ],
            ];
        }

        return [
            'nome' => $nome,
            'cor' => ['nullable', Rule::enum(CorCarteira::class)],
            'icone' => ['nullable', Rule::enum(IconeCarteira::class)],
            'skin' => ['nullable', Rule::enum(SkinCarteira::class)],
            ...$this->regrasDaImagem(),
            'tipo' => $this->carteiraAtual() === null ? ['nullable', Rule::enum(TipoCarteira::class)] : ['exclude'],
            'dia_vencimento' => [...$cartao, 'required', 'integer', 'between:1,31'],
            'dias_fechamento' => [...$cartao, 'nullable', 'integer', 'between:1,25'],
            'competencia' => $this->user()?->modo_simples ? ['exclude'] : [...$cartao, 'nullable', Rule::enum(CompetenciaFatura::class)],
            'carteira_vinculada_id' => [
                ...$cartao,
                'nullable',
                'integer',
                Rule::exists(Carteira::class, 'id')
                    ->where('user_id', $this->user()?->id)
                    ->where('tipo', TipoCarteira::Comum->value),
            ],
        ];
    }

    /**
     * Validated wallet data. A missing color, icon or card skin gets the default on create,
     * `credit-card` for a card and `simples` for the skin (RN-009, RN-191, RN-398, CA-021.1), and
     * keeps the current value on update (CA-022.1, CA-224.6).
     *
     * @return array{nome: string, tipo: TipoCarteira, cor: CorCarteira|string, icone: IconeCarteira|string, skin: SkinCarteira|string, imagem_modo: ModoImagemCarteira|string}
     */
    public function dados(): array
    {
        $atual = $this->carteiraAtual();
        $tipo = $atual->tipo ?? $this->tipo();

        return [
            'nome' => $this->validated('nome'),
            'tipo' => $tipo,
            'cor' => $this->validated('cor') ?? $atual->cor ?? CorCarteira::Blue,
            'icone' => $this->validated('icone') ?? $atual->icone
                ?? ($tipo === TipoCarteira::Cartao ? IconeCarteira::CreditCard : IconeCarteira::Wallet),
            'skin' => $this->validated('skin') ?? $atual->skin ?? SkinCarteira::Simples,
            'imagem_modo' => $this->validated('imagem_modo') ?? $atual->imagem_modo ?? ModoImagemCarteira::Veu,
        ];
    }

    /**
     * New card background image, if one was sent (RN-399).
     */
    public function imagem(): ?UploadedFile
    {
        $imagem = $this->file('imagem');

        return $imagem instanceof UploadedFile ? $imagem : null;
    }

    /**
     * The owner asked to remove the image without sending a new one (RN-399, CA-225.3).
     */
    public function removerImagem(): bool
    {
        return $this->imagem() === null && $this->boolean('remover_imagem');
    }

    /**
     * Card background image: JPG, PNG or WebP by content, up to 5 MB, and how it sits on the card
     * (RN-399, RNF-033).
     *
     * @return array<string, array<mixed>>
     */
    private function regrasDaImagem(): array
    {
        return [
            'imagem' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'remover_imagem' => ['nullable', 'boolean'],
            'imagem_modo' => ['nullable', Rule::enum(ModoImagemCarteira::class)],
        ];
    }

    /**
     * Card data, or null for a common wallet. A missing closing or competence rule keeps the current
     * one, or the default on create: 10 days and `fechamento` (RN-191, RN-212, RN-253, DEC-085).
     *
     * @return array{dia_vencimento: int, dias_fechamento: int, competencia: CompetenciaFatura, carteira_vinculada_id: int|null}|null
     */
    public function cartao(): ?array
    {
        if (! $this->isCartao()) {
            return null;
        }

        $vinculada = $this->validated('carteira_vinculada_id');
        $atual = $this->carteiraAtual()?->cartao;

        if ($atual !== null && $this->autorDoEspelho() !== null) {
            return [
                'dia_vencimento' => $atual->dia_vencimento,
                'dias_fechamento' => $atual->dias_fechamento,
                'competencia' => $atual->competencia,
                'carteira_vinculada_id' => (int) $vinculada,
            ];
        }

        $fechamento = $this->validated('dias_fechamento');
        $competencia = $this->validated('competencia');

        return [
            'dia_vencimento' => (int) $this->validated('dia_vencimento'),
            'dias_fechamento' => $fechamento !== null
                ? (int) $fechamento
                : ($this->carteiraAtual()?->cartao->dias_fechamento ?? Cartao::DIAS_FECHAMENTO_PADRAO),
            'competencia' => $competencia !== null
                ? CompetenciaFatura::from($competencia)
                : ($this->carteiraAtual()?->cartao->competencia ?? CompetenciaFatura::Fechamento),
            'carteira_vinculada_id' => $vinculada === null ? null : (int) $vinculada,
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'icone' => 'ícone',
            'skin' => 'fundo do card',
            'imagem' => 'imagem de fundo',
            'imagem_modo' => 'jeito de aplicar a imagem',
            'dia_vencimento' => 'dia do vencimento',
            'dias_fechamento' => 'dias de fechamento',
            'competencia' => 'nome da fatura',
            'carteira_vinculada_id' => 'carteira que paga a fatura',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'imagem.mimes' => 'A imagem deve ser JPG, PNG ou WebP.',
            'imagem.max' => 'A imagem deve ter até 5 MB.',
            'dia_vencimento.between' => 'O dia do vencimento vai de 1 a 31.',
            'dias_fechamento.between' => 'O fechamento vai de 1 a 25 dias antes do vencimento.',
            'carteira_vinculada_id.exists' => 'Escolha uma carteira comum sua para pagar a fatura.',
            'carteira_vinculada_id.required' => 'Escolha uma carteira comum sua para pagar a fatura.',
            'dia_vencimento.prohibited' => "Definidos pelo cartão de {$this->autorDoEspelho()}.",
            'dias_fechamento.prohibited' => "Definidos pelo cartão de {$this->autorDoEspelho()}.",
            'competencia.prohibited' => "Definidos pelo cartão de {$this->autorDoEspelho()}.",
        ];
    }

    private function isCartao(): bool
    {
        return ($this->carteiraAtual()->tipo ?? $this->tipo()) === TipoCarteira::Cartao;
    }

    private function tipo(): TipoCarteira
    {
        return TipoCarteira::tryFrom((string) $this->input('tipo')) ?? TipoCarteira::Comum;
    }

    /**
     * Author of the card the edited wallet mirrors; null when it is no mirror. Queried once per request.
     */
    private function autorDoEspelho(): ?string
    {
        return once(function (): ?string {
            $carteira = $this->carteiraAtual();

            return $carteira === null ? null : Carteira::autorDoEspelho($carteira->id);
        });
    }

    private function carteiraAtual(): ?Carteira
    {
        $carteira = $this->route('carteira');

        return $carteira instanceof Carteira ? $carteira : null;
    }
}
