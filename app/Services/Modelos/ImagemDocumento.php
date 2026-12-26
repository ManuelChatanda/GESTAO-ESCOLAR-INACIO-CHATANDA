<?php

namespace App\Services\Modelos;

use GdImage;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Prepara as imagens dos documentos: guarda-as em alta resolução e reduz para 300 ppp só na altura de imprimir.
 */
class ImagemDocumento
{
    public const LADO_MAXIMO = 5000;

    private const PIXEIS_MAXIMOS = 40_000_000;

    private const PPP = 300;

    /** Tamanho máximo de envio (KB): 10 MB, ou menos se o PHP do servidor não aceitar tanto. */
    public static function limiteKb(): int
    {
        return (int) min(10240, floor(\Illuminate\Http\UploadedFile::getMaxFilesize() / 1024));
    }

    /** Guarda a imagem na pasta e devolve o nome do ficheiro. */
    public function guardar(string $origem, string $pastaAbsoluta, int $ladoMaximo = self::LADO_MAXIMO): string
    {
        [$imagem, $tipo] = $this->abrir($origem);
        $imagem = $this->limitar($imagem, $ladoMaximo);
        File::ensureDirectoryExists($pastaAbsoluta);

        $nome = Str::random(24).($tipo === IMAGETYPE_JPEG ? '.jpg' : '.png');
        $destino = $pastaAbsoluta.'/'.$nome;
        $tipo === IMAGETYPE_JPEG ? imagejpeg($imagem, $destino, 95) : imagepng($imagem, $destino, 6);

        return $nome;
    }

    /**
     * Imagem pronta para o PDF.
     *
     * @param  string  $modo  conter (inteira), cobrir (corta para encher) ou esticar
     */
    public function dataUri(
        string $caminho,
        float $larguraMm,
        float $alturaMm,
        string $modo = 'conter',
        bool $circular = false,
        bool $fundoBranco = false
    ): string {
        [$origem] = $this->abrir($caminho);
        $ow = imagesx($origem);
        $oh = imagesy($origem);
        $proporcao = max(0.01, $larguraMm / max(0.1, $alturaMm));

        [$sx, $sy, $sw, $sh] = [0, 0, $ow, $oh];
        if ($modo === 'cobrir') {
            if ($ow / $oh > $proporcao) {
                $sw = max(1, (int) round($oh * $proporcao));
                $sx = intdiv($ow - $sw, 2);
            } else {
                $sh = max(1, (int) round($ow / $proporcao));
                // Nas fotografias tipo passe o rosto está acima do centro.
                $sy = (int) round(($oh - $sh) * 0.35);
            }
        }

        $w = $larguraMm / 25.4 * self::PPP;
        $h = $alturaMm / 25.4 * self::PPP;
        if ($modo === 'conter') {
            $escala = min($w / $ow, $h / $oh);
            [$w, $h] = [$ow * $escala, $oh * $escala];
        }
        // Nunca ampliar: só aumentava o ficheiro.
        $reducao = min(1, max($sw / $w, $sh / $h));
        $w = max(1, (int) round($w * $reducao));
        $h = max(1, (int) round($h * $reducao));

        $nova = $this->tela($w, $h);
        if ($fundoBranco) {
            imagealphablending($nova, true);
            imagefilledrectangle($nova, 0, 0, $w, $h, imagecolorallocate($nova, 255, 255, 255));
        }
        imagecopyresampled($nova, $origem, 0, 0, $sx, $sy, $w, $h, $sw, $sh);
        if ($circular) {
            $this->recortarElipse($nova);
        }

        ob_start();
        if ($circular || (! $fundoBranco && $this->temTransparencia($nova))) {
            imagesavealpha($nova, true);
            imagepng($nova, null, 6);
            $mime = 'image/png';
        } else {
            imagejpeg($nova, null, 93);
            $mime = 'image/jpeg';
        }

        return "data:{$mime};base64,".base64_encode((string) ob_get_clean());
    }

    /** @return array{0: GdImage, 1: int} */
    private function abrir(string $caminho): array
    {
        $info = @getimagesize($caminho);
        if (! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_WEBP], true)) {
            throw ValidationException::withMessages(['imagem' => 'O ficheiro não é uma imagem JPG ou PNG válida.']);
        }
        if ($info[0] * $info[1] > self::PIXEIS_MAXIMOS) {
            throw ValidationException::withMessages([
                'imagem' => 'A imagem tem demasiados pixéis ('.$info[0].' × '.$info[1].'). Uma folha A4 a 300 ppp tem 2480 × 3508.',
            ]);
        }

        $this->reservarMemoria();
        $imagem = @imagecreatefromstring((string) file_get_contents($caminho));
        if (! $imagem) {
            throw ValidationException::withMessages(['imagem' => 'Não foi possível abrir a imagem. O ficheiro pode estar danificado.']);
        }
        if (! imageistruecolor($imagem)) {
            imagepalettetotruecolor($imagem);
        }
        imagesavealpha($imagem, true);

        return [$this->orientar($imagem, $caminho, $info[2]), $info[2]];
    }

    /** As fotografias de telemóvel guardam a rotação à parte, e o GD ignora-a. */
    private function orientar(GdImage $imagem, string $caminho, int $tipo): GdImage
    {
        if ($tipo !== IMAGETYPE_JPEG || ! function_exists('exif_read_data')) {
            return $imagem;
        }
        $graus = [3 => 180, 6 => -90, 8 => 90][@exif_read_data($caminho)['Orientation'] ?? 0] ?? 0;

        return $graus ? imagerotate($imagem, $graus, 0) : $imagem;
    }

    private function limitar(GdImage $imagem, int $ladoMaximo): GdImage
    {
        $w = imagesx($imagem);
        $h = imagesy($imagem);
        $escala = $ladoMaximo / max($w, $h);
        if ($escala >= 1) {
            return $imagem;
        }
        $nw = max(1, (int) round($w * $escala));
        $nh = max(1, (int) round($h * $escala));
        $nova = $this->tela($nw, $nh);
        imagecopyresampled($nova, $imagem, 0, 0, 0, 0, $nw, $nh, $w, $h);

        return $nova;
    }

    private function tela(int $w, int $h): GdImage
    {
        $tela = imagecreatetruecolor($w, $h);
        imagealphablending($tela, false);
        imagesavealpha($tela, true);
        imagefilledrectangle($tela, 0, 0, $w, $h, imagecolorallocatealpha($tela, 255, 255, 255, 127));

        return $tela;
    }

    private function recortarElipse(GdImage $imagem): void
    {
        $w = imagesx($imagem);
        $h = imagesy($imagem);
        imagealphablending($imagem, false);
        $transparente = imagecolorallocatealpha($imagem, 255, 255, 255, 127);
        for ($y = 0; $y < $h; $y++) {
            $dy = ($y + 0.5 - $h / 2) / ($h / 2);
            $meia = sqrt(max(0, 1 - $dy * $dy)) * $w / 2;
            $esquerda = (int) floor($w / 2 - $meia);
            $direita = (int) ceil($w / 2 + $meia);
            if ($esquerda > 0) {
                imageline($imagem, 0, $y, $esquerda - 1, $y, $transparente);
            }
            if ($direita < $w) {
                imageline($imagem, $direita, $y, $w - 1, $y, $transparente);
            }
        }
    }

    private function temTransparencia(GdImage $imagem): bool
    {
        $w = imagesx($imagem);
        $h = imagesy($imagem);
        // Uma amostra em grelha chega para distinguir um logótipo recortado de uma fotografia.
        $passo = max(1, (int) floor(max($w, $h) / 200));
        for ($y = 0; $y < $h; $y += $passo) {
            for ($x = 0; $x < $w; $x += $passo) {
                if ((imagecolorat($imagem, $x, $y) >> 24) & 0x7F) {
                    return true;
                }
            }
        }

        return false;
    }

    private function reservarMemoria(): void
    {
        $limite = trim((string) ini_get('memory_limit'));
        $factor = ['k' => 1024, 'm' => 1024 ** 2, 'g' => 1024 ** 3][strtolower(substr($limite, -1))] ?? 1;
        $actual = (int) $limite * $factor;
        if ($actual > 0 && $actual < 512 * 1024 ** 2) {
            @ini_set('memory_limit', '512M');
        }
    }
}
