<?php

namespace App\Services;

use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

/**
 * Generates genuine ISO/IEC 18004 scannable QR codes using chillerlan/php-qrcode.
 * Encodes only an opaque random verification token (never PII or internal DB IDs).
 */
class QrCodeService
{
    public static function svgDataUri(string $payload, int $scale = 5): string
    {
        $options = new QROptions([
            'version'      => QRCode::VERSION_AUTO,
            'eccLevel'     => EccLevel::M,
            'outputType'   => QROutputInterface::MARKUP_SVG,
            'outputBase64' => true,
            'scale'        => $scale,
            'addQuietzone' => true,
            'quietzoneSize'=> 2,
            'drawLightModules' => true,
        ]);

        return (new QRCode($options))->render($payload);
    }

    public static function pngBinary(string $payload, int $scale = 8): string
    {
        $options = new QROptions([
            'version'      => QRCode::VERSION_AUTO,
            'eccLevel'     => EccLevel::M,
            'outputType'   => QROutputInterface::GDIMAGE_PNG,
            'outputBase64' => false,
            'scale'        => $scale,
            'addQuietzone' => true,
            'quietzoneSize'=> 3,
        ]);

        return (new QRCode($options))->render($payload);
    }
}
