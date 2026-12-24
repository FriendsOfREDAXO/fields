<?php

/**
 * YForm Fields Inline Value
 *
 * Ermöglicht das direkte Bearbeiten von Text/Textarea-Feldern in der Listenansicht.
 * Im Formular verhält es sich wie ein normales Text/Textarea-Feld.
 *
 * @package fields
 */
class rex_yform_value_fields_inline extends rex_yform_value_abstract
{
    public function enterObject(): void
    {
        // 1. Formular-Ansicht (Normales Verhalten)
        // Wir delegieren einfach an text oder textarea Logik, bzw. bauen es simpel nach.
        
        $type = $this->getElement('type'); // text, textarea
        if (!in_array($type, ['text', 'textarea'], true)) {
            $type = 'text';
        }

        if ($this->needsOutput() && $this->isViewable()) {
            
            // Standard Output für Formular (Add/Edit)
            if (!$this->isEditable()) {
                $this->params['form_output'][$this->getId()] = $this->parse('value.showvalue.tpl.php');
            } else {
                // Wir nutzen die Standard-Templates von YForm, wenn möglich, oder eigene simple.
                // Da wir "wrapper" Funktionalität wollen, müssen wir die properties setzen.

                $this->params['form_output'][$this->getId()] = $this->parse('value.text.tpl.php', ['type' => $type]);
                
                // HINWEIS: value.text.tpl.php behandelt normalerweise input type="text/email/..."
                // Für textarea bräuchten wir value.textarea.tpl.php
                
                if ($type === 'textarea') {
                     $this->params['form_output'][$this->getId()] = $this->parse('value.textarea.tpl.php');
                } else {
                     // Type attribute für input
                     $this->params['form_output'][$this->getId()] = $this->parse('value.text.tpl.php', ['type' => 'text']);
                }
            }
        }

        // 2. Datenbank-Speicherung
        $this->params['value_pool']['email'][$this->getName()] = $this->getValue();
        if ($this->saveInDB()) {
            $this->params['value_pool']['sql'][$this->getName()] = $this->getValue();
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function getDefinitions(): array
    {
        return [
            'type' => 'value',
            'name' => 'fields_inline',
            'values' => [
                'name' => ['type' => 'name',    'label' => rex_i18n::msg('yform_values_defaults_name')],
                'label' => ['type' => 'text',    'label' => rex_i18n::msg('yform_values_defaults_label')],
                'type' => ['type' => 'choice', 'label' => 'Type', 'choices' => 'text,textarea', 'default' => 'text'],
                'notice' => ['type' => 'text',    'label' => rex_i18n::msg('yform_values_defaults_notice')],
            ],
            'description' => 'Inline Edit Field',
            'db_type' => ['text', 'mediumtext'],
        ];
    }

    /**
     * Angepasste Listenansicht für Inline-Editing
     * Muss static sein, da YForm dies für setColumnFormat erwartet.
     *
     * @api Von YForm über setColumnFormat bzw. die Datensatz-Historie aufgerufen.
     *
     * @param array<string, mixed> $params
     * @return string
     */
    public static function getListValue($params)
    {
        $value = self::toString($params['subject'] ?? null); // Ensure string
        // Ohne Liste (z. B. Datensatz-Historie von YForm: getListValue() nur mit Wert) nur lesbar anzeigen –
        // die YForm-Liste ist rex_yform_list (keine Unterklasse von rex_list), daher nur auf ein Objekt mit getValue() prüfen
        if (!isset($params['list']) || !is_object($params['list']) || !method_exists($params['list'], 'getValue')) {
            return rex_escape(self::toString($params['subject'] ?? $params['value'] ?? ''));
        }
        $list = $params['list'];
        $field = self::getFieldDefinition($params); // Field definition

        $id = self::toString($list->getValue('id')); // Record ID

        $table = self::resolveTableName($list);

        $fieldName = self::toString($field['name'] ?? null);
        // Use Type from field definition or default to text
        $type = 'text';
        if (isset($field['type_name'])) {
             // In field array, specific type attributes might be stored differently depending on YForm version
             // But we need the configured "type" (text/textarea) from our value definition?
             // Actually, 'type' in $field array is usually the YForm Type Name (e.g. 'fields_inline').
             // We need our internal setting 'type'.
             // $field is an array representation of the column row in yform_field table.
             $type = self::toString($field['type'] ?? 'text');
        }

        
        // CSRF Token für API Schutz
        $token = rex_csrf_token::factory('fields_inline_edit')->getValue();

        // HTML Output Wrapper
        
        $displayValue = rex_escape($value);
        if ('' === $displayValue) {
            $displayValue = '&nbsp;<i class="rex-icon fa-pencil" style="opacity:0.3"></i>&nbsp;';
        } else {
            $displayValue = nl2br($displayValue);
        }

        return sprintf(
            '<div class="fields-inline-edit" 
                  data-table="%s" 
                  data-field="%s" 
                  data-id="%s" 
                  data-type="%s"
                  data-token="%s"
                  data-raw-value="%s"
                  title="%s">
                <div class="fields-inline-view">%s</div>
                <div class="fields-inline-input" style="display:none;"></div>
             </div>',
            rex_escape($table),
            rex_escape($fieldName),
            (int) $id,
            rex_escape($type),
            $token,
            rex_escape($value), // Store raw value
            rex_i18n::msg('edit'), // Tooltip
            $displayValue // Initial display value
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
