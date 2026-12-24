<?php

namespace FriendsOfRedaxo\Fields;

use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Data\QRMatrix;
use chillerlan\QRCode\Output\QRGdImagePNG;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

/**
 * QR-Codes als SVG oder PNG erzeugen (Bibliothek chillerlan/php-qrcode, MIT).
 *
 * ```php
 * echo QrCodeGenerator::generateSvg('https://example.com', 200);
 * echo '<img src="' . QrCodeGenerator::generatePngDataUri('https://example.com', 300) . '" alt="">';
 * rex_file::put($path, QrCodeGenerator::generatePng('https://example.com', 600, 'H'));
 * ```
 *
 * Fehlerkorrektur: L (7 %), M (15 %, Standard), Q (25 %), H (30 %).
 *
 * @api
 */
final class QrCodeGenerator
{
    /**
     * SVG-Markup mit width/height = $size Pixel (skaliert verlustfrei).
     */
    public static function generateSvg(string $content, int $size = 200, string $ecc = 'M'): string
    {
        $options = new QROptions([
            'eccLevel' => self::eccLevel($ecc),
            'outputBase64' => false,
            'svgAddXmlHeader' => false,
            'drawLightModules' => false,
            'connectPaths' => true,
            'cssClass' => 'fields-qrcode-svg',
        ]);

        $svg = (new QRMarkupSVG($options, self::matrix($content, $options)))->dump();
        $size = max(16, $size);

        return preg_replace(
            '/^<svg /',
            '<svg width="' . $size . '" height="' . $size . '" role="img" aria-label="QR-Code" ',
            $svg,
            1,
        ) ?? $svg;
    }

    /**
     * PNG als Binärdaten, mindestens $size Pixel breit (ganze Pixel pro Modul, daher scharf).
     */
    public static function generatePng(string $content, int $size = 200, string $ecc = 'M'): string
    {
        $matrix = self::matrix($content, new QROptions(['eccLevel' => self::eccLevel($ecc)]));
        $options = new QROptions([
            'eccLevel' => self::eccLevel($ecc),
            'outputBase64' => false,
            // ganzzahlig auf die Zielgröße skalieren (Modulanzahl inkl. Ruhezone)
            'scale' => max(1, (int) ceil(max(16, $size) / max(1, $matrix->getSize()))),
        ]);
        $output = self::pngOutput($options, $matrix);
        $png = $output->dump();

        return is_string($png) ? $png : '';
    }

    /**
     * PNG als data:-URI für <img src="…">.
     */
    public static function generatePngDataUri(string $content, int $size = 200, string $ecc = 'M'): string
    {
        return 'data:image/png;base64,' . base64_encode(self::generatePng($content, $size, $ecc));
    }

    private static function pngOutput(QROptions $options, QRMatrix $matrix): QROutputInterface
    {
        return new QRGdImagePNG($options, $matrix);
    }

    private static function matrix(string $content, QROptions $options): QRMatrix
    {
        $qrcode = new QRCode($options);
        $qrcode->addByteSegment($content);

        return $qrcode->getQRMatrix();
    }

    private static function eccLevel(string $ecc): int
    {
        return match (strtoupper($ecc)) {
            'L' => EccLevel::L,
            'Q' => EccLevel::Q,
            'H' => EccLevel::H,
            default => EccLevel::M,
        };
    }
}
