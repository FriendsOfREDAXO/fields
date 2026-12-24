<?php

/**
 * YForm Fields Inline Number Value
 *
 * Ermöglicht das direkte Bearbeiten von Zahlen-Feldern in der Listenansicht.
 * Im Formular verhält es sich wie ein normales Number-Feld.
 *
 * @package fields
 */
class rex_yform_value_fields_inline_number extends rex_yform_value_abstract
{
    public function enterObject(): void
    {
        $value = $this->getValue();
        // entspricht '' == $value (PHP 8): null, '' und false
        if ((null === $value || '' === $value || false === $value) && !$this->params['send']) {
            $this->setValue($this->getElement('default'));
        }

        if ('' === $this->getValue()) {
            $this->setValue(null);
        } else {
            $this->setValue($this->getValue());
        }

        $this->params['value_pool']['email'][$this->getName()] = $this->getValue();
        if ($this->saveInDB()) {
            $this->params['value_pool']['sql'][$this->getName()] = $this->getValue();
        }

        if (!$this->needsOutput() || !$this->isViewable()) {
            return;
        }

        if (!$this->isEditable()) {
            $this->params['form_output'][$this->getId()] = $this->parse(
                ['value.number-view.tpl.php', 'value.integer-view.tpl.php', 'value.view.tpl.php'],
                ['prepend' => $this->getElement('unit')],
            );
        } else {
            $type = 'text';
            if ('input:number' === $this->getElement('widget')) {
                $type = 'number';
            }
            $this->params['form_output'][$this->getId()] = $this->parse(
                ['value.number.tpl.php', 'value.integer.tpl.php', 'value.text.tpl.php'],
                ['prepend' => $this->getElement('unit'), 'type' => $type],
            );
        }
    }

    public function getDescription(): string
    {
        return 'fields_inline_number|name|label|precision|scale|defaultwert|[no_db]|[unit]|[notice]|[attributes]';
    }

    /**
     * @return array<string, mixed>
     */
    public function getDefinitions(): array
    {
        return [
            'type' => 'value',
            'name' => 'fields_inline_number',
            'values' => [
                'name' => ['type' => 'name',    'label' => rex_i18n::msg('yform_values_defaults_name')],
                'label' => ['type' => 'text',    'label' => rex_i18n::msg('yform_values_defaults_label')],
                'precision' => ['type' => 'integer', 'label' => rex_i18n::msg('yform_values_number_precision'), 'default' => '10'],
                'scale' => ['type' => 'integer', 'label' => rex_i18n::msg('yform_values_number_scale'), 'default' => '2'],
                'default' => ['type' => 'text',    'label' => rex_i18n::msg('yform_values_number_default')],
                'no_db' => ['type' => 'no_db',   'label' => rex_i18n::msg('yform_values_defaults_table'),  'default' => 0],
                'widget' => ['type' => 'choice', 'label' => rex_i18n::msg('yform_values_defaults_widgets'), 'choices' => ['input:text' => 'input:text', 'input:number' => 'input:number'], 'default' => 'input:text'],
                'unit' => ['type' => 'text',    'label' => rex_i18n::msg('yform_values_defaults_unit')],
                'notice' => ['type' => 'text',    'label' => rex_i18n::msg('yform_values_defaults_notice')],
                'attributes' => ['type' => 'text',    'label' => rex_i18n::msg('yform_values_defaults_attributes'), 'notice' => rex_i18n::msg('yform_values_defaults_attributes_notice')],
            ],
            'validates' => [
                ['type' => ['name' => 'precision', 'type' => 'integer', 'message' => rex_i18n::msg('yform_values_number_error_precision', '1', '65'), 'not_required' => false]],
                ['type' => ['name' => 'scale', 'type' => 'integer', 'message' => rex_i18n::msg('yform_values_number_error_scale', '0', '30'), 'not_required' => false]],
                ['compare' => ['name' => 'scale', 'name2' => 'precision', 'message' => rex_i18n::msg('yform_values_number_error_compare'), 'compare_type' => '>']],
                ['intfromto' => ['name' => 'precision', 'from' => '1', 'to' => '65', 'message' => rex_i18n::msg('yform_values_number_error_precision', '1', '65')]],
                ['intfromto' => ['name' => 'scale', 'from' => '0', 'to' => '30', 'message' => rex_i18n::msg('yform_values_number_error_scale', '0', '30')]],
            ],
            'description' => rex_i18n::msg('fields_inline_number_description'),
            'db_type' => ['DECIMAL({precision},{scale})'],
            'hooks' => [
                'preCreate' => static function (rex_yform_manager_field $field, $db_type) {
                    $db_type = str_replace('{precision}', (string) ($field->getElement('precision') ?? 6), $db_type);
                    $db_type = str_replace('{scale}', (string) ($field->getElement('scale') ?? 2), $db_type);
                    return $db_type;
                },
            ],
            'db_null' => true,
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
        // Ohne Liste (z. B. Datensatz-Historie von YForm: getListValue() nur mit Wert) nur lesbar anzeigen –
        // die YForm-Liste ist rex_yform_list (keine Unterklasse von rex_list), daher nur auf ein Objekt mit getValue() prüfen
        if (!isset($params['list']) || !is_object($params['list']) || !method_exists($params['list'], 'getValue')) {
            return rex_escape(self::toString($params['subject'] ?? $params['value'] ?? ''));
        }
        $value = self::toString($params['subject'] ?? null);
        $list = $params['list'];
        $field = self::getFieldDefinition($params);

        $id = self::toString($list->getValue('id'));

        $table = self::resolveTableName($list);

        $fieldName = self::toString($field['name'] ?? null);
        // Unit from Definition (original 'unit' param)
        $unit = self::toString($field['unit'] ?? '');

        // Formatting based on scale/precision if available
        $formattedValue = rex_escape($value);
        $scale = $field['scale'] ?? null;
        if ('' !== $value && is_numeric($scale)) {
            $formattedValue = number_format((float) $value, (int) $scale, ',', '.');
        }

        // CSRF Token
        $token = rex_csrf_token::factory('fields_inline_edit')->getValue();

        $displayValue = $formattedValue;
        if ('' === $value) {
             $displayValue = '&nbsp;<i class="rex-icon fa-pencil" style="opacity:0.3"></i>&nbsp;';
        } elseif ('' !== $unit && '0' !== $unit) {
             $displayValue = $displayValue . ' ' . '<span class="text-muted">'.rex_escape($unit).'</span>';
        }

        return sprintf(
            '<div class="fields-inline-edit" 
                  data-table="%s" 
                  data-field="%s" 
                  data-id="%s" 
                  data-type="number"
                  data-token="%s"
                  data-raw-value="%s"
                  title="%s">
                <div class="fields-inline-view">%s</div>
                <div class="fields-inline-input" style="display:none;"></div>
             </div>',
            rex_escape($table),
            rex_escape($fieldName),
            (int) $id,
            $token,
            rex_escape($value),
            rex_i18n::msg('edit'),
            $displayValue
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
