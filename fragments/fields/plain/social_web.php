<?php

/**
 * Fragment: Social Web – Plain (framework-unabhängig)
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
<nav class="fields-social-links <?= rex_escape($class) ?>" aria-label="Social Media">
    <ul>
        <?php foreach ($entries as $entry): ?>
            <?php
            $platform = is_array($entry) && is_scalar($entry['platform'] ?? null) ? (string) $entry['platform'] : 'custom';
            $url = is_array($entry) && is_scalar($entry['url'] ?? null) ? (string) $entry['url'] : '';
            if (!\FriendsOfRedaxo\Fields\FieldsUrl::isSafe($url)) {
                continue;
            }
            $platformData = $platforms[$platform] ?? $platforms['custom'];
            ?>
            <li>
                <a href="<?= rex_escape($url) ?>" target="_blank" rel="noopener noreferrer">
                    <?= rex_escape($platformData['label']) ?>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
</nav>
