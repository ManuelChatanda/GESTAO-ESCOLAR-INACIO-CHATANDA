<?php

namespace App\Services;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Encoder\Encoder;

class CodigoQr
{
    private const PONTOS = 10;

    private const MARGEM = 4; // módulos brancos à volta, exigidos para a leitura

    /** Imagem PNG em data URI, pronta para o PDF e para o ecrã. */
    public static function imagem(string $texto): string
    {
        $matriz = Encoder::encode($texto, ErrorCorrectionLevel::M(), mb_check_encoding($texto, 'ASCII') ? 'ISO-8859-1' : 'UTF-8')->getMatrix();
        $lado = ($matriz->getWidth() + 2 * self::MARGEM) * self::PONTOS;
        $png = imagecreatetruecolor($lado, $lado);
        imagefilledrectangle($png, 0, 0, $lado, $lado, imagecolorallocate($png, 255, 255, 255));
        $preto = imagecolorallocate($png, 0, 0, 0);

        for ($y = 0; $y < $matriz->getHeight(); $y++) {
            for ($x = 0; $x < $matriz->getWidth(); $x++) {
                if ($matriz->get($x, $y) === 1) {
                    $px = ($x + self::MARGEM) * self::PONTOS;
                    $py = ($y + self::MARGEM) * self::PONTOS;
                    imagefilledrectangle($png, $px, $py, $px + self::PONTOS - 1, $py + self::PONTOS - 1, $preto);
                }
            }
        }

        ob_start();
        imagepng($png, null, 9);

        return 'data:image/png;base64,'.base64_encode((string) ob_get_clean());
    }
}
