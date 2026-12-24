<?php

/**
 * Fragment: QR Code – Bootstrap 3
 *
 * Variables:
 *   content – Der Inhalt des QR-Codes (URL, Text, etc.)
 *   size    – Größe in Pixel (default: 200)
 *   class   – zusätzliche CSS-Klasse
 *   label    – optionale Beschreibung unter dem QR-Code (auch alt-Text bei PNG)
 *   format   – 'svg' (Standard) oder 'png'
 *   ecc      – Fehlerkorrektur L, M (Standard), Q, H
 *   download – Download-Links für SVG und PNG anzeigen (Standard: true)
 */

use FriendsOfRedaxo\Fields\QrCodeGenerator;

/** @var rex_fragment $this */
$content = $this->getVar('content', '');
$content = is_scalar($content) ? (string) $content : '';
$size = $this->getVar('size', 200);
$size = is_numeric($size) ? (int) $size : 200;
$class = $this->getVar('class', '');
$class = is_scalar($class) ? (string) $class : '';
$label = $this->getVar('label', '');
$label = is_scalar($label) ? (string) $label : '';
$format = 'png' === $this->getVar('format', 'svg') ? 'png' : 'svg';
$ecc = $this->getVar('ecc', 'M');
$ecc = is_string($ecc) ? $ecc : 'M';
$download = (bool) $this->getVar('download', true);

if ('' === $content) {
    return;
}

try {
    $svgMarkup = QrCodeGenerator::generateSvg($content, $size, $ecc);
    $pngUri = QrCodeGenerator::generatePngDataUri($content, max($size, 512), $ecc);
} catch (Throwable $e) {
    rex_logger::logException($e);

    return;
}
$svgUri = 'data:image/svg+xml;base64,' . base64_encode($svgMarkup);
$image = 'png' === $format
    ? '<img src="' . rex_escape($pngUri) . '" width="' . $size . '" height="' . $size . '" alt="' . rex_escape('' !== $label ? $label : 'QR-Code') . '">'
    : $svgMarkup;
?>
<div class="panel panel-default <?= rex_escape($class) ?>">
    <div class="panel-body text-center">
        <div class="fields-qrcode-image">
            <?= $image ?>
        </div>
        <?php if ($label !== ''): ?>
            <p class="text-muted" style="margin-top:10px;"><?= rex_escape($label) ?></p>
        <?php endif; ?>
        <?php if ($download): ?>
        <div style="margin-top:10px;">
            <a href="<?= rex_escape($svgUri) ?>"
               class="btn btn-default btn-sm" download="qrcode.svg">
                <i class="fa fa-download"></i> SVG
            </a>
            <a href="<?= rex_escape($pngUri) ?>"
               class="btn btn-default btn-sm" download="qrcode.png">
                <i class="fa fa-download"></i> PNG
            </a>
        </div>
        <?php endif; ?>
    </div>
</div>
