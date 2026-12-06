<?php

use App\Enums\SkinCarteira;
use App\Models\Carteira;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->dono = User::factory()->create(['name' => 'Carlos']);
    $this->carteira = Carteira::factory()->for($this->dono)->padrao()->create(['nome' => 'Casa', 'skin' => SkinCarteira::Faixas]);
});

it('CA-224.1 offers the six card skins and creates a wallet with the plain one', function () {
    $this->actingAs($this->dono)->get(route('carteiras.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('skins', ['simples', 'faixas', 'linhas', 'pontos', 'circulos', 'textura'])
            ->where('carteiras.0.skin', 'faixas'));

    $this->actingAs($this->dono)->post(route('carteiras.store'), ['nome' => 'Nova'])->assertSessionHasNoErrors();

    expect(Carteira::query()->where('nome', 'Nova')->sole()->skin)->toBe(SkinCarteira::Simples);
});

it('CA-224.2 saves a skin from the list and refuses any other', function () {
    $this->actingAs($this->dono)
        ->put(route('carteiras.update', $this->carteira), ['nome' => 'Casa', 'skin' => 'pontos'])
        ->assertSessionHasNoErrors();

    expect($this->carteira->fresh()->skin)->toBe(SkinCarteira::Pontos);

    $this->actingAs($this->dono)
        ->put(route('carteiras.update', $this->carteira), ['nome' => 'Casa', 'skin' => 'xadrez'])
        ->assertSessionHasErrors('skin');

    expect($this->carteira->fresh()->skin)->toBe(SkinCarteira::Pontos);
});

it('CA-224.3 sends the skin to the owner on Início and Simulador', function () {
    $this->actingAs($this->dono)->get(route('home', ['carteira' => $this->carteira->id]))
        ->assertInertia(fn (Assert $page) => $page->where('carteira.skin', 'faixas'));

    $this->actingAs($this->dono)->get(route('simulacoes', ['carteira' => $this->carteira->id]))
        ->assertInertia(fn (Assert $page) => $page->where('skin', 'faixas'));
});

it('CA-224.4 never sends the skin to a member of the wallet', function () {
    $membro = User::factory()->create();
    Carteira::factory()->for($membro)->padrao()->create();
    delegarCarteira($this->carteira, $membro);

    $this->actingAs($membro)->get(route('home', ['carteira' => $this->carteira->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('carteira.id', $this->carteira->id)
            ->where('carteira.skin', null));

    $this->actingAs($membro)->get(route('simulacoes', ['carteira' => $this->carteira->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('carteiraId', $this->carteira->id)
            ->where('skin', null));
});

it('CA-224.5 forbids a member from changing the skin', function () {
    $membro = User::factory()->create();
    delegarCarteira($this->carteira, $membro);

    $this->actingAs($membro)
        ->put(route('carteiras.update', $this->carteira), ['nome' => 'Casa', 'skin' => 'linhas'])
        ->assertForbidden();

    expect($this->carteira->fresh()->skin)->toBe(SkinCarteira::Faixas);
});

it('CA-224.6 keeps the skin when the form does not send it', function () {
    $this->dono->forceFill(['modo_simples' => true])->save();
    $cartao = cartaoDe($this->dono, 'Nubank', $this->carteira);
    $cartao->update(['skin' => SkinCarteira::Textura]);

    $this->actingAs($this->dono)
        ->put(route('carteiras.update', $cartao), ['nome' => 'Nubank', 'dia_vencimento' => 10, 'carteira_vinculada_id' => $this->carteira->id])
        ->assertSessionHasNoErrors();

    expect($cartao->fresh()->skin)->toBe(SkinCarteira::Textura);
});
