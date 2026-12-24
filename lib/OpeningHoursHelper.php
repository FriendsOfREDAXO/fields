<?php

namespace FriendsOfRedaxo\Fields;

/**
 * Helper-Klasse für die Frontend-Ausgabe von Öffnungszeiten
 *
 * Kopie/Adaption aus TemplateManager, standalone nutzbar.
 *
 * @api
 * @package fields
 */
class OpeningHoursHelper
{
    /** @var array<mixed> */
    private array $data = [];
    private string $locale = 'de';

    /** @var array<string, array<mixed>> */
    private array $translations = [
        'de' => [
            'weekdays' => [
                'monday' => 'Montag', 'tuesday' => 'Dienstag', 'wednesday' => 'Mittwoch',
                'thursday' => 'Donnerstag', 'friday' => 'Freitag', 'saturday' => 'Samstag', 'sunday' => 'Sonntag',
            ],
            'weekdays_short' => [
                'monday' => 'Mo', 'tuesday' => 'Di', 'wednesday' => 'Mi',
                'thursday' => 'Do', 'friday' => 'Fr', 'saturday' => 'Sa', 'sunday' => 'So',
            ],
            'status' => ['closed' => 'Geschlossen', 'open_24h' => '24 Stunden geöffnet', 'open' => 'Geöffnet'],
            'labels' => [
                'today' => 'heute', 'opening_hours' => 'Öffnungszeiten', 'special_hours' => 'Sonderöffnungszeiten',
                'we_are_open' => 'Wir haben geöffnet', 'we_are_closed' => 'Wir haben geschlossen',
                'opens_at' => 'Öffnet um', 'closes_at' => 'Schließt um', 'time_suffix' => 'Uhr',
            ],
        ],
        'en' => [
            'weekdays' => [
                'monday' => 'Monday', 'tuesday' => 'Tuesday', 'wednesday' => 'Wednesday',
                'thursday' => 'Thursday', 'friday' => 'Friday', 'saturday' => 'Saturday', 'sunday' => 'Sunday',
            ],
            'weekdays_short' => [
                'monday' => 'Mon', 'tuesday' => 'Tue', 'wednesday' => 'Wed',
                'thursday' => 'Thu', 'friday' => 'Fri', 'saturday' => 'Sat', 'sunday' => 'Sun',
            ],
            'status' => ['closed' => 'Closed', 'open_24h' => 'Open 24 hours', 'open' => 'Open'],
            'labels' => [
                'today' => 'today', 'opening_hours' => 'Opening Hours', 'special_hours' => 'Special Hours',
                'we_are_open' => 'We are open', 'we_are_closed' => 'We are closed',
                'opens_at' => 'Opens at', 'closes_at' => 'Closes at', 'time_suffix' => '',
            ],
        ],
    ];

    private const WEEKDAY_ORDER = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];

    public function __construct(?string $json, string $locale = 'de')
    {
        $this->locale = $locale;
        $decoded = null !== $json && '' !== $json ? json_decode($json, true) : null;
        if (is_array($decoded)) {
            $this->data = $decoded;
        }
    }

    /**
     * @param array<mixed> $translations
     */
    public function setTranslations(string $locale, array $translations): self
    {
        $this->translations[$locale] = array_replace_recursive(
            $this->translations[$this->locale] ?? $this->translations['de'],
            $translations,
        );
        $this->locale = $locale;
        return $this;
    }

    public function setLocale(string $locale): self
    {
        $this->locale = $locale;
        return $this;
    }

    public function translate(string $key, ?string $fallback = null): string
    {
        $value = $this->translations[$this->locale] ?? $this->translations['de'];
        foreach (explode('.', $key) as $part) {
            if (!is_array($value) || !isset($value[$part])) {
                return $fallback ?? $key;
            }
            $value = $value[$part];
        }
        return is_string($value) ? $value : ($fallback ?? $key);
    }

    public function hasData(): bool
    {
        return isset($this->data['regular']);
    }

    public function getNote(): ?string
    {
        $note = self::str($this->data['note'] ?? null);
        return '' !== $note && '0' !== $note ? $note : null;
    }

    public function hasNote(): bool
    {
        return null !== $this->getNote();
    }

    /**
     * @return array<string, array{key: string, label: string, label_short: string, label_full: string, status: string, status_label: string, is_today: bool, is_open: bool, is_closed: bool, is_24h: bool, times: array<mixed>, times_formatted: string, formatted: string}>
     */
    public function getRegular(bool $shortLabels = false): array
    {
        if (!$this->hasData()) {
            return [];
        }
        $result = [];
        $todayKey = $this->getTodayKey();
        $labelKey = $shortLabels ? 'weekdays_short' : 'weekdays';
        foreach (self::WEEKDAY_ORDER as $dayKey) {
            $result[$dayKey] = $this->buildDay($dayKey, $labelKey, $dayKey === $todayKey);
        }
        return $result;
    }

    /**
     * @return list<array{label: string, label_full: string, days: non-empty-list<string>, day_count: int, status: string, status_label: string, is_open: bool, is_closed: bool, is_24h: bool, times: array<mixed>, times_formatted: string, formatted: string, contains_today: bool}>
     */
    public function getRegularGrouped(): array
    {
        if (!$this->hasData()) {
            return [];
        }
        /** @var list<array{signature: string, days: non-empty-list<string>, first_day: array{key: string, label: string, label_short: string, label_full: string, status: string, status_label: string, is_today: bool, is_open: bool, is_closed: bool, is_24h: bool, times: array<mixed>, times_formatted: string, formatted: string}, last_day: array{key: string, label: string, label_short: string, label_full: string, status: string, status_label: string, is_today: bool, is_open: bool, is_closed: bool, is_24h: bool, times: array<mixed>, times_formatted: string, formatted: string}, contains_today: bool}> $groups */
        $groups = [];
        foreach ($this->getRegular() as $dayKey => $day) {
            $signature = $day['status'] . '|' . (string) json_encode($day['times']);
            $last = array_key_last($groups);
            if (null !== $last && $groups[$last]['signature'] === $signature) {
                $groups[$last]['days'][] = $dayKey;
                $groups[$last]['last_day'] = $day;
                $groups[$last]['contains_today'] = $groups[$last]['contains_today'] || $day['is_today'];
                continue;
            }
            $groups[] = [
                'signature' => $signature,
                'days' => [$dayKey],
                'first_day' => $day,
                'last_day' => $day,
                'contains_today' => $day['is_today'],
            ];
        }
        return array_map($this->finalizeGroup(...), $groups);
    }

    /**
     * @return list<array{date: string, date_resolved: string|null, date_formatted: string, name: string, display_name: string, status: string, status_label: string, is_holiday: mixed, is_open: bool, is_closed: bool, times: array<mixed>, times_formatted: string, formatted: string}>
     */
    public function getSpecial(?int $limit = null, bool $futureOnly = false): array
    {
        $result = [];
        $today = date('Y-m-d');
        foreach ($this->getSpecialEntries() as $entry) {
            $special = $this->buildSpecial(self::arr($entry));
            if ($futureOnly && null !== $special['date_resolved'] && $special['date_resolved'] < $today) {
                continue;
            }
            $result[] = $special;
        }
        usort($result, static function (array $a, array $b): int {
            return strcmp($a['date_resolved'] ?? $a['date'], $b['date_resolved'] ?? $b['date']);
        });
        if ($limit !== null && $limit > 0) {
            $result = array_slice($result, 0, $limit);
        }
        return $result;
    }

    /**
     * @return array{key: string, label: string, label_short: string, label_full: string, status: string, status_label: string, is_today: bool, is_open: bool, is_closed: bool, is_24h: bool, times: array<mixed>, times_formatted: string, formatted: string}|null
     */
    public function getToday(): ?array
    {
        $regular = $this->getRegular();
        $todayKey = $this->getTodayKey();
        return $regular[$todayKey] ?? null;
    }

    public function isOpenNow(): bool
    {
        if (!$this->hasData()) {
            return false;
        }
        $currentTime = date('H:i');
        $special = $this->findSpecial(date('Y-m-d'));
        if (null !== $special) {
            return 'closed' !== self::str($special['status'] ?? null, 'closed')
                && OpeningHoursSlots::contains(self::arr($special['times'] ?? null), $currentTime);
        }
        $todayData = $this->getRegularDayData($this->getTodayKey());
        $status = self::str($todayData['status'] ?? null, 'closed');
        if ($status === 'closed') {
            return false;
        }
        if ($status === '24h') {
            return true;
        }
        return OpeningHoursSlots::contains(self::arr($todayData['times'] ?? null), $currentTime);
    }

    /**
     * @return array{is_open: bool, label: string, today: array{key: string, label: string, label_short: string, label_full: string, status: string, status_label: string, is_today: bool, is_open: bool, is_closed: bool, is_24h: bool, times: array<mixed>, times_formatted: string, formatted: string}|null, next_change: string|null, next_change_label: string|null}
     */
    public function getCurrentStatus(): array
    {
        $isOpen = $this->isOpenNow();
        $today = $this->getToday();
        $result = [
            'is_open' => $isOpen,
            'label' => $isOpen ? $this->translate('labels.we_are_open') : $this->translate('labels.we_are_closed'),
            'today' => $today,
            'next_change' => null,
            'next_change_label' => null,
        ];
        $next = null !== $today && $today['status'] === 'open'
            ? OpeningHoursSlots::nextChange($today['times'], $isOpen, date('H:i'))
            : null;
        if (null !== $next) {
            $result['next_change'] = $next['time'];
            $result['next_change_label'] = $this->withTimeSuffix($this->translate($next['label']) . ' ' . $next['time']);
        }
        return $result;
    }

    /**
     * @return array<mixed>
     */
    public function getRawData(): array
    {
        return $this->data;
    }

    /**
     * @return array{key: string, label: string, label_short: string, label_full: string, status: string, status_label: string, is_today: bool, is_open: bool, is_closed: bool, is_24h: bool, times: array<mixed>, times_formatted: string, formatted: string}
     */
    private function buildDay(string $dayKey, string $labelKey, bool $isToday): array
    {
        $dayData = $this->getRegularDayData($dayKey);
        $status = self::str($dayData['status'] ?? null, 'closed');
        $times = self::arr($dayData['times'] ?? null);
        return [
            'key' => $dayKey,
            'label' => $this->translate($labelKey . '.' . $dayKey),
            'label_short' => $this->translate('weekdays_short.' . $dayKey),
            'label_full' => $this->translate('weekdays.' . $dayKey),
            'status' => $status,
            'status_label' => $this->getStatusLabel($status),
            'is_today' => $isToday,
            'is_open' => $status === 'open' || $status === '24h',
            'is_closed' => $status === 'closed',
            'is_24h' => $status === '24h',
            'times' => $times,
            'times_formatted' => $this->formatTimeSlots($times),
            'formatted' => $this->formatDayStatus($status, $times),
        ];
    }

    /**
     * @param array{signature: string, days: non-empty-list<string>, first_day: array{key: string, label: string, label_short: string, label_full: string, status: string, status_label: string, is_today: bool, is_open: bool, is_closed: bool, is_24h: bool, times: array<mixed>, times_formatted: string, formatted: string}, last_day: array{key: string, label: string, label_short: string, label_full: string, status: string, status_label: string, is_today: bool, is_open: bool, is_closed: bool, is_24h: bool, times: array<mixed>, times_formatted: string, formatted: string}, contains_today: bool} $group
     * @return array{label: string, label_full: string, days: non-empty-list<string>, day_count: int, status: string, status_label: string, is_open: bool, is_closed: bool, is_24h: bool, times: array<mixed>, times_formatted: string, formatted: string, contains_today: bool}
     */
    private function finalizeGroup(array $group): array
    {
        $firstDay = $group['first_day'];
        $lastDay = $group['last_day'];
        $dayCount = count($group['days']);
        $separator = $dayCount === 2 ? ', ' : ' - ';
        $label = $dayCount === 1 ? $firstDay['label_short'] : $firstDay['label_short'] . $separator . $lastDay['label_short'];
        $labelFull = $dayCount === 1 ? $firstDay['label_full'] : $firstDay['label_full'] . $separator . $lastDay['label_full'];
        return [
            'label' => $label, 'label_full' => $labelFull, 'days' => $group['days'],
            'day_count' => $dayCount, 'status' => $firstDay['status'], 'status_label' => $firstDay['status_label'],
            'is_open' => $firstDay['is_open'], 'is_closed' => $firstDay['is_closed'], 'is_24h' => $firstDay['is_24h'],
            'times' => $firstDay['times'], 'times_formatted' => $firstDay['times_formatted'],
            'formatted' => $firstDay['formatted'], 'contains_today' => $group['contains_today'],
        ];
    }

    /**
     * @param array<mixed> $entry
     * @return array{date: string, date_resolved: string|null, date_formatted: string, name: string, display_name: string, status: string, status_label: string, is_holiday: mixed, is_open: bool, is_closed: bool, times: array<mixed>, times_formatted: string, formatted: string}
     */
    private function buildSpecial(array $entry): array
    {
        $date = self::str($entry['date'] ?? null);
        $status = self::str($entry['status'] ?? null, 'closed');
        $times = self::arr($entry['times'] ?? null);
        $name = self::str($entry['name'] ?? null);
        $actualDate = OpeningHoursDates::resolve($date);
        return [
            'date' => $date, 'date_resolved' => $actualDate,
            'date_formatted' => null !== $actualDate ? OpeningHoursDates::format($actualDate) : $date,
            'name' => $name,
            'display_name' => '' !== $name && '0' !== $name ? $name : OpeningHoursDates::format($actualDate ?? $date),
            'status' => $status, 'status_label' => $this->getStatusLabel($status),
            'is_holiday' => $entry['holiday'] ?? false,
            'is_open' => $status === 'open', 'is_closed' => $status === 'closed',
            'times' => $times, 'times_formatted' => $this->formatTimeSlots($times),
            'formatted' => $this->formatDayStatus($status, $times),
        ];
    }

    /**
     * Sonderöffnungszeit für ein Datum (YYYY-MM-DD).
     *
     * @return array<mixed>|null
     */
    private function findSpecial(string $date): ?array
    {
        foreach ($this->getSpecialEntries() as $entry) {
            $entry = self::arr($entry);
            if (OpeningHoursDates::resolve(self::str($entry['date'] ?? null)) === $date) {
                return $entry;
            }
        }
        return null;
    }

    /**
     * @return array<mixed>
     */
    private function getSpecialEntries(): array
    {
        $special = $this->data['special'] ?? null;
        return $this->hasData() && is_array($special) ? $special : [];
    }

    /**
     * @return array<mixed>
     */
    private function getRegularDayData(string $dayKey): array
    {
        $regular = self::arr($this->data['regular'] ?? null);
        return self::arr($regular[$dayKey] ?? null);
    }

    private function getTodayKey(): string
    {
        return strtolower(date('l'));
    }

    private function getStatusLabel(string $status): string
    {
        return match ($status) {
            'closed' => $this->translate('status.closed'),
            '24h' => $this->translate('status.open_24h'),
            'open' => $this->translate('status.open'),
            default => $status,
        };
    }

    /**
     * @param array<mixed> $times
     */
    private function formatTimeSlots(array $times): string
    {
        if ($times === []) {
            return '';
        }
        return $this->withTimeSuffix(OpeningHoursSlots::format($times));
    }

    private function withTimeSuffix(string $text): string
    {
        $suffix = $this->translate('labels.time_suffix');
        return $suffix !== '' ? $text . ' ' . $suffix : $text;
    }

    /**
     * @param array<mixed> $times
     */
    private function formatDayStatus(string $status, array $times): string
    {
        return match ($status) {
            'closed' => $this->translate('status.closed'),
            '24h' => $this->translate('status.open_24h'),
            'open' => $this->formatTimeSlots($times),
            default => $status,
        };
    }

    /**
     * Skalare Werte aus den JSON-Daten als String (wie bei der Übergabe an string-Parameter), sonst $default.
     */
    private static function str(mixed $value, string $default = ''): string
    {
        return is_scalar($value) ? (string) $value : $default;
    }

    /**
     * @return array<mixed>
     */
    private static function arr(mixed $value): array
    {
        return is_array($value) ? $value : [];
    }
}
