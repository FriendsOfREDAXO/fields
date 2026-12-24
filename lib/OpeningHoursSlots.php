<?php

namespace FriendsOfRedaxo\Fields;

/**
 * Zeitfenster der Öffnungszeiten ({open: "HH:MM", close: "HH:MM"}) auswerten (intern für OpeningHoursHelper).
 *
 * @internal
 * @package fields
 */
final class OpeningHoursSlots
{
    /**
     * Zeitfenster als "09:00–12:00, 14:00–18:00" (ohne Suffix).
     *
     * @param array<mixed> $slots
     */
    public static function format(array $slots): string
    {
        $formatted = [];
        foreach ($slots as $slot) {
            $formatted[] = self::value($slot, 'open') . "\u{2013}" . self::value($slot, 'close');
        }

        return implode(', ', $formatted);
    }

    /**
     * Liegt die Uhrzeit (HH:MM) in einem der Zeitfenster?
     *
     * @param array<mixed> $slots
     */
    public static function contains(array $slots, string $time): bool
    {
        foreach ($slots as $slot) {
            if ($time >= self::value($slot, 'open') && $time < self::value($slot, 'close')) {
                return true;
            }
        }

        return false;
    }

    /**
     * Nächste Änderung des Status: bei geöffnet das Ende des laufenden Zeitfensters,
     * bei geschlossen der Beginn des nächsten Zeitfensters.
     *
     * @param array<mixed> $slots
     * @return array{label: 'labels.closes_at'|'labels.opens_at', time: string}|null
     */
    public static function nextChange(array $slots, bool $isOpen, string $time): ?array
    {
        foreach ($slots as $slot) {
            $open = self::value($slot, 'open');
            $close = self::value($slot, 'close');
            if ($isOpen && $time >= $open && $time < $close) {
                return ['label' => 'labels.closes_at', 'time' => $close];
            }
            if (!$isOpen && $time < $open) {
                return ['label' => 'labels.opens_at', 'time' => $open];
            }
        }

        return null;
    }

    private static function value(mixed $slot, string $key): string
    {
        if (!is_array($slot) || !isset($slot[$key]) || !is_scalar($slot[$key])) {
            return '';
        }

        return (string) $slot[$key];
    }
}
