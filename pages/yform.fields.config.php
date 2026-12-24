<?php

/**
 * Fields Addon - Konfigurationsseite
 *
 * @package fields
 */

use FriendsOfRedaxo\Fields\FieldPermissions;

$addon = rex_addon::get('fields');

echo rex_view::title(rex_i18n::msg('yform'));

// --- Feldrechte (eigenes Formular: Regeln als Liste) ---
$permToken = rex_csrf_token::factory('fields_permissions');
if (rex_post('fields_permissions_save', 'bool')) {
    if (!$permToken->isValid()) {
        echo rex_view::error(rex_i18n::msg('csrf_token_invalid'));
    } else {
        $rules = [];
        foreach (rex_post('fields_permissions', 'array', []) as $row) {
            [$table, $field] = array_pad(explode('|', (string) ($row['target'] ?? ''), 2), 2, '');
            $perm = trim((string) ($row['perm'] ?? ''));
            if ('' !== $table && '' !== $field && '' !== $perm) {
                $rules[$table . '.' . $field] = ['table' => $table, 'field' => $field, 'perm' => $perm, 'list' => 'hide' === ($row['list'] ?? '') ? 'hide' : 'readonly'];
            }
        }
        FieldPermissions::save(array_values($rules));
        echo rex_view::success(rex_i18n::msg('fields_perm_saved'));
    }
}

$targets = [];
foreach (rex_yform_manager_table::getAll() as $table) {
    foreach ($table->getValueFields() as $field) {
        if (!in_array($field->getTypeName(), ['html', 'php', 'fields_interactive', 'fields_conditional', 'fields_structure'], true)) {
            $targets[$table->getTableName() . '|' . $field->getName()] = [$table->getTableName(), $table->getNameLocalized() . ': ' . rex_i18n::translate((string) $field->getLabel(), false) . ' [' . $field->getName() . ']'];
        }
    }
}
$perms = FieldPermissions::permChoices();
$select = static function (string $name, array $options, string $selected, string $empty = ''): string {
    $html = '<select class="form-control" name="' . rex_escape($name) . '">' . ('' !== $empty ? '<option value="">' . rex_escape($empty) . '</option>' : '');
    $group = null;
    /** @var string|array{0: string, 1: string} $label Beschriftung oder [Gruppe, Beschriftung] */
    foreach ($options as $value => $label) {
        if (is_array($label)) {
            if ($group !== $label[0]) {
                $html .= (null !== $group ? '</optgroup>' : '') . '<optgroup label="' . rex_escape($label[0]) . '">';
                $group = $label[0];
            }
            $label = $label[1];
        }
        $html .= '<option value="' . rex_escape((string) $value) . '"' . ((string) $value === $selected ? ' selected' : '') . '>' . rex_escape($label) . '</option>';
    }

    return $html . (null !== $group ? '</optgroup>' : '') . '</select>';
};
$rows = '';
$rules = array_merge(...array_map(static fn (string $t, array $f): array => array_map(static fn (string $n, array $r): array => ['table' => $t, 'field' => $n] + $r, array_keys($f), $f), array_keys(FieldPermissions::rules()), FieldPermissions::rules()));
$rules[] = ['table' => '', 'field' => '', 'perm' => '', 'list' => 'readonly'];
foreach ($rules as $i => $rule) {
    $rows .= '<tr>'
        . '<td>' . $select('fields_permissions[' . $i . '][target]', $targets, $rule['table'] . '|' . $rule['field'], rex_i18n::msg('fields_perm_choose_field')) . '</td>'
        . '<td>' . $select('fields_permissions[' . $i . '][perm]', $perms, $rule['perm'], rex_i18n::msg('fields_perm_choose_perm')) . '</td>'
        . '<td>' . $select('fields_permissions[' . $i . '][list]', ['readonly' => rex_i18n::msg('fields_perm_list_readonly'), 'hide' => rex_i18n::msg('fields_perm_list_hide')], $rule['list']) . '</td>'
        . '</tr>';
}
$body = '<p>' . rex_i18n::msg('fields_perm_intro') . '</p>'
    . '<table class="table"><thead><tr><th>' . rex_i18n::msg('fields_perm_field') . '</th><th>' . rex_i18n::msg('fields_perm_perm') . '</th><th>' . rex_i18n::msg('fields_perm_list') . '</th></tr></thead><tbody>' . $rows . '</tbody></table>'
    . '<p class="help-block">' . rex_i18n::msg('fields_perm_notice') . '</p>';
$fragment = new rex_fragment();
$fragment->setVar('class', 'edit', false);
$fragment->setVar('title', rex_i18n::msg('fields_perm_title'), false);
$fragment->setVar('body', $body, false);
$fragment->setVar('buttons', '<button class="btn btn-save" type="submit" name="fields_permissions_save" value="1">' . rex_i18n::msg('fields_perm_save') . '</button>', false);
echo '<form action="' . rex_url::currentBackendPage() . '" method="post">' . $permToken->getHiddenField() . $fragment->parse('core/page/section.php') . '</form>';

// Formular erstellen
$form = rex_config_form::factory('fields');

// --- Icon-Picker ---
$form->addFieldset(rex_i18n::msg('fields_config_icon_picker'));

$field = $form->addTextAreaField('icons_fontawesome');
$field->setLabel(rex_i18n::msg('fields_config_icons_fa'));
$field->setNotice(rex_i18n::msg('fields_config_icons_fa_notice'));

$field = $form->addTextAreaField('icons_uikit');
$field->setLabel(rex_i18n::msg('fields_config_icons_uikit'));
$field->setNotice(rex_i18n::msg('fields_config_icons_uikit_notice'));

$field = $form->addTextField('icon_sets');
$field->setLabel(rex_i18n::msg('fields_config_icon_sets'));
$field->setNotice(rex_i18n::msg('fields_config_icon_sets_notice'));

// --- IBAN ---
$form->addFieldset(rex_i18n::msg('fields_config_iban'));

$field = $form->addCheckboxField('iban_proxy_enabled');
$field->setLabel(rex_i18n::msg('fields_iban_proxy_enabled'));
$field->addOption('', 1);
$field->setNotice(rex_i18n::msg('fields_iban_proxy_notice'));

// Formular ausgeben
$fragment = new rex_fragment();
$fragment->setVar('class', 'edit', false);
$fragment->setVar('title', rex_i18n::msg('fields_config'), false);
$fragment->setVar('body', $form->get(), false);
echo $fragment->parse('core/page/section.php');
