<?php

/**
 * YForm Fields Inline Switch Value
 *
 * Ermöglicht das direkte Bearbeiten von Checkbox-Feldern in der Listenansicht (Toggle).
 *
 * @package fields
 */
class rex_yform_value_fields_inline_switch extends rex_yform_value_abstract
{
    public function enterObject(): void
    {
        $this->normalizeValue();

        if ($this->needsOutput() && $this->isViewable()) {
            if (!$this->isEditable()) {
                $this->params['form_output'][$this->getId()] = $this->parse('value.showvalue.tpl.php');
            } else {
                $this->params['form_output'][$this->getId()] = $this->renderFormSwitch();
            }
        }

        $this->params['value_pool']['email'][$this->getName()] = $this->getValue();
        if ($this->saveInDB()) {
            $this->params['value_pool']['sql'][$this->getName()] = $this->getValue();
        }
    }

    /**
     * Wert wie bei der YForm-Checkbox: 0/1, bei neuen Datensätzen der Standardwert.
     */
    private function normalizeValue(): void
    {
        if (self::equalsOne($this->params['send']) && !self::equalsOne($this->getValue())) {
            $this->setValue(0);
        } elseif (!self::isLooseEmptyString($this->getValue())) {
            $this->setValue(self::equalsOne($this->getValue()) ? '1' : '0');
        } else {
            $default = $this->getElement('default');
            $this->setValue((string) (is_scalar($default) ? (int) $default : 0));
        }
    }

    private function renderFormSwitch(): string
    {
        $value = $this->getValue();
        $value = is_scalar($value) ? (int) $value : 0;

        // Echte Checkbox mit role="switch" (Tastatur, Screenreader, change-Event – z. B. für fields_conditional),
        // optisch als Schalter; das hidden-Feld davor liefert 0, wenn der Schalter aus ist.
        $attributes = [
            'type' => 'checkbox',
            'class' => 'fields-switch-input',
            'role' => 'switch',
            'id' => $this->getFieldId(),
            'name' => $this->getFieldName(),
            'value' => 1,
        ];
        if (1 === $value) {
            $attributes['checked'] = 'checked';
        }
        $attributes = $this->getAttributeElements($attributes, ['required', 'disabled', 'autofocus']);

        $notices = [];
        if (!self::isLooseEmptyString($this->getElement('notice'))) {
            $notices[] = rex_i18n::translate($this->getElement('notice'), false);
        }
        if (isset($this->params['warning_messages'][$this->getId()]) && !$this->params['hide_field_warning_messages']) {
            $notices[] = '<span class="text-warning">' . rex_i18n::translate($this->params['warning_messages'][$this->getId()], false) . '</span>';
        }

        return '<div class="' . trim('checkbox fields-form-switch-group ' . $this->getHTMLClass() . ' ' . $this->getWarningClass()) . '" id="' . $this->getHTMLId() . '">'
            . '<label>'
            . '<input type="hidden" name="' . $this->getFieldName() . '" value="0">'
            . '<input ' . implode(' ', $attributes) . '>'
            . '<span class="fields-inline-switch fields-form-switch" aria-hidden="true"><span class="fields-switch-slider"></span></span>'
            . $this->getLabel()
            . '</label>'
            . ([] !== $notices ? '<p class="help-block small">' . implode('<br />', $notices) . '</p>' : '')
            . '</div>';
    }

    /**
     * Entspricht 1 == $value (PHP 8).
     */
    private static function equalsOne(mixed $value): bool
    {
        return true === $value || (is_numeric($value) && 1.0 === (float) $value);
    }

    /**
     * Entspricht '' == $value (PHP 8): null, '' und false.
     */
    private static function isLooseEmptyString(mixed $value): bool
    {
        return null === $value || '' === $value || false === $value;
    }

    /**
     * @return array<string, mixed>
     */
    public function getDefinitions(): array
    {
        return [
            'type' => 'value',
            'name' => 'fields_inline_switch',
            'values' => [
                'name' => ['type' => 'name',    'label' => rex_i18n::msg('yform_values_defaults_name')],
                'label' => ['type' => 'text',    'label' => rex_i18n::msg('yform_values_defaults_label')],
                'options' => ['type' => 'text',    'label' => 'Werte (0,1)'], // Hardcoded label to avoid missing translation key
                'default' => ['type' => 'choice', 'label' => rex_i18n::msg('yform_values_checkbox_default'), 'choices' => '0,1', 'default' => '0'],
                'notice' => ['type' => 'text',    'label' => rex_i18n::msg('yform_values_defaults_notice')],
            ],
            'description' => 'Inline Edit Switch (Checkbox)',
            'db_type' => ['tinyint(1)', 'int'],
        ];
    }

    /**
     * @api Von YForm über setColumnFormat bzw. die Datensatz-Historie aufgerufen.
     *
     * @param array<string, mixed> $params
     * @return string
     */
    public static function getListValue($params)
    {
        $subject = $params['subject'] ?? null;
        $value = is_scalar($subject) ? (int) $subject : 0;
        // Ohne Liste (z. B. Datensatz-Historie von YForm: getListValue() nur mit Wert) nur lesbar anzeigen –
        // die YForm-Liste ist rex_yform_list (keine Unterklasse von rex_list), daher nur auf ein Objekt mit getValue() prüfen
        if (!isset($params['list']) || !is_object($params['list']) || !method_exists($params['list'], 'getValue')) {
            $raw = $params['subject'] ?? $params['value'] ?? 0;
            return 1 === (is_scalar($raw) ? (int) $raw : 0) ? rex_i18n::msg('yes') : rex_i18n::msg('no');
        }
        $list = $params['list'];
        $field = self::getFieldDefinition($params);

        $id = self::toString($list->getValue('id'));

        // Try to get table name
        $table = self::resolveTableName($list);

        $fieldName = self::toString($field['name'] ?? null);
        
        // CSRF Token
        $token = rex_csrf_token::factory('fields_inline_edit')->getValue();
        
        $activeClass = (1 === $value) ? 'fields-switch-active' : '';

        // Schalter in der Liste: <button role="switch"> – per Tastatur erreichbar und bedienbar (Leertaste/Enter),
        // Screenreader hören Name (Feldbeschriftung) und Zustand (aria-checked).
        // Inline styles only for dimensions/layout are avoided; colors and positions come from CSS classes
        // so Dark Mode and JS state updates work.
        $label = rex_i18n::translate(self::toString($field['label'] ?? $fieldName), false);

        return sprintf(
            '<button type="button" role="switch" aria-checked="%s" aria-label="%s" class="fields-inline-switch %s"
                  data-table="%s"
                  data-field="%s"
                  data-id="%s"
                  data-token="%s"
                  data-value="%s"
                  title="%s">
                <span class="fields-switch-slider" aria-hidden="true"></span>
             </button>',
            1 === $value ? 'true' : 'false',
            rex_escape($label),
            $activeClass,
            rex_escape($table),
            rex_escape($fieldName),
            (int) $id,
            $token,
            $value,
            rex_escape($label)
        );
    }

    private static function toString(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }

    /**
     * Felddefinition (Array) aus den Listen-Parametern.
     *
     * @param array<string, mixed> $params
     * @return array<mixed>
     */
    private static function getFieldDefinition(array $params): array
    {
        $fieldParams = $params['params'] ?? null;

        return is_array($fieldParams) && is_array($fieldParams['field'] ?? null) ? $fieldParams['field'] : [];
    }

    /**
     * Tabellenname aus den Listen-Parametern, ersatzweise aus dem Request.
     */
    private static function resolveTableName(object $list): string
    {
        $table = '';
        // 1. Try from List params (YForm Manager usually sets this)
        $listParams = method_exists($list, 'getParams') ? $list->getParams() : [];
        if (is_array($listParams) && isset($listParams['table_name'])) {
            $table = $listParams['table_name'];
        }
        // 2. Try from Request as fallback
        if (!is_string($table) || '' === $table || '0' === $table) {
            $table = rex_request('table_name', 'string');
        }

        return $table;
    }
}
