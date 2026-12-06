<?php

use App\Actions\Cartoes\AtribuirFaturas;
use App\Enums\StatusMembro;
use App\Models\Carteira;
use App\Models\Categoria;
use App\Models\Lancamento;
use App\Models\User;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

it('CA-218.1 opens the last common wallet or falls back to the default from a card', function (bool $ultimaEhCartao) {
    $user = User::factory()->create();
    $padrao = Carteira::factory()->for($user)->padrao()->create();
    $ultima = $ultimaEhCartao
        ? cartaoDe($user, 'Cartão', $padrao)
        : Carteira::factory()->for($user)->create();
    $user->forceFill(['ultima_carteira_id' => $ultima->id])->save();

    $this->actingAs($user)->get(route('simulacoes'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Simulacoes')
            ->where('carteiraId', $ultimaEhCartao ? $padrao->id : $ultima->id)
            ->has('carteiras', 2));
})->with([false, true]);

it('CA-218.2 CA-218.3 RN-350 opens a delegated common wallet with its owner balances for the current month', function () {
    $this->travelTo(CarbonImmutable::parse('2026-11-21 10:00'));
    $membro = User::factory()->create();
    $dono = User::factory()->create(['name' => 'Carlos']);
    $propria = Carteira::factory()->for($membro)->padrao()->create(['nome' => 'Minha carteira']);
    $compartilhada = Carteira::factory()->for($dono)->create(['nome' => 'Casa']);
    $pendente = Carteira::factory()->for($dono)->create();
    $cartao = cartaoDe($dono, 'Cartão', $compartilhada);
    delegarCarteira($compartilhada, $membro);
    delegarCarteira($pendente, $membro, StatusMembro::Pendente);
    delegarCarteira($cartao, $membro);
    $membro->forceFill(['ultima_carteira_id' => $propria->id])->save();
    $compartilhada->forceFill(['cor' => 'amber'])->save();
    $categoria = Categoria::factory()->for($dono)->create();

    lancamentoComCota($dono, $compartilhada, $categoria, ['tipo' => 'receita', 'data' => '2026-10-20', 'valor' => 10000], ['executado' => true]);
    lancamentoComCota($dono, $compartilhada, $categoria, ['tipo' => 'despesa', 'data' => '2026-11-24', 'valor' => 3000], ['executado' => false]);
    lancamentoComCota($dono, $compartilhada, $categoria, ['tipo' => 'despesa', 'data' => '2026-12-01', 'valor' => 2000], ['executado' => false]);

    $this->actingAs($membro)->get(route('simulacoes', ['carteira' => $compartilhada->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Simulacoes')
            ->where('carteiraId', $compartilhada->id)
            ->where('carteiras', [
                ['id' => $cartao->id, 'nome' => 'Cartão · de Carlos', 'tipo' => 'cartao', 'cor' => $cartao->cor->value],
                ['id' => $compartilhada->id, 'nome' => 'Casa · de Carlos', 'tipo' => 'comum', 'cor' => 'amber'],
                ['id' => $propria->id, 'nome' => 'Minha carteira', 'tipo' => 'comum', 'cor' => $propria->cor->value],
            ])
            ->where('saldos.acumulado', ['estimado' => 7000, 'atual' => 10000])
            ->where('saldos.pendentesAnteriores', 0)
            ->where('fatura', null));

    expect($membro->fresh()->ultima_carteira_id)->toBe($propria->id);
    $this->assertDatabaseCount(Lancamento::class, 3);
});

it('RN-345 uses the balances accumulated until the end of the month in the URL', function (string $mes, int $atual, int $estimado) {
    $this->travelTo(CarbonImmutable::parse('2026-11-21 10:00'));
    $user = User::factory()->create();
    $carteira = Carteira::factory()->for($user)->padrao()->create();
    $categoria = Categoria::factory()->for($user)->create();

    lancamentoComCota($user, $carteira, $categoria, ['tipo' => 'receita', 'data' => '2026-10-20', 'valor' => 10000], ['executado' => true]);
    lancamentoComCota($user, $carteira, $categoria, ['tipo' => 'despesa', 'data' => '2026-11-24', 'valor' => 3000], ['executado' => false]);
    lancamentoComCota($user, $carteira, $categoria, ['tipo' => 'despesa', 'data' => '2027-01-05', 'valor' => 2000], ['executado' => true]);

    $this->actingAs($user)->get(route('simulacoes', ['carteira' => $carteira->id, 'mes' => $mes]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('mes', $mes)
            ->where('saldos.acumulado', ['estimado' => $estimado, 'atual' => $atual]));
})->with([
    'month before any entry' => ['2026-09', 0, 0],
    'past month' => ['2026-10', 10000, 10000],
    'future month' => ['2027-01', 8000, 5000],
]);

it('RN-345 opens on the current month when the month is missing or invalid', function (?string $mes) {
    $this->travelTo(CarbonImmutable::parse('2026-11-21 10:00'));
    $user = User::factory()->create();
    Carteira::factory()->for($user)->padrao()->create();

    $this->actingAs($user)->get(route('simulacoes', array_filter(['mes' => $mes])))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('mes', '2026-11'));
})->with([null, '2026-13', 'abc']);

it('CA-218.2 gives no access to another wallet or a pending delegation', function (string $tipo) {
    $membro = User::factory()->create();
    $dono = User::factory()->create();
    $carteira = Carteira::factory()->for($dono)->create();

    if ($tipo === 'pendente') {
        delegarCarteira($carteira, $membro, StatusMembro::Pendente);
    }

    $this->actingAs($membro)->get(route('simulacoes', ['carteira' => $carteira->id]))
        ->assertNotFound();
})->with(['alheia', 'pendente']);

it('CA-218.2 shows an empty state when no wallet is available', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get(route('simulacoes'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('carteiraId', null)
            ->has('carteiras', 0)
            ->where('saldos', null)
            ->where('fatura', null));
});

it('RN-350 opens a card with the invoice of its open month and no balances', function (?string $mes, string $esperado, int $compras) {
    $this->travelTo(CarbonImmutable::parse('2026-11-21 10:00'));
    $user = User::factory()->create();
    Carteira::factory()->for($user)->padrao()->create();
    $cartao = cartaoDe($user, 'Nubank');
    $categoria = Categoria::factory()->for($user)->create();
    $compra = lancamentoComCota($user, $cartao, $categoria, ['tipo' => 'despesa', 'data' => '2026-11-15', 'valor' => 5000]);
    app(AtribuirFaturas::class)->porLancamentos([$compra->id]);

    $this->actingAs($user)->get(route('simulacoes', array_filter(['carteira' => $cartao->id, 'mes' => $mes])))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('carteiraId', $cartao->id)
            ->where('mes', $esperado)
            ->where('cartao', ['nome' => 'Nubank', 'autorDoEspelho' => null])
            ->where('saldos', null)
            ->where('fatura.compras', $compras));

    $this->assertDatabaseCount(Lancamento::class, 1);
})->with([
    'open invoice month' => [null, '2026-12', 5000],
    'month in the URL' => ['2027-01', '2027-01', 0],
]);

it('RN-350 sends the previous pending shares only in the current month', function (string $mes, ?int $pendentes) {
    $this->travelTo(CarbonImmutable::parse('2026-11-21 10:00'));
    $user = User::factory()->create();
    $carteira = Carteira::factory()->for($user)->padrao()->create();
    $categoria = Categoria::factory()->for($user)->create();
    lancamentoComCota($user, $carteira, $categoria, ['tipo' => 'despesa', 'data' => '2026-10-10', 'valor' => 4000], ['executado' => false]);

    $this->actingAs($user)->get(route('simulacoes', ['carteira' => $carteira->id, 'mes' => $mes]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('saldos.pendentesAnteriores', $pendentes));
})->with([
    'current month' => ['2026-11', -4000],
    'next month' => ['2026-12', null],
]);

it('requires authentication to open simulations', function () {
    $this->get(route('simulacoes'))->assertRedirect(route('login'));
});
