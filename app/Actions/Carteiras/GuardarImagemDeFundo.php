<?php

namespace App\Actions\Carteiras;

use App\Models\Carteira;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Background image of the card (RN-399, RNF-033): stored on the private disk as WebP, at most
 * 1200 px wide, without the original.
 */
class GuardarImagemDeFundo
{
    public const LARGURA_MAXIMA = 1200;

    /** Above 50 MP the image is refused before it is opened (RNF-033). */
    public const PIXELS_MAXIMOS = 50_000_000;

    private const QUALIDADE = 80;

    /**
     * Turn the upload into the WebP to store, before anything is saved, so an unreadable image
     * leaves the wallet untouched. The image is shrunk first and then turned upright by the camera
     * orientation, which keeps the memory low. WebP takes only true color, and optimized PNGs often
     * come with a palette, so the image is converted first. A 12 MP phone photo takes about 60 MB
     * once decoded, so the memory limit goes up to 256 MB if lower; above 50 MP the image is refused
     * unopened.
     *
     * @throws ValidationException
     */
    public function preparar(UploadedFile $arquivo): string
    {
        $limite = (string) ini_get('memory_limit');

        if ($limite !== '-1' && ini_parse_quantity($limite) < 256 * 1024 * 1024) {
            ini_set('memory_limit', '256M');
        }

        $caminho = $arquivo->getRealPath();
        $tamanho = @getimagesize($caminho);

        if ($tamanho === false) {
            throw $this->ilegivel();
        }

        if ($tamanho[0] * $tamanho[1] > self::PIXELS_MAXIMOS) {
            throw ValidationException::withMessages(['imagem' => 'A imagem é grande demais. Use uma imagem de até 50 megapixels.']);
        }

        $imagem = match ($tamanho[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($caminho),
            IMAGETYPE_PNG => @imagecreatefrompng($caminho),
            IMAGETYPE_WEBP => @imagecreatefromwebp($caminho),
            default => false,
        };

        if (! $imagem instanceof GdImage) {
            throw $this->ilegivel();
        }

        imagepalettetotruecolor($imagem);
        $orientacao = $tamanho[2] === IMAGETYPE_JPEG ? $this->orientacao($caminho) : 1;
        $deitada = in_array($orientacao, [5, 6, 7, 8], true);
        $imagem = $this->endireitar($this->reduzir($imagem, $deitada), $orientacao);

        ob_start();
        $gravou = imagewebp($imagem, null, self::QUALIDADE);
        $conteudo = (string) ob_get_clean();

        if (! $gravou || $conteudo === '') {
            throw $this->ilegivel();
        }

        return $conteudo;
    }

    /**
     * After the wallet is saved: store the prepared image, or remove the current one when asked.
     */
    public function aplicar(Carteira $carteira, ?string $preparada, bool $remover = false): void
    {
        if ($preparada !== null) {
            $this->gravar($carteira, $preparada);
        } elseif ($remover) {
            $this->remover($carteira);
        }
    }

    /**
     * Save the prepared image as `fundos/<user>/<wallet>.webp`, replacing any previous one. The
     * update time moves with it, which changes the card URL.
     */
    private function gravar(Carteira $carteira, string $conteudo): void
    {
        $caminho = "fundos/{$carteira->user_id}/{$carteira->id}.webp";
        Storage::disk('local')->put($caminho, $conteudo);

        $carteira->forceFill(['imagem_caminho' => $caminho, 'updated_at' => $carteira->freshTimestamp()])->save();
    }

    /**
     * Remove the image; the skin chosen before stays (RN-399 item 5). The column is cleared first,
     * so the wallet never points to a missing file.
     */
    private function remover(Carteira $carteira): void
    {
        $caminho = $carteira->imagem_caminho;

        if ($caminho === null) {
            return;
        }

        $carteira->forceFill(['imagem_caminho' => null])->save();
        Storage::disk('local')->delete($caminho);
    }

    private function ilegivel(): ValidationException
    {
        return ValidationException::withMessages(['imagem' => 'Não foi possível ler a imagem.']);
    }

    /**
     * EXIF orientation of a JPEG photo, 1 (upright) when it has none.
     */
    private function orientacao(string $caminho): int
    {
        $exif = function_exists('exif_read_data') ? @exif_read_data($caminho) : false;

        return is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;
    }

    /**
     * Shrink to the final width; a photo stored lying down (orientations 5 to 8) turns, so its
     * height becomes the width.
     */
    private function reduzir(GdImage $imagem, bool $deitada): GdImage
    {
        $largura = imagesx($imagem);
        $altura = imagesy($imagem);
        $larguraFinal = $deitada ? $altura : $largura;

        if ($larguraFinal <= self::LARGURA_MAXIMA) {
            return $imagem;
        }

        $escala = self::LARGURA_MAXIMA / $larguraFinal;
        $reduzida = imagescale($imagem, max(1, (int) round($largura * $escala)), max(1, (int) round($altura * $escala)));

        return $reduzida instanceof GdImage ? $reduzida : $imagem;
    }

    /**
     * The eight EXIF orientations: 2 and 4 mirrored, 3 upside down, 5 to 8 lying down (5 and 7
     * also mirrored). GD ignores them.
     */
    private function endireitar(GdImage $imagem, int $orientacao): GdImage
    {
        $girar = fn (GdImage $origem, int $angulo): GdImage => imagerotate($origem, $angulo, 0) ?: $origem;

        switch ($orientacao) {
            case 2:
                imageflip($imagem, IMG_FLIP_HORIZONTAL);

                return $imagem;
            case 3:
                return $girar($imagem, 180);
            case 4:
                imageflip($imagem, IMG_FLIP_VERTICAL);

                return $imagem;
            case 5:
                $imagem = $girar($imagem, -90);
                imageflip($imagem, IMG_FLIP_HORIZONTAL);

                return $imagem;
            case 6:
                return $girar($imagem, -90);
            case 7:
                $imagem = $girar($imagem, 90);
                imageflip($imagem, IMG_FLIP_HORIZONTAL);

                return $imagem;
            case 8:
                return $girar($imagem, 90);
            default:
                return $imagem;
        }
    }
}
