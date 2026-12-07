<?php

use App\Enums\Paleta;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

test('CA-100.1 a user who never chose a palette sees the sixteen palettes with Prata selected', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('appearance.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/Appearance')
            ->where('paletas', fn ($paletas) => collect($paletas)->pluck('valor')->all() === array_column(Paleta::cases(), 'value') && count($paletas) === 16)
            ->where('paletas.0', ['valor' => 'prata', 'nome' => 'Prata'])
            ->where('paletas.6', ['valor' => 'azul-mar', 'nome' => 'Azul-mar'])
            ->where('auth.user.paleta', 'prata'),
        );
});

test('CA-100.2 choosing Verde saves the palette in the account', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->patch(route('appearance.update'), ['paleta' => 'verde'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('appearance.edit'));

    expect($user->refresh()->paleta)->toBe(Paleta::Verde);
});

test('CA-100.3 any authenticated page comes from the server with the account palette', function (string $rota) {
    $user = User::factory()->create(['paleta' => Paleta::Verde]);

    $this->actingAs($user)
        ->get(route($rota))
        ->assertOk()
        ->assertSee('data-paleta="verde"', false);
})->with(['profile.edit', 'appearance.edit']);

test('CA-100.4 rejects a palette outside the list and keeps the current one', function () {
    $user = User::factory()->create(['paleta' => Paleta::Azul]);

    $this->actingAs($user)
        ->patch(route('appearance.update'), ['paleta' => 'esmeralda'])
        ->assertSessionHasErrors(['paleta' => 'O valor selecionado para o campo paleta é inválido.']);

    expect($user->refresh()->paleta)->toBe(Paleta::Azul);
});

test('RNF-020 sends guests who try to change the palette to the login page', function () {
    $this->patch(route('appearance.update'), ['paleta' => 'verde'])
        ->assertRedirect(route('login'));
});

test('CA-100.5 a visitor sees the login page with the Prata palette', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('data-paleta="prata"', false);
});

test('CA-100.6 the browser bar uses the main background of the palette in the active mode', function (string $aparencia, string $cor) {
    $user = User::factory()->create(['paleta' => Paleta::Verde]);

    $this->actingAs($user)
        ->withUnencryptedCookie('appearance', $aparencia)
        ->get(route('profile.edit'))
        ->assertSee('<meta name="theme-color" content="'.$cor.'">', false);
})->with([
    'dark' => ['dark', '#0b100a'],
    'light' => ['light', '#f3f9f1'],
]);

test('CA-100.6 the browser bar turns to the palette dark background before the app loads when the system is dark', function () {
    $user = User::factory()->create(['paleta' => Paleta::Verde]);

    $this->actingAs($user)
        ->withUnencryptedCookie('appearance', 'system')
        ->get(route('profile.edit'))
        ->assertSeeInOrder([
            '<meta name="theme-color" content="#f3f9f1">',
            'if (prefersDark) {',
            "document.querySelector('meta[name=\"theme-color\"]')?.setAttribute('content', '#0b100a');",
        ], false);
});

test('RN-152 a stored palette outside the list falls back to Prata instead of breaking the pages', function () {
    $user = User::factory()->create();
    DB::table('users')->where('id', $user->id)->update(['paleta' => 'esmeralda']);

    $this->actingAs($user->refresh())
        ->get(route('appearance.edit'))
        ->assertOk()
        ->assertSee('data-paleta="prata"', false)
        ->assertInertia(fn (Assert $page) => $page->where('auth.user.paleta', 'prata'));
});

test('DEC-062 the browser bar color of each palette matches its main background in app.css', function (Paleta $paleta) {
    $css = file_get_contents(resource_path('css/app.css'));
    $seletores = $paleta === Paleta::Prata
        ? ['claro' => ":root,\n[data-paleta='prata']", 'escuro' => '.dark']
        : ['claro' => "[data-paleta='{$paleta->value}']", 'escuro' => "[data-paleta='{$paleta->value}'].dark"];

    foreach ($seletores as $modo => $seletor) {
        preg_match('/^'.preg_quote($seletor, '/').' \{(.*?)\}/ms', $css, $bloco);

        expect($bloco)->not->toBeEmpty()
            ->and($bloco[1])->toContain("--theme-color: {$paleta->fundo()[$modo]};");

        if ($paleta !== Paleta::Prata) {
            expect($bloco[1])->toContain("--background: {$paleta->fundo()[$modo]};");
        }
    }
})->with(Paleta::cases());

test('RN-457 item 4 the migration moves an old palette to the closest Elegant palette', function (string $antiga, string $nova) {
    $user = User::factory()->create();
    DB::table('users')->where('id', $user->id)->update(['paleta' => $antiga]);

    (require database_path('migrations/2026_12_06_224007_map_old_palettes_to_elegant_palettes_on_users_table.php'))->up();

    expect(DB::table('users')->where('id', $user->id)->value('paleta'))->toBe($nova);
})->with([
    'Neutro' => ['neutro', 'prata'],
    'Esmeralda' => ['esmeralda', 'verde'],
    'Ardósia e Cobalto' => ['ardosia', 'azul'],
    'Obsidiana e Índigo' => ['obsidiana', 'roxo'],
    'Areia e Terracota' => ['areia', 'marrom'],
    'Grafite e Violeta' => ['grafite', 'preto'],
]);
