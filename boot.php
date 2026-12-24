<?php

/**
 * Fields Addon - Boot
 *
 * Registriert YForm-Values, Templates und API-Endpunkte.
 *
 * @package fields
 */

use FriendsOfRedaxo\Fields\rex_api_fields_iban_validate;
use FriendsOfRedaxo\Fields\rex_api_fields_inline_update;
use FriendsOfRedaxo\Fields\rex_api_fields_tagging_suggest;

$addon = rex_addon::get('fields');

// YForm Values registrieren
rex_fragment::addDirectory($addon->getPath('fragments'));

if (rex_addon::get('yform')->isAvailable()) {
    // Template-Pfad für YForm registrieren
    rex_yform::addTemplatePath($addon->getPath('ytemplates'));
}

if (rex_addon::get('metainfo')->isAvailable() && rex::isBackend()) {
    rex_extension::register('METAINFO_CUSTOM_FIELD', 'fields_metainfo_tagging_custom_field');
}

// Feldrechte: Felder nur für Benutzer mit einem bestimmten Recht (Formular, Liste, Inline-Bearbeitung)
if (rex_addon::get('yform')->isAvailable()) {
    \FriendsOfRedaxo\Fields\FieldPermissions::register();
}

// API-Klassen registrieren
rex_api_function::register('fields_iban_validate', rex_api_fields_iban_validate::class);
rex_api_function::register('fields_inline_update', rex_api_fields_inline_update::class);
rex_api_function::register('fields_tagging_suggest', rex_api_fields_tagging_suggest::class);

// Backend-Assets laden
if (rex::isBackend() && null !== rex::getUser()) {
    rex_view::addJsFile($addon->getAssetsUrl('js/fields-inline.js'));
    rex_view::addJsFile($addon->getAssetsUrl('js/fields-interactive.js'));
    rex_view::addJsFile($addon->getAssetsUrl('js/fields-structure.js'));
    rex_view::addJsFile($addon->getAssetsUrl('js/fields-tagging.js'));
    rex_view::addJsFile($addon->getAssetsUrl('js/fields-tagging-inline.js'));

    rex_view::addCssFile($addon->getAssetsUrl('css/fields-backend.css'));
    rex_view::addCssFile($addon->getAssetsUrl('css/fields-tagging.css'));
    rex_view::addJsFile($addon->getAssetsUrl('js/fields-backend.js'));
    rex_view::addJsFile($addon->getAssetsUrl('js/fields-table.js'));

    $customIcons = [];
    foreach (['fa' => 'icons_fontawesome', 'uikit' => 'icons_uikit'] as $iconSet => $configKey) {
        $iconList = $addon->getConfig($configKey);
        if (is_string($iconList) && '' !== $iconList && '0' !== $iconList) {
            $customIcons[$iconSet] = array_filter(
                array_map('trim', explode(',', $iconList)),
                static fn (string $icon): bool => '' !== $icon && '0' !== $icon,
            );
        }
    }
    if ([] !== $customIcons) {
        rex_view::setJsProperty('fields_icons', $customIcons);
    }
}

/**
 * Rendert den Fields-Tagging-Typ als Metainfo-Feld.
 *
 * @param rex_extension_point<mixed> $ep
 */
function fields_metainfo_tagging_custom_field(rex_extension_point $ep): void
{
    $subject = $ep->getSubject();

    if (!is_array($subject) || !isset($subject['type']) || 'Fields Tagging' !== $subject['type']) {
        return;
    }

    $fieldId = fields_metainfo_tagging_string($subject[3] ?? null);
    $fieldName = str_replace('rex-metainfo-', '', $fieldId);
    $values = $subject['values'] ?? null;
    $fieldValue = fields_metainfo_tagging_string(is_array($values) ? ($values[0] ?? '') : '');
    $fieldLabel = fields_metainfo_tagging_string($subject[4] ?? '');
    if (1 === preg_match('/<label[^>]*>(.*)<\/label>/i', $fieldLabel, $matches)) {
        $fieldLabel = $matches[1];
    }
    $fieldLabel = trim(strip_tags(html_entity_decode($fieldLabel, ENT_QUOTES, 'UTF-8')));

    /** @var rex_sql $sql */
    $sql = $subject['sql'];
    [$fieldClass, $additionalAttributes] = fields_metainfo_tagging_attributes(fields_metainfo_tagging_string($sql->getValue('attributes')));
    $options = \FriendsOfRedaxo\Fields\FieldsTaggingSources::parseMetainfoParams(fields_metainfo_tagging_string($sql->getValue('params')));
    $colors = $options['colors'] ?? [];

    $fragment = new rex_fragment();
    $fragment->setVar('fieldName', $fieldName);
    $fragment->setVar('fieldValue', $fieldValue);
    $fragment->setVar('fieldId', $fieldId);
    $fragment->setVar('fieldLabel', $fieldLabel);
    $fragment->setVar('fieldClass', $fieldClass);
    $fragment->setVar('additionalAttributes', $additionalAttributes);
    $fragment->setVar('sourceTable', trim(fields_metainfo_tagging_string($options['source_table'] ?? \FriendsOfRedaxo\Fields\FieldsTaggingSources::defaultMetainfoTable($fieldName))));
    $fragment->setVar('sourceField', trim(fields_metainfo_tagging_string($options['source_field'] ?? $fieldName)));
    $fragment->setVar('maxTags', max(0, fields_metainfo_tagging_int($options['max_tags'] ?? 0)));
    $fragment->setVar('colors', array_values(array_filter(is_array($colors) ? $colors : [$colors], 'is_string')));

    $subject[0] = $fragment->parse('metainfo/fields_tagging.php');
    $ep->setSubject($subject);
}

/**
 * Attribute eines Metainfo-Felds: CSS-Klasse (Standard form-control) und weitere Attribute (ohne class/note).
 *
 * @return array{0: string, 1: array<string, string>}
 */
function fields_metainfo_tagging_attributes(string $attributes): array
{
    $fieldClass = 'form-control';
    $additionalAttributes = [];
    if ('' === trim($attributes)) {
        return [$fieldClass, $additionalAttributes];
    }

    $parsedAttributes = rex_string::split($attributes);
    if (isset($parsedAttributes['class'])) {
        $fieldClass = $parsedAttributes['class'];
    }
    unset($parsedAttributes['class'], $parsedAttributes['note']);

    foreach ($parsedAttributes as $key => $value) {
        if (is_int($key)) {
            $additionalAttributes[$value] = '';
            continue;
        }
        $additionalAttributes[$key] = $value;
    }

    return [$fieldClass, $additionalAttributes];
}

/**
 * Skalare Werte als String (wie ein String-Cast), alles andere als leerer String.
 */
function fields_metainfo_tagging_string(mixed $value): string
{
    return is_scalar($value) ? (string) $value : '';
}

/**
 * Wert als Ganzzahl (wie ein Int-Cast); Arrays/Objekte: nicht leere Arrays 1, sonst 0.
 */
function fields_metainfo_tagging_int(mixed $value): int
{
    if (is_scalar($value) || null === $value) {
        return (int) $value;
    }

    return is_array($value) && [] !== $value ? 1 : 0;
}
