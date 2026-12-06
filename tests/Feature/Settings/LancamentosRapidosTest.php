<?php

use App\Enums\TipoCategoria;
use App\Enums\TipoLancamento;
use App\Models\AtalhoLancamento;
use App\Models\Carteira;
use App\Models\Categoria;
use App\Models\User;
use Carbon\CarbonImmutable;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-11-14 10:00'));
    $this->user = User::factory()->create();
    $this->carteira = Carteira::factory()->for($this->user)->padrao()->create();
    $this->despesa = Categoria::factory()->for($this->user)->create(['nome' => 'Mercado', 'tipo' => TipoCategoria::Despesa]);
    $this->receita = Categoria::factory()->for($this->user)->create(['nome' => 'Salário', 'tipo' => TipoCategoria::Receita]);
    $this->ambos = Categoria::factory()->for($this->user)->create(['nome' => 'Pix', 'tipo' => TipoCategoria::Ambos]);
});

/**
 * The quick entries of Início as [category id, type].
 *
 * @return list<array{0: int, 1: string}>
 */
function atalhosDoInicio(): array
{
    $atalhos = [];
    test()->actingAs(test()->user)->get(route('home'))->assertInertia(function (Assert $page) use (&$atalhos) {
        $atalhos = array_map(fn (array $atalho): array => [$atalho['id'], $atalho['tipo']], $page->toArray()['props']['atalhosLancamento']);
    });

    return $atalhos;
}

/**
 * Entries of the user in the category, to make it one of the most used ones (RN-351).
 */
function usarCategoria(Categoria $categoria, int $vezes, string $tipo = 'despesa'): void
{
    for ($indice = 0; $indice < $vezes; $indice++) {
        lancamentoComCota(test()->user, test()->carteira, $categoria, ['data' => '2026-11-10', 'tipo' => $tipo, 'valor' => 1000]);
    }
}

it('RN-360 shows the categories to pin and the pinned list in order', function () {
    AtalhoLancamento::factory()->for($this->user)->create(['categoria_id' => $this->ambos->id, 'tipo' => TipoLancamento::Receita, 'ordem' => 2]);
    AtalhoLancamento::factory()->for($this->user)->create(['categoria_id' => $this->despesa->id, 'tipo' => TipoLancamento::Despesa, 'ordem' => 1]);
    Categoria::factory()->create(['nome' => 'De outro']);

    $this->actingAs($this->user)->get(route('lancamentos-rapidos.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/LancamentosRapidos')
            ->where('categorias', fn ($categorias) => collect($categorias)->pluck('nome')->all() === ['Mercado', 'Pix', 'Salário'])
            ->where('atalhos', [
                ['categoriaId' => $this->despesa->id, 'tipo' => 'despesa'],
                ['categoriaId' => $this->ambos->id, 'tipo' => 'receita'],
            ]));
});

it('RN-360 saves the pinned list in the order sent and replaces the previous one', function () {
    AtalhoLancamento::factory()->for($this->user)->create(['categoria_id' => $this->receita->id, 'tipo' => TipoLancamento::Receita]);

    $this->actingAs($this->user)->put(route('lancamentos-rapidos.update'), ['atalhos' => [
        ['categoria_id' => $this->ambos->id, 'tipo' => 'despesa'],
        ['categoria_id' => $this->despesa->id, 'tipo' => 'despesa'],
    ]])->assertSessionHasNoErrors()->assertRedirect(route('lancamentos-rapidos.edit'));

    expect($this->user->atalhosLancamento()->get()->map(fn (AtalhoLancamento $atalho) => [$atalho->categoria_id, $atalho->tipo->value, $atalho->ordem])->all())
        ->toBe([[$this->ambos->id, 'despesa', 1], [$this->despesa->id, 'despesa', 2]]);
});

it('RN-360 goes back to the automatic quick entries with an empty list', function () {
    AtalhoLancamento::factory()->for($this->user)->create(['categoria_id' => $this->despesa->id]);

    $this->actingAs($this->user)->put(route('lancamentos-rapidos.update'), ['atalhos' => []])->assertSessionHasNoErrors();

    expect($this->user->atalhosLancamento()->count())->toBe(0);
});

it('RN-360 refuses an invalid pinned list', function (Closure $atalhos, string $erro) {
    $this->actingAs($this->user)->put(route('lancamentos-rapidos.update'), ['atalhos' => $atalhos()])->assertSessionHasErrors($erro);

    expect(AtalhoLancamento::query()->count())->toBe(0);
})->with([
    'more than 4' => [fn () => Categoria::factory()->for(test()->user)->count(5)->create()->map(fn (Categoria $categoria) => ['categoria_id' => $categoria->id, 'tipo' => 'despesa'])->all(), 'atalhos'],
    'repeated category' => [fn () => [['categoria_id' => test()->ambos->id, 'tipo' => 'receita'], ['categoria_id' => test()->ambos->id, 'tipo' => 'despesa']], 'atalhos.0.categoria_id'],
    'category of another user' => [fn () => [['categoria_id' => Categoria::factory()->create()->id, 'tipo' => 'despesa']], 'atalhos.0.categoria_id'],
    'type that does not fit the category' => [fn () => [['categoria_id' => test()->despesa->id, 'tipo' => 'receita']], 'atalhos.0.tipo'],
    'invalid type' => [fn () => [['categoria_id' => test()->despesa->id, 'tipo' => 'outro']], 'atalhos.0.tipo'],
    'missing list' => [fn () => null, 'atalhos'],
]);

it('RN-360 shows the pinned quick entries in order on Início, filled up to 4 with the automatic ones', function () {
    $outras = Categoria::factory()->for($this->user)->count(4)->create(['tipo' => TipoCategoria::Despesa]);
    usarCategoria($outras[0], 4);
    usarCategoria($outras[1], 3);
    usarCategoria($this->despesa, 2);
    usarCategoria($outras[2], 1);
    AtalhoLancamento::factory()->for($this->user)->create(['categoria_id' => $this->ambos->id, 'tipo' => TipoLancamento::Receita, 'ordem' => 1]);
    AtalhoLancamento::factory()->for($this->user)->create(['categoria_id' => $this->despesa->id, 'tipo' => TipoLancamento::Despesa, 'ordem' => 2]);

    expect(atalhosDoInicio())->toBe([
        [$this->ambos->id, 'receita'],
        [$this->despesa->id, 'despesa'],
        [$outras[0]->id, 'despesa'],
        [$outras[1]->id, 'despesa'],
    ]);
});

it('RN-360 shows only the first 4 pinned quick entries, keeping the ones stored beyond them', function () {
    usarCategoria($this->receita, 3, 'receita');
    $fixadas = Categoria::factory()->for($this->user)->count(6)->create()
        ->each(fn (Categoria $categoria, int $indice) => AtalhoLancamento::factory()->for($this->user)->create(['categoria_id' => $categoria->id, 'ordem' => $indice + 1]));

    expect(collect(atalhosDoInicio())->pluck(0)->all())->toBe(array_values($fixadas->take(4)->modelKeys()))
        ->and(AtalhoLancamento::query()->count())->toBe(6);

    $this->actingAs($this->user)->get(route('lancamentos-rapidos.edit'))
        ->assertInertia(fn (Assert $page) => $page->has('atalhos', 6));
});

it('RN-360 drops a deleted category from the pinned list', function () {
    AtalhoLancamento::factory()->for($this->user)->create(['categoria_id' => $this->despesa->id]);

    $this->despesa->delete();

    expect(AtalhoLancamento::query()->count())->toBe(0);
});

it('RN-360 makes a pinned quick entry follow the new type of its category', function () {
    AtalhoLancamento::factory()->for($this->user)->create(['categoria_id' => $this->ambos->id, 'tipo' => TipoLancamento::Receita]);

    $this->actingAs($this->user)->put(route('categorias.update', $this->ambos), ['nome' => 'Pix', 'tipo' => 'despesa'])->assertSessionHasNoErrors();

    expect(AtalhoLancamento::query()->sole()->tipo)->toBe(TipoLancamento::Despesa);
});
