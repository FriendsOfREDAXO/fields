<?php

use FriendsOfRedaxo\Fields\FieldsTagging;

/**
 * YForm Value: Tagging
 *
 * Speichert Tags als JSON-Array mit Text und Farbe.
 * Format: [{"text":"php","color":"#3498db"}, ...]
 *
 * @package fields
 */
class rex_yform_value_fields_tagging extends rex_yform_value_abstract
{
    /** @var list<string> – delegiert an FieldsTagging::DEFAULT_COLORS */
    public const DEFAULT_COLORS = FieldsTagging::DEFAULT_COLORS;

    public function enterObject(): void
    {
        // YForm sets $this->value from POST automatically before calling enterObject()
        $value = (string) $this->getValue();

        // Normalize: parse submitted JSON, re-encode clean
        $tags = $this->decodeTagJson($value);
        $maxTags = max(0, (int) $this->getElement('max_tags'));
        if ($maxTags > 0 && count($tags) > $maxTags) {
            $tags = array_slice($tags, 0, $maxTags);
        }

        $value = $tags !== [] ? (string) json_encode($tags, JSON_UNESCAPED_UNICODE) : '';
        $this->setValue($value);

        if ($this->needsOutput() && $this->isViewable()) {
            $this->params['form_output'][$this->getId()] = $this->parse(
                'value.fields_tagging.tpl.php',
                [
                    'value'        => $value,
                    'tags'         => $tags,
                    'source_table' => (string) $this->getElement('source_table'),
                    'source_field' => (string) $this->getElement('source_field'),
                    'max_tags'     => $maxTags,
                    'colors'       => self::DEFAULT_COLORS,
                ],
            );
        }

        $this->params['value_pool']['email'][$this->getName()] = $this->getValue();
        if ($this->saveInDB()) {
            $this->params['value_pool']['sql'][$this->getName()] = $this->getValue();
        }
    }

    public function getDescription(): string
    {
        return 'fields_tagging|name|label|source_table|source_field|max_tags|list_editable|notice';
    }

    /**
     * @return array<string, mixed>
     */
    public function getDefinitions(): array
    {
        return [
            'type'  => 'value',
            'name'  => 'fields_tagging',
            'values' => [
                'name'          => ['type' => 'name', 'label' => rex_i18n::msg('yform_values_defaults_name')],
                'label'         => ['type' => 'text', 'label' => rex_i18n::msg('yform_values_defaults_label')],
                'source_table'  => ['type' => 'text', 'label' => rex_i18n::msg('fields_tagging_source_table')],
                'source_field' => ['type' => 'text', 'label' => rex_i18n::msg('fields_tagging_source_field')],
                'max_tags'      => ['type' => 'text', 'label' => rex_i18n::msg('fields_tagging_max_tags')],
                'list_editable' => ['type' => 'choice', 'label' => rex_i18n::msg('fields_tagging_list_editable'), 'choices' => '0,1', 'default' => '0', 'notice' => rex_i18n::msg('fields_tagging_list_editable_notice')],
                'notice'        => ['type' => 'text', 'label' => rex_i18n::msg('yform_values_defaults_notice')],
            ],
            'description' => rex_i18n::msg('fields_tagging_description'),
            'db_type'     => ['text'],
            'famous'      => false,
        ];
    }

    /**
     * @api Von YForm über setColumnFormat bzw. die Datensatz-Historie aufgerufen.
     *
     * @param array<string, mixed> $params
     */
    public static function getListValue(array $params): string
    {
        $fieldParams = $params['params'] ?? null;
        $field = is_array($fieldParams) && is_array($fieldParams['field'] ?? null) ? $fieldParams['field'] : [];
        $listEditable = '1' === self::toString($field['list_editable'] ?? '');

        $tags = self::decodeListTags(trim(self::toString($params['value'] ?? '')));

        // Inline-Edit-Modus braucht die Liste (fehlt z. B. in der Datensatz-Historie von YForm)
        $list = $params['list'] ?? null;
        if (!$listEditable || !is_object($list) || !method_exists($list, 'getValue') || !method_exists($list, 'getParams')) {
            return self::renderReadonlyTags($tags);
        }

        $listParams = $list->getParams();
        $table = self::toString(is_array($listParams) && isset($listParams['table_name']) ? $listParams['table_name'] : rex_request('table_name', 'string'));

        return self::renderInlineEditor($tags, $field, $table, (int) $list->getValue('id'));
    }

    private static function toString(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }

    /**
     * @return list<array{text: string, color: string}>
     */
    private static function decodeListTags(string $raw): array
    {
        if ('' === $raw) {
            return [];
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return [];
        }

        $tags = [];
        foreach ($decoded as $item) {
            if (is_array($item) && isset($item['text'])) {
                $tags[] = [
                    'text'  => self::toString($item['text']),
                    'color' => isset($item['color']) ? self::toString($item['color']) : '#7f8c8d',
                ];
            }
        }

        return $tags;
    }

    /**
     * @param list<array{text: string, color: string}> $tags
     */
    private static function renderReadonlyTags(array $tags): string
    {
        if ([] === $tags) {
            return '-';
        }

        $output = '';
        foreach ($tags as $item) {
            $output .= sprintf(
                '<span style="display:inline-block;background:%s;color:#fff;padding:2px 8px;border-radius:10px;font-size:11px;margin:1px 2px;">%s</span>',
                rex_escape($item['color']),
                rex_escape($item['text']),
            );
        }

        return $output;
    }

    /**
     * @param list<array{text: string, color: string}> $tags
     * @param array<mixed> $field
     */
    private static function renderInlineEditor(array $tags, array $field, string $table, int $id): string
    {
        $fieldName = self::toString($field['name'] ?? '');

        $sourceTable = trim(self::toString($field['source_table'] ?? ''));
        $sourceField = trim(self::toString($field['source_field'] ?? ''));
        if ('' === $sourceField) {
            $sourceField = $fieldName;
        }
        if ('' === $sourceTable) {
            $sourceTable = $table;
        }
        $prefix = rex::getTablePrefix();
        if ('' !== $sourceTable && str_starts_with($sourceTable, $prefix)) {
            $sourceTable = substr($sourceTable, strlen($prefix));
        }

        $maxTags = max(0, (int) self::toString($field['max_tags'] ?? 0));
        $token = rex_csrf_token::factory('fields_inline_edit')->getValue();
        $suggestUrl = rex_url::backendController(['rex-api-call' => 'fields_tagging_suggest']);

        $chips = '';
        foreach ($tags as $tag) {
            $chips .= sprintf(
                '<span class="fields-tagging-inline-chip" data-text="%s" data-color="%s" style="background:%s" title="%s"><span class="fields-tagging-inline-chip-text">%s</span><button type="button" class="fields-tagging-inline-remove" aria-label="%s">&times;</button></span>',
                rex_escape($tag['text']),
                rex_escape($tag['color']),
                rex_escape($tag['color']),
                rex_escape($tag['text']),
                rex_escape($tag['text']),
                rex_escape(rex_i18n::msg('delete')),
            );
        }

        $defaultColor = FieldsTagging::DEFAULT_COLORS[0];

        return sprintf(
            '<div class="fields-tagging-inline" data-table="%s" data-field="%s" data-id="%d" data-token="%s" data-api-suggest="%s" data-source-table="%s" data-source-field="%s" data-max-tags="%d" data-default-color="%s">'
            . '<div class="fields-tagging-inline-chips">%s</div>'
            . '<button type="button" class="fields-tagging-inline-add" title="%s"><i class="rex-icon fa-plus"></i></button>'
            . '</div>',
            rex_escape($table),
            rex_escape($fieldName),
            $id,
            rex_escape($token),
            rex_escape($suggestUrl),
            rex_escape($sourceTable),
            rex_escape($sourceField),
            $maxTags,
            rex_escape($defaultColor),
            $chips,
            rex_escape(rex_i18n::msg('add')),
        );
    }

    /**
     * @api Von YForm für das Suchformular des Tabellenmanagers aufgerufen.
     *
     * @param array{field: rex_yform_manager_field, searchForm: rex_yform} $params
     */
    public static function getSearchField($params): void
    {
        $field = $params['field'];

        $tags = self::getSearchTags($field);
        $choices = [
            '(empty)' => '(empty)',
            '!(empty)' => rex_i18n::msg('fields_search_not_empty'),
        ];

        $colorsByValue = [];

        foreach ($tags as $tag) {
            $text = $tag['text'];
            if ('' === $text) {
                continue;
            }

            $color = $tag['color'];
            $choices[$text] = $text;
            $colorsByValue[$text] = $color;
        }

        $params['searchForm']->setValueField('choice', [
            'name' => $field->getName(),
            'label' => $field->getLabel(),
            'choices' => $choices,
            'multiple' => 1,
            'expanded' => 1,
            'choice_attributes' => static function (string $value) use ($colorsByValue): array {
                if (!isset($colorsByValue[$value])) {
                    return [];
                }

                $color = $colorsByValue[$value];

                return [
                    'style' => 'accent-color:' . $color . ';',
                    'data-tag-color' => $color,
                ];
            },
        ]);
    }

    /**
     * @api Von YForm für die Suche im Tabellenmanager aufgerufen.
     *
     * @param array{value: mixed, query: rex_yform_manager_query<rex_yform_manager_dataset>, field: rex_yform_manager_field} $params
     * @return rex_yform_manager_query<rex_yform_manager_dataset>
     */
    public static function getSearchFilter($params)
    {
        $value = $params['value'];

        $query = $params['query'];
        $field = $query->getTableAlias() . '.' . $params['field']->getName();

        $self = new self();
        $values = $self->getArrayFromString($value);

        foreach ($values as $searchValue) {
            $searchValue = trim((string) $searchValue);
            if ('' === $searchValue) {
                continue;
            }

            switch ($searchValue) {
                case '(empty)':
                    $query->whereRaw(
                        $field . ' IS NULL OR ' . $field . ' = :fields_tagging_empty OR ' . $field . ' = :fields_tagging_empty_json',
                        [
                            'fields_tagging_empty' => '',
                            'fields_tagging_empty_json' => '[]',
                        ],
                    );
                    break;
                case '!(empty)':
                    $query->whereRaw(
                        $field . ' IS NOT NULL AND ' . $field . ' <> :fields_tagging_not_empty AND ' . $field . ' <> :fields_tagging_not_empty_json',
                        [
                            'fields_tagging_not_empty' => '',
                            'fields_tagging_not_empty_json' => '[]',
                        ],
                    );
                    break;
                default:
                    $needle = '"text":"' . str_replace('"', '\\"', $searchValue) . '"';
                    $needle = str_replace(['%', '_'], ['\\%', '\\_'], $needle);
                    $query->where($field, '%' . $needle . '%', 'LIKE');
                    break;
            }
        }

        return $query;
    }

    /**
     * @return list<array{text:string,color:string}>
     */
    private static function getSearchTags(rex_yform_manager_field $field): array
    {
        $sourceTable = trim((string) $field->getElement('source_table'));
        $sourceField = trim((string) $field->getElement('source_field'));

        if ('' === $sourceField) {
            $sourceField = (string) $field->getName();
        }

        if ('' === $sourceTable) {
            $sourceTable = trim((string) $field->getElement('table_name'));
        }

        if ('' === $sourceTable || '' === $sourceField) {
            return [];
        }

        $prefix = rex::getTablePrefix();
        if (str_starts_with($sourceTable, $prefix)) {
            $sourceTable = substr($sourceTable, strlen($prefix));
        }

        if ('' === $sourceTable) {
            return [];
        }

        return FieldsTagging::collectFromTable($sourceTable, $sourceField);
    }

    /**
     * @return list<array{text:string,color:string}>
     */
    public function decodeTagJson(string $raw): array
    {
        return FieldsTagging::decode($raw);
    }
}
