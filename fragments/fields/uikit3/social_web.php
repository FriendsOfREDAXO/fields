<?php

/**
 * Fragment: Social Web – UIkit 3
 *
 * Variablen:
 * - json: string (JSON der Social-Web-Einträge)
 * - icon_set: string ('fontawesome' oder 'uikit'), default: 'uikit'
 * - class: string (zusätzliche CSS-Klasse)
 */

/** @var rex_fragment $this */
$json = $this->getVar('json', '');
$json = is_string($json) ? $json : '';
$iconSet = $this->getVar('icon_set', 'uikit');
$iconSet = is_scalar($iconSet) ? (string) $iconSet : 'uikit';
$class = $this->getVar('class', '');
$class = is_scalar($class) ? (string) $class : '';

$entries = json_decode($json, true);
if (!is_array($entries) || count($entries) === 0) {
    return;
}

$platforms = rex_yform_value_fields_social_web::getPlatforms();
?>
<div class="uk-flex uk-flex-wrap uk-flex-middle uk-grid-small <?= rex_escape($class) ?>" uk-grid>
    <?php foreach ($entries as $entry): ?>
        <?php
        $platform = is_array($entry) && is_scalar($entry['platform'] ?? null) ? (string) $entry['platform'] : 'custom';
        $url = is_array($entry) && is_scalar($entry['url'] ?? null) ? (string) $entry['url'] : '';
        if (!\FriendsOfRedaxo\Fields\FieldsUrl::isSafe($url)) {
            continue;
        }
        $platformData = $platforms[$platform] ?? $platforms['custom'];
        $ukIcon = $platformData['uikit'];
        ?>
        <div>
            <a href="<?= rex_escape($url) ?>" target="_blank" rel="noopener noreferrer"
               title="<?= rex_escape($platformData['label']) ?>"
               class="uk-icon-button" uk-icon="icon: <?= rex_escape($ukIcon) ?>"></a>
        </div>
    <?php endforeach; ?>
</div>
