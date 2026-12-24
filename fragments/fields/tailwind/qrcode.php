<?php

/**
 * Fragment: QR Code – Tailwind CSS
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
<div class="bg-white rounded-lg shadow p-6 text-center <?= rex_escape($class) ?>">
    <div class="inline-block">
        <?= $image ?>
    </div>
    <?php if ($label !== ''): ?>
        <p class="text-sm text-gray-500 mt-3"><?= rex_escape($label) ?></p>
    <?php endif; ?>
    <?php if ($download): ?>
    <div class="mt-4 flex justify-center gap-2">
        <a href="<?= rex_escape($svgUri) ?>"
           class="inline-flex items-center px-3 py-1.5 text-sm font-medium text-gray-700 bg-gray-100 rounded hover:bg-gray-200 transition"
           download="qrcode.svg">
            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
            SVG
        </a>
        <a href="<?= rex_escape($pngUri) ?>"
           class="inline-flex items-center px-3 py-1.5 text-sm font-medium text-gray-700 bg-gray-100 rounded hover:bg-gray-200 transition"
           download="qrcode.png">
            <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
            PNG
        </a>
    </div>
    <?php endif; ?>
</div>
