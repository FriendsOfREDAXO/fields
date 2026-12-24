<?php

/**
 * YForm Value: Opening Hours
 *
 * Öffnungszeiten-Widget mit regulären und Sonderöffnungszeiten.
 * Speichert als JSON, kompatibel mit OpeningHoursHelper.
 *
 * @package fields
 */
class rex_yform_value_fields_opening_hours extends rex_yform_value_abstract
{
    private const WEEKDAYS = [
        'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday',
    ];

    public function enterObject(): void
    {
        $value = $this->getValue();

        // JSON validieren und Standardstruktur sicherstellen
        $data = $this->normalizeData($value);
        $this->setValue(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        if ($this->needsOutput() && $this->isViewable()) {
            $this->params['form_output'][$this->getId()] = $this->parse(
                'value.fields_opening_hours.tpl.php',
                [
                    'data' => $data,
                    'weekdays' => self::WEEKDAYS,
                ],
            );
        }

        $this->params['value_pool']['email'][$this->getName()] = $this->getValue();
        if ($this->saveInDB()) {
            $this->params['value_pool']['sql'][$this->getName()] = $this->getValue();
        }
    }

    /**
     * Daten normalisieren und Standardwerte setzen
     *
     * @return array<mixed>
     */
    private function normalizeData(mixed $json): array
    {
        $decoded = (is_string($json) && '' !== $json) ? json_decode($json, true) : null;
        if (!is_array($decoded)) {
            $default = [
                'regular' => [],
                'special' => [],
                'note' => '',
            ];
            foreach (self::WEEKDAYS as $day) {
                $default['regular'][$day] = ['status' => 'closed', 'times' => []];
            }
            return $default;
        }

        // Reguläre Zeiten sicherstellen
        $regular = $decoded['regular'] ?? [];
        if (!is_array($regular)) {
            $regular = [];
        }
        foreach (self::WEEKDAYS as $day) {
            if (!isset($regular[$day])) {
                $regular[$day] = ['status' => 'closed', 'times' => []];
            }
        }
        $decoded['regular'] = $regular;

        $decoded['special'] = $decoded['special'] ?? [];
        $decoded['note'] = $decoded['note'] ?? '';

        return $decoded;
    }

    public function getDescription(): string
    {
        return 'fields_opening_hours|name|label|';
    }

    /**
     * @return array<string, mixed>
     */
    public function getDefinitions(): array
    {
        return [
            'type' => 'value',
            'name' => 'fields_opening_hours',
            'values' => [
                'name' => ['type' => 'name', 'label' => rex_i18n::msg('yform_values_defaults_name')],
                'label' => ['type' => 'text', 'label' => rex_i18n::msg('yform_values_defaults_label')],
                'notice' => ['type' => 'text', 'label' => rex_i18n::msg('yform_values_defaults_notice')],
            ],
            'description' => rex_i18n::msg('fields_opening_hours_description'),
            'db_type' => ['text'],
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
        if (!is_array($data) || [] === $data) {
            return '-';
        }

        $regular = $data['regular'] ?? [];
        $special = $data['special'] ?? [];

        $out = self::formatOpenDays(self::getOpenDays(is_array($regular) ? $regular : []));

        if (is_array($special) && [] !== $special) {
            $out .= ' <span class="label label-info" title="Sonderöffnungszeiten">+' . count($special) . ' Sonder</span>';
        }

        return $out;
    }

    /**
     * Kürzel der Wochentage, die geöffnet sind und Zeiten haben.
     *
     * @param array<mixed> $regular
     * @return list<string>
     */
    private static function getOpenDays(array $regular): array
    {
        $mapping = [
            'monday' => 'Mo', 'tuesday' => 'Di', 'wednesday' => 'Mi',
            'thursday' => 'Do', 'friday' => 'Fr', 'saturday' => 'Sa', 'sunday' => 'So',
        ];

        $openDays = [];
        foreach ($mapping as $en => $de) {
            $day = $regular[$en] ?? null;
            if (!is_array($day) || 'open' !== ($day['status'] ?? '')) {
                continue;
            }
            $times = $day['times'] ?? [];
            if (false !== $times && '' !== $times && '0' !== $times && 0 !== $times && 0.0 !== $times && [] !== $times) {
                $openDays[] = $de;
            }
        }

        return $openDays;
    }

    /**
     * @param list<string> $openDays
     */
    private static function formatOpenDays(array $openDays): string
    {
        if ([] === $openDays) {
            return '<span class="label label-default">Geschlossen</span>';
        }

        $count = count($openDays);
        if ($count <= 3) {
            return '<span class="label label-success">' . implode(', ', $openDays) . '</span>';
        }
        if (7 === $count) {
            return '<span class="label label-success">Täglich</span>';
        }
        if (5 === $count && in_array('Mo', $openDays, true) && in_array('Fr', $openDays, true)) {
            return '<span class="label label-success">Mo-Fr</span>';
        }

        return '<span class="label label-success">' . $count . ' Tage</span>';
    }
}
