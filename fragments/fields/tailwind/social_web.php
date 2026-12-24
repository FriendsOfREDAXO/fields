<?php

/**
 * Fragment: Social Web – Tailwind CSS
 *
 * Variablen:
 * - json: string (JSON der Social-Web-Einträge)
 * - icon_set: string ('fontawesome' oder 'uikit'), default: 'fontawesome'
 * - class: string (zusätzliche CSS-Klasse)
 */

/** @var rex_fragment $this */
$json = $this->getVar('json', '');
$json = is_string($json) ? $json : '';
$iconSet = $this->getVar('icon_set', 'fontawesome');
$iconSet = is_scalar($iconSet) ? (string) $iconSet : 'fontawesome';
$class = $this->getVar('class', '');
$class = is_scalar($class) ? (string) $class : '';

$entries = json_decode($json, true);
if (!is_array($entries) || count($entries) === 0) {
    return;
}

$platforms = rex_yform_value_fields_social_web::getPlatforms();
?>
<div class="flex flex-wrap items-center gap-3 <?= rex_escape($class) ?>">
    <?php foreach ($entries as $entry): ?>
        <?php
        $platform = is_array($entry) && is_scalar($entry['platform'] ?? null) ? (string) $entry['platform'] : 'custom';
        $url = is_array($entry) && is_scalar($entry['url'] ?? null) ? (string) $entry['url'] : '';
        if (!\FriendsOfRedaxo\Fields\FieldsUrl::isSafe($url)) {
            continue;
        }
        $platformData = $platforms[$platform] ?? $platforms['custom'];
        $iconClass = $iconSet === 'uikit'
            ? 'uk-icon-' . $platformData['uikit']
            : 'fa ' . $platformData['fa'];
        ?>
        <a href="<?= rex_escape($url) ?>" target="_blank" rel="noopener noreferrer"
           title="<?= rex_escape($platformData['label']) ?>"
           class="inline-flex items-center justify-center w-10 h-10 rounded-full bg-gray-100 hover:bg-gray-200 text-gray-600 hover:text-gray-900 transition-colors">
            <i class="<?= rex_escape($iconClass) ?>"></i>
            <span class="sr-only"><?= rex_escape($platformData['label']) ?></span>
        </a>
    <?php endforeach; ?>
</div>
