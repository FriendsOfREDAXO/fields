<?php

namespace FriendsOfRedaxo\Fields;

use rex;
use rex_api_function;
use rex_api_result;
use rex_csrf_token;
use rex_response;
use rex_yform_manager_dataset;
use rex_yform_manager_field;

/**
 * API: Inline Update
 *
 * Handles AJAX updates from the fields_inline list view editor.
 */
class rex_api_fields_inline_update extends rex_api_function
{
    /** Feldtypen, die per Inline-Bearbeitung gespeichert werden dürfen */
    private const INLINE_TYPES = ['fields_inline', 'fields_inline_number', 'fields_inline_select', 'fields_inline_switch', 'fields_tagging'];

    protected $published = false; // Backend-only: requires logged-in REDAXO user

    public function execute(): rex_api_result
    {
        // 1. CSRF Protection
        if (!rex_csrf_token::factory('fields_inline_edit')->isValid()) {
            self::sendError('CSRF Token invalid');
        }

        // 2. Permission Check
        $user = rex::getUser();
        if (null === $user) {
            header('HTTP/1.0 403 Forbidden');
            echo json_encode(['success' => false, 'message' => 'Not logged in']);
            exit;
        }

        $table = rex_request('table', 'string');
        $field = rex_request('field', 'string');
        $id = rex_request('id', 'int');
        $value = rex_request('value', 'string');

        // Check if User has permission to edit this table content.
        // YForm 5 grants table rights as complex perm "yform_manager_table_edit" (not as "yform[table]") –
        // rex_yform_manager_table_authorization resolves it (admins always allowed), same check as the YForm data form.
        $yformTable = \rex_yform_manager_table::get($table);
        if (null === $yformTable || !\rex_yform_manager_table_authorization::onAttribute(\rex_yform_manager_table_authorization::EDIT, $yformTable, $user)) {
            self::sendError('Permission denied for table ' . $table);
        }

        // 3. Update Data
        if (!FieldPermissions::allowed($table, $field)) {
            self::sendError(\rex_i18n::msg('fields_perm_denied'));
        }

        $dataSet = rex_yform_manager_dataset::get($id, $table);
        if (null === $dataSet) {
            self::sendError('Dataset not found');
        }

        $fieldDef = $yformTable->getValueField($field);
        if (!$fieldDef instanceof rex_yform_manager_field) {
            self::sendError('Felddefinition nicht gefunden');
        }

        $fieldType = self::stringValue($fieldDef->getTypeName());
        if (!in_array($fieldType, self::INLINE_TYPES, true)) {
            self::sendError(\rex_i18n::msg('fields_perm_denied'));
        }

        if ('fields_inline_select' === $fieldType) {
            self::checkSelectValue($fieldDef, self::stringValue($dataSet->getValue($field)), $value);
        }

        $dataSet->setValue($field, $value);

        if (!$dataSet->save()) {
            self::sendError(implode("\n", $dataSet->getMessages()));
        }

        self::sendSaved($dataSet, $fieldDef, $fieldType, $field, $id);
    }

    /**
     * fields_inline_select: gesperrte Werte nicht ändern, nur erlaubte Auswahlwerte speichern.
     */
    private static function checkSelectValue(rex_yform_manager_field $fieldDef, string $currentValue, string $value): void
    {
        if (!class_exists('rex_yform_value_fields_inline_select')) {
            $valueClassFile = \rex_path::addon('fields', 'lib/yform/value/fields_inline_select.php');
            if (is_file($valueClassFile)) {
                require_once $valueClassFile;
            }
        }

        if (\rex_yform_value_fields_inline_select::isValueLocked($currentValue, self::stringValue($fieldDef->getElement('lock_values')))) {
            self::sendError(\rex_i18n::msg('fields_inline_select_locked'));
        }

        $allowedChoices = \rex_yform_value_fields_inline_select::resolveChoices(
            self::stringValue($fieldDef->getElement('choices')),
            self::stringValue($fieldDef->getElement('query')),
        );

        if ([] !== $allowedChoices && !array_key_exists($value, $allowedChoices)) {
            self::sendError(\rex_i18n::msg('fields_inline_select_invalid_value'));
        }
    }

    private static function sendSaved(rex_yform_manager_dataset $dataSet, rex_yform_manager_field $fieldDef, string $fieldType, string $field, int $id): never
    {
        $newValue = $dataSet->getValue($field);
        $formattedValue = $newValue;

        // Try to format if it's a number field
        if ('fields_inline_number' === $fieldType) {
            $scale = $fieldDef->getElement('scale');
            if (is_numeric($scale)) {
                $formattedValue = number_format(is_scalar($newValue) ? (float) $newValue : 0.0, (int) $scale, ',', '.');
            }
        }

        if ('fields_inline_select' === $fieldType) {
            $resolvedChoices = \rex_yform_value_fields_inline_select::resolveChoices(
                self::stringValue($fieldDef->getElement('choices')),
                self::stringValue($fieldDef->getElement('query')),
            );
            $formattedValue = $resolvedChoices[self::stringValue($newValue)] ?? self::stringValue($newValue);
        }

        rex_response::cleanOutputBuffers();
        rex_response::sendJson([
            'success' => true,
            'id' => $id,
            'value' => $newValue,
            'formatted' => $formattedValue,
        ]);
        exit;
    }

    private static function sendError(string $message): never
    {
        rex_response::cleanOutputBuffers();
        rex_response::sendJson(['success' => false, 'message' => $message]);
        exit;
    }

    /** Skalare Werte als String (wie ein String-Cast), alles andere als leerer String */
    private static function stringValue(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }
}
