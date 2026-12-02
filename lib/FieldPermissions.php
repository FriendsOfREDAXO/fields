<?php

namespace FriendsOfRedaxo\Fields;

use rex;
use rex_addon;
use rex_extension;
use rex_extension_point;
use rex_i18n;
use rex_perm;
use rex_user;
use rex_yform;
use rex_yform_list;
use rex_yform_manager_table;

/**
 * Feldrechte: Felder einer YForm-Tabelle nur für Benutzer mit einem bestimmten Recht.
 *
 * Ohne das Recht
 * - fehlt das Feld im Formular (auch beim Bearbeiten mehrerer Datensätze); sein Wert bleibt beim Speichern unverändert,
 * - ist es in der Liste nur lesbar (Inline-Felder ohne Bearbeitung) oder ausgeblendet,
 * - lehnt die Inline-Bearbeitung (fields_inline_update) das Speichern ab.
 *
 * Admins dürfen immer alles. Regeln: AddOn-Einstellung „field_permissions“ (Seite YForm → Fields → Einstellungen).
 */
final class FieldPermissions
{
    public const CONFIG = 'field_permissions';
    public const ADMIN = 'admin';

    /** @var array<string, array<string, array{perm: string, list: string}>>|null */
    private static ?array $rules = null;

    public static function register(): void
    {
        if (!rex::isBackend() || [] === self::rules()) {
            return;
        }
        rex_extension::register('YFORM_EXECUTE_FIELDS', [self::class, 'filterForm']);
        rex_extension::register('YFORM_DATA_LIST', [self::class, 'filterList'], rex_extension::LATE);
    }

    /** @return array<string, array<string, array{perm: string, list: string}>> Tabelle => Feld => Regel */
    public static function rules(): array
    {
        if (null === self::$rules) {
            self::$rules = [];
            foreach ((array) rex_addon::get('fields')->getConfig(self::CONFIG, []) as $rule) {
                $table = trim((string) ($rule['table'] ?? ''));
                $field = trim((string) ($rule['field'] ?? ''));
                $perm = trim((string) ($rule['perm'] ?? ''));
                if ('' !== $table && '' !== $field && '' !== $perm) {
                    self::$rules[$table][$field] = ['perm' => $perm, 'list' => 'hide' === ($rule['list'] ?? '') ? 'hide' : 'readonly'];
                }
            }
        }

        return self::$rules;
    }

    /** @param list<array{table: string, field: string, perm: string, list: string}> $rules */
    public static function save(array $rules): void
    {
        rex_addon::get('fields')->setConfig(self::CONFIG, array_values($rules));
        self::$rules = null;
    }

    public static function allowed(string $table, string $field, ?rex_user $user = null): bool
    {
        $rule = self::rules()[$table][$field] ?? null;
        if (null === $rule) {
            return true;
        }
        $user ??= rex::getUser();
        if (null === $user) {
            return false;
        }
        if ($user->isAdmin()) {
            return true;
        }

        return self::ADMIN !== $rule['perm'] && $user->hasPerm($rule['perm']);
    }

    /** Formular: Felder ohne Recht entfernen (der gespeicherte Wert bleibt unverändert) */
    public static function filterForm(rex_extension_point $ep): void
    {
        $yform = $ep->getSubject();
        if (!$yform instanceof rex_yform) {
            return;
        }
        $table = (string) ($yform->objparams['main_table'] ?? '');
        if (!isset(self::rules()[$table])) {
            return;
        }
        $removed = [];
        foreach ($yform->objparams['values'] as $i => $value) {
            if (is_object($value) && method_exists($value, 'getName') && !self::allowed($table, (string) $value->getName())) {
                $removed[] = (string) $value->getName();
                unset($yform->objparams['values'][$i]);
            }
        }
        // Prüfungen dieser Felder entfallen ebenfalls (sonst schlüge z. B. „nicht leer“ ohne Eingabe fehl)
        foreach ([] === $removed ? [] : (array) ($yform->objparams['validates'] ?? []) as $i => $validate) {
            if (is_object($validate) && method_exists($validate, 'getElement') && in_array((string) $validate->getElement('name'), $removed, true)) {
                unset($yform->objparams['validates'][$i]);
            }
        }
    }

    /** Liste: Spalten ohne Recht nur lesbar oder ausblenden */
    public static function filterList(rex_extension_point $ep): mixed
    {
        $list = $ep->getSubject();
        $table = $ep->getParam('table');
        if (!$list instanceof rex_yform_list || !$table instanceof rex_yform_manager_table || !isset(self::rules()[$table->getTableName()])) {
            return $list;
        }
        $columns = $list->getColumnNames();
        foreach (self::rules()[$table->getTableName()] as $name => $rule) {
            if (self::allowed($table->getTableName(), $name) || !in_array($name, $columns, true)) {
                continue;
            }
            if ('hide' === $rule['list']) {
                $list->removeColumn($name);
                continue;
            }
            $field = $table->getValueField($name);
            $type = null !== $field ? (string) $field->getTypeName() : '';
            $choices = [];
            if ('fields_inline_select' === $type && class_exists('rex_yform_value_fields_inline_select')) {
                $choices = \rex_yform_value_fields_inline_select::resolveChoices((string) $field->getElement('choices'), (string) $field->getElement('query'));
            }
            $list->setColumnFormat($name, 'custom', static function (array $params) use ($type, $choices): string {
                return self::readonlyValue($type, (string) $params['value'], $choices);
            });
        }

        return $list;
    }

    /** @param array<string, string> $choices */
    private static function readonlyValue(string $type, string $value, array $choices): string
    {
        if (in_array($type, ['fields_inline_switch', 'checkbox'], true)) {
            $on = '1' === $value;

            return '<span class="fields-readonly-switch' . ($on ? ' is-on' : '') . '">' . rex_i18n::msg($on ? 'yes' : 'no') . '</span>';
        }
        if ('fields_tagging' === $type) {
            $tags = json_decode($value, true);
            $names = is_array($tags) ? array_map(static fn ($t): string => is_array($t) ? (string) ($t['name'] ?? $t['text'] ?? '') : (string) $t, $tags) : [];

            return rex_escape(implode(', ', array_filter($names)));
        }

        return rex_escape($choices[$value] ?? $value);
    }

    /** @return array<string, string> Recht => Beschreibung (für die Einstellungen) */
    public static function permChoices(): array
    {
        $choices = [self::ADMIN => rex_i18n::msg('fields_perm_admin_only')];
        foreach ([rex_perm::GENERAL, rex_perm::OPTIONS, rex_perm::EXTRAS] as $group) {
            foreach (rex_perm::getAll($group) as $perm => $label) {
                $choices[$perm] = $label . ' [' . $perm . ']';
            }
        }

        return $choices;
    }
}
