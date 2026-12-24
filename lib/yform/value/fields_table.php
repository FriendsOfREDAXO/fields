<?php

/**
 * YForm Value: Accessible Table
 *
 * Ein barrierefreier Tabelleneditor mit Header-Support und Caption.
 *
 * @package fields
 */
class rex_yform_value_fields_table extends rex_yform_value_abstract
{
    public function enterObject(): void
    {
        if ($this->needsOutput() && $this->isViewable()) {
            if (!$this->isEditable()) {
                $this->params['form_output'][$this->getId()] = $this->parse(
                    'value.view.tpl.php',
                    ['title' => $this->getLabel(), 'value' => $this->getValue()],
                );
            } else {
                $this->params['form_output'][$this->getId()] = $this->parse(
                    'value.fields_table.tpl.php',
                    [],
                );
            }
        }

        $this->params['value_pool']['email'][$this->getName()] = $this->getValue();
        if ($this->saveInDB()) {
            $this->params['value_pool']['sql'][$this->getName()] = $this->getValue();
        }
    }

    public function getDescription(): string
    {
        return 'fields_table|name|label|notice';
    }

    /**
     * @return array<string, mixed>
     */
    public function getDefinitions(): array
    {
        return [
            'type' => 'value',
            'name' => 'fields_table',
            'values' => [
                'name' => ['type' => 'name', 'label' => rex_i18n::msg('yform_values_defaults_name')],
                'label' => ['type' => 'text', 'label' => rex_i18n::msg('yform_values_defaults_label')],
                'min_cols' => ['type' => 'text', 'label' => 'Min. Spalten', 'notice' => 'Standard: 1'],
                'max_cols' => ['type' => 'text', 'label' => 'Max. Spalten', 'notice' => 'Leer lassen für unbegrenzt'],
                'min_rows' => ['type' => 'text', 'label' => 'Min. Zeilen', 'notice' => 'Standard: 1'],
                'max_rows' => ['type' => 'text', 'label' => 'Max. Zeilen', 'notice' => 'Leer lassen für unbegrenzt'],
                'header_row_policy' => ['type' => 'choice', 'label' => 'translate:fields_table_settings_row_policy', 'choices' => 'Benutzer entscheidet=user,Immer an=yes,Immer aus=no', 'default' => 'user'],
                'header_col_policy' => ['type' => 'choice', 'label' => 'translate:fields_table_settings_col_policy', 'choices' => 'Benutzer entscheidet=user,Immer an=yes,Immer aus=no', 'default' => 'user'],
                'enable_media' => ['type' => 'checkbox', 'label' => 'translate:fields_table_settings_enable_media', 'default' => 0],
                'enable_link' => ['type' => 'checkbox', 'label' => 'translate:fields_table_settings_enable_link', 'default' => 0],
                'enable_textarea' => ['type' => 'checkbox', 'label' => 'translate:fields_table_settings_enable_textarea', 'default' => 0],
                'notice' => ['type' => 'text', 'label' => rex_i18n::msg('yform_values_defaults_notice')],
            ],
            'description' => 'Ein barrierefreier Tabelleneditor',
            'db_type' => ['mediumtext'],
            'famous' => false,
        ];
    }

    /**
     * @api Von YForm über setColumnFormat bzw. die Datensatz-Historie aufgerufen.
     *
     * @param array<string, mixed> $params
     * @return string
     */
    public static function getListValue(array $params)
    {
        $value = $params['value'] ?? null;
        if (!is_string($value) || '' === $value || '0' === $value) {
            return '-';
        }

        $data = json_decode($value, true);
        if (!is_array($data) || !isset($data['rows']) || !is_array($data['rows'])) {
            return '-';
        }

        $rowCount = count($data['rows']);
        $colCount = isset($data['cols']) && is_array($data['cols']) ? count($data['cols']) : 0;

        if ($rowCount === 0) {
            return '-';
        }

        return sprintf('Tabelle (%d Zeilen, %d Spalten)', $rowCount, $colCount);
    }
}
