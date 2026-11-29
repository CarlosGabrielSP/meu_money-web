<?php

use App\Enums\TipoCategoria;
use App\Models\Carteira;
use App\Models\Categoria;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Testing\TestResponse;

/**
 * The props of the Inertia page in the response.
 *
 * @return array<string, mixed>
 */
function propsDaTela(TestResponse $resposta): array
{
    return $resposta->viewData('page')['props'];
}

/**
 * Every value of the balances card equals the calculation the card shows from its parts (RN-359).
 *
 * @param  array<string, mixed>  $saldos
 */
function conferirCalculosDosSaldos(array $saldos): void
{
    $c = $saldos['composicao'];

    expect($saldos['acumulado']['atual'])->toBe($c['receitasRecebidas'] - $c['despesasPagas'] - $c['pagamentosFatura'] + $c['recebidoDeContatos'])
        ->and($saldos['aReceber'])->toBe($c['receitasPendentes'] + $c['partesContatosAReceber'])
        ->and($saldos['aPagar'])->toBe($c['despesasPendentes'] + $c['faturasAPagar'])
        ->and($saldos['acumulado']['estimado'])->toBe($saldos['acumulado']['atual'] + $saldos['aReceber'] - $saldos['aPagar'])
        ->and($saldos['receitas'])->toBe($c['receitasCarteira'] + $c['receitasFaturas'])
        ->and($saldos['despesas'])->toBe($c['despesasCarteira'] + $c['comprasFaturas'])
        ->and($saldos['mes']['estimado'])->toBe($saldos['receitas'] - $saldos['despesas'])
        ->and($saldos['mes']['atual'])->toBe($c['receitasRecebidasNoMes'] - $c['despesasPagasNoMes'] - $c['pagamentosFaturaNoMes']);

    if ($saldos['anteriores'] !== null) {
        expect($saldos['pendentesAnteriores'])->toBe($saldos['anteriores']['aReceber'] - $saldos['anteriores']['aPagar']);
    }
}

it('RN-359 sends the parts of each balance of a wallet', function () {
    $this->travelTo(CarbonImmutable::parse('2026-11-14 10:00'));
    $user = User::factory()->create();
    Carteira::factory()->for($user)->padrao()->create();
    $carteira = Carteira::factory()->for($user)->create();
    $categoria = Categoria::factory()->for($user)->create(['tipo' => TipoCategoria::Ambos]);
    exemploSaldos($user, $carteira, $categoria);
    lancamentoComCota($user, $carteira, $categoria, ['data' => '2026-10-31', 'tipo' => 'despesa', 'valor' => 50000], ['executado' => false]);

    $saldos = propsDaTela($this->actingAs($user)->get(route('home', ['carteira' => $carteira->id])))['saldos'];

    expect($saldos['composicao'])->toBe([
        'receitasRecebidas' => 1000000,
        'despesasPagas' => 300000,
        'pagamentosFatura' => 0,
        'recebidoDeContatos' => 0,
        'receitasPendentes' => 0,
        'partesContatosAReceber' => 0,
        'despesasPendentes' => 200000,
        'faturasAPagar' => 0,
        'receitasCarteira' => 500000,
        'receitasFaturas' => 0,
        'despesasCarteira' => 350000,
        'comprasFaturas' => 0,
        'receitasRecebidasNoMes' => 500000,
        'despesasPagasNoMes' => 200000,
        'pagamentosFaturaNoMes' => 0,
    ])->and($saldos['anteriores'])->toBe(['aReceber' => 0, 'aPagar' => 50000]);
    conferirCalculosDosSaldos($saldos);
});

it('RN-359 sends no previous parts outside the current month', function () {
    $this->travelTo(CarbonImmutable::parse('2026-11-14 10:00'));
    $user = User::factory()->create();
    $carteira = Carteira::factory()->for($user)->padrao()->create();

    $saldos = propsDaTela($this->actingAs($user)->get(route('home', ['carteira' => $carteira->id, 'mes' => '2026-12'])))['saldos'];

    expect($saldos['anteriores'])->toBeNull();
});

it('RN-359 sends the parts of the linked card invoices that close each balance', function () {
    cenarioCartao();

    $novembro = propsDaTela(telaDe($this->x, ['mes' => '2026-11']))['saldos'];
    $dezembro = propsDaTela(telaDe($this->x, ['mes' => '2026-12']))['saldos'];

    expect($novembro['composicao']['pagamentosFatura'])->toBe(30000)
        ->and($novembro['composicao']['pagamentosFaturaNoMes'])->toBe(30000)
        ->and($novembro['composicao']['comprasFaturas'])->toBeGreaterThan(0)
        ->and($dezembro['composicao']['faturasAPagar'])->toBeGreaterThan(0);
    conferirCalculosDosSaldos($novembro);
    conferirCalculosDosSaldos($dezembro);
});

it('RN-359 closes the balances and the invoice with the contacts parts', function () {
    cenarioEspelho();
    pagarNoEspelho('50,00');
    pagarComB();

    $saldos = propsDaTela(telaDe($this->x, ['mes' => '2026-12']))['saldos'];
    $fatura = propsDaTela(telaDe($this->nubank, ['mes' => '2026-12']))['fatura'];

    expect($saldos['composicao']['partesContatosAReceber'])->toBeGreaterThan(0)
        ->and($fatura['quitadoPorContatos'])->toBe(5000)
        ->and($fatura['aPagar'])->toBe(
            $fatura['saldoAnterior'] + $fatura['compras'] + $fatura['comprasContatos'] - $fatura['receitas']
            - $fatura['receitasContatos'] - $fatura['quitadoPorContatos'] - $fatura['pagamentos'],
        );
    conferirCalculosDosSaldos($saldos);
});
