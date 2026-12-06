<?php

use App\Actions\Usuarios\ExcluirConta;
use App\Enums\ModoImagemCarteira;
use App\Enums\SkinCarteira;
use App\Models\Carteira;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    Storage::fake('local');
    $this->dono = User::factory()->create(['name' => 'Carlos']);
    Carteira::factory()->for($this->dono)->padrao()->create(['nome' => 'Principal']);
    $this->carteira = Carteira::factory()->for($this->dono)->create(['nome' => 'Casa', 'skin' => SkinCarteira::Faixas]);
    $this->caminho = "fundos/{$this->dono->id}/{$this->carteira->id}.webp";
});

function enviarImagem(User $user, Carteira $carteira, UploadedFile $imagem, array $outros = []): TestResponse
{
    return test()->actingAs($user)->post(route('carteiras.update', $carteira), [
        '_method' => 'PUT',
        'nome' => $carteira->nome,
        'imagem' => $imagem,
        ...$outros,
    ]);
}

it('CA-225.1 stores the image as WebP at most 1200 px wide, without the original', function () {
    enviarImagem($this->dono, $this->carteira, UploadedFile::fake()->image('foto.jpg', 2400, 1600))
        ->assertSessionHasNoErrors();

    expect($this->carteira->fresh()->imagem_caminho)->toBe($this->caminho)
        ->and(Storage::disk('local')->allFiles())->toBe([$this->caminho]);

    $tamanho = getimagesizefromstring(Storage::disk('local')->get($this->caminho));
    expect($tamanho['mime'])->toBe('image/webp')
        ->and($tamanho[0])->toBe(1200)
        ->and($tamanho[1])->toBe(800);
});

it('CA-225.1 also stores the image of a new wallet', function () {
    $this->actingAs($this->dono)->post(route('carteiras.store'), [
        'nome' => 'Viagem',
        'imagem' => UploadedFile::fake()->image('foto.png', 600, 400),
    ])->assertSessionHasNoErrors();

    $nova = Carteira::query()->where('nome', 'Viagem')->sole();
    expect($nova->imagem_caminho)->toBe("fundos/{$this->dono->id}/{$nova->id}.webp")
        ->and($nova->imagem_modo)->toBe(ModoImagemCarteira::Veu);
    Storage::disk('local')->assertExists($nova->imagem_caminho);
});

it('CA-225.1 converts a palette PNG into a WebP with content', function () {
    $paleta = imagecreate(400, 200);
    imagecolorallocate($paleta, 200, 40, 40);
    ob_start();
    imagepng($paleta);
    $png = (string) ob_get_clean();

    enviarImagem($this->dono, $this->carteira, UploadedFile::fake()->createWithContent('paleta.png', $png))
        ->assertSessionHasNoErrors();

    $tamanho = getimagesizefromstring(Storage::disk('local')->get($this->caminho));
    expect($tamanho['mime'])->toBe('image/webp')
        ->and($tamanho[0])->toBe(400);
});

it('CA-225.2 refuses an image above 50 megapixels before opening it', function () {
    $grande = imagecreate(8000, 6400);
    imagecolorallocate($grande, 0, 0, 0);
    ob_start();
    imagepng($grande, null, 9);
    $png = (string) ob_get_clean();
    imagedestroy($grande);

    enviarImagem($this->dono, $this->carteira, UploadedFile::fake()->createWithContent('grande.png', $png))
        ->assertSessionHasErrors(['imagem' => 'A imagem é grande demais. Use uma imagem de até 50 megapixels.']);

    expect(Storage::disk('local')->allFiles())->toBe([]);
});

it('CA-225.2 saves nothing when the image cannot be read', function () {
    $inteira = imagecreatetruecolor(50, 50);
    ob_start();
    imagepng($inteira);
    $quebrada = UploadedFile::fake()->createWithContent('foto.png', substr((string) ob_get_clean(), 0, 60));

    $this->actingAs($this->dono)->post(route('carteiras.store'), ['nome' => 'Viagem', 'imagem' => $quebrada])
        ->assertSessionHasErrors('imagem');

    expect(Carteira::query()->where('nome', 'Viagem')->exists())->toBeFalse()
        ->and(Storage::disk('local')->allFiles())->toBe([]);
});

it('CA-225.2 refuses another file type or a file over 5 MB', function (UploadedFile $arquivo) {
    enviarImagem($this->dono, $this->carteira, $arquivo)->assertSessionHasErrors('imagem');

    expect($this->carteira->fresh()->imagem_caminho)->toBeNull()
        ->and(Storage::disk('local')->allFiles())->toBe([]);
})->with([
    'pdf' => fn () => UploadedFile::fake()->create('foto.pdf', 100, 'application/pdf'),
    'texto com nome de imagem' => fn () => UploadedFile::fake()->createWithContent('foto.jpg', 'não é imagem'),
    'acima de 5 MB' => fn () => UploadedFile::fake()->image('foto.jpg', 100, 100)->size(5121),
]);

it('CA-225.3 replaces the image and removes it keeping the skin', function () {
    enviarImagem($this->dono, $this->carteira, UploadedFile::fake()->image('a.jpg', 300, 200));
    $primeira = Storage::disk('local')->get($this->caminho);

    enviarImagem($this->dono, $this->carteira, UploadedFile::fake()->image('b.jpg', 500, 200))->assertSessionHasNoErrors();
    expect(Storage::disk('local')->get($this->caminho))->not->toBe($primeira)
        ->and(Storage::disk('local')->allFiles())->toBe([$this->caminho]);

    $this->actingAs($this->dono)->put(route('carteiras.update', $this->carteira), ['nome' => 'Casa', 'remover_imagem' => '1'])
        ->assertSessionHasNoErrors();

    expect($this->carteira->fresh())
        ->imagem_caminho->toBeNull()
        ->skin->toBe(SkinCarteira::Faixas);
    Storage::disk('local')->assertMissing($this->caminho);
});

it('CA-225.4 saves how the image sits and refuses any other value', function () {
    $this->actingAs($this->dono)->put(route('carteiras.update', $this->carteira), ['nome' => 'Casa', 'imagem_modo' => 'cor'])
        ->assertSessionHasNoErrors();
    expect($this->carteira->fresh()->imagem_modo)->toBe(ModoImagemCarteira::Cor);

    $this->actingAs($this->dono)->put(route('carteiras.update', $this->carteira), ['nome' => 'Casa', 'imagem_modo' => 'sepia'])
        ->assertSessionHasErrors('imagem_modo');
    expect($this->carteira->fresh()->imagem_modo)->toBe(ModoImagemCarteira::Cor);
});

it('CA-225.5 sends the image and its mode to the owner on Início and Simulador', function () {
    enviarImagem($this->dono, $this->carteira, UploadedFile::fake()->image('a.jpg', 300, 200), ['imagem_modo' => 'cor']);
    $url = $this->carteira->fresh()->urlDaImagem();

    $this->actingAs($this->dono)->get(route('home', ['carteira' => $this->carteira->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('carteira.imagem', $url)
            ->where('carteira.imagemModo', 'cor'));

    $this->actingAs($this->dono)->get(route('simulacoes', ['carteira' => $this->carteira->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('imagem', $url)
            ->where('imagemModo', 'cor'));

    $this->actingAs($this->dono)->get($url)
        ->assertOk()
        ->assertHeader('Content-Type', 'image/webp');
});

it('CA-225.6 never gives the image to a member or anyone else', function () {
    enviarImagem($this->dono, $this->carteira, UploadedFile::fake()->image('a.jpg', 300, 200));
    $membro = User::factory()->create();
    Carteira::factory()->for($membro)->padrao()->create();
    delegarCarteira($this->carteira, $membro);
    $url = $this->carteira->fresh()->urlDaImagem();

    $this->actingAs($membro)->get(route('home', ['carteira' => $this->carteira->id]))
        ->assertInertia(fn (Assert $page) => $page->where('carteira.imagem', null));
    $this->actingAs($membro)->get(route('simulacoes', ['carteira' => $this->carteira->id]))
        ->assertInertia(fn (Assert $page) => $page->where('imagem', null));

    $this->actingAs($membro)->get($url)->assertForbidden();
    $this->actingAs(User::factory()->create())->get($url)->assertForbidden();
});

it('CA-225.7 deletes the image with the wallet and the folder with the account', function () {
    enviarImagem($this->dono, $this->carteira, UploadedFile::fake()->image('a.jpg', 300, 200));

    $this->actingAs($this->dono)->delete(route('carteiras.destroy', $this->carteira), ['modo' => 'excluir'])
        ->assertSessionHasNoErrors();
    Storage::disk('local')->assertMissing($this->caminho);

    $outra = Carteira::factory()->for($this->dono)->create();
    enviarImagem($this->dono, $outra, UploadedFile::fake()->image('a.jpg', 300, 200));
    Storage::disk('local')->assertExists("fundos/{$this->dono->id}/{$outra->id}.webp");

    app(ExcluirConta::class)->handle($this->dono);

    Storage::disk('local')->assertDirectoryEmpty('fundos');
});

it('CA-225.8 forbids a member from sending or removing the image', function () {
    $membro = User::factory()->create();
    delegarCarteira($this->carteira, $membro);

    enviarImagem($membro, $this->carteira, UploadedFile::fake()->image('a.jpg', 300, 200))->assertForbidden();
    $this->actingAs($membro)->put(route('carteiras.update', $this->carteira), ['nome' => 'Casa', 'remover_imagem' => '1'])
        ->assertForbidden();

    expect(Storage::disk('local')->allFiles())->toBe([]);
});
