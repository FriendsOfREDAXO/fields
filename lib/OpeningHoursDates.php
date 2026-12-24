<?php

namespace FriendsOfRedaxo\Fields;

/**
 * Datumsangaben der Öffnungszeiten auflösen und formatieren (intern für OpeningHoursHelper).
 *
 * Unterstützt "YYYY-MM-DD", wiederkehrende Daten "MM-DD" und Ostern-relative Angaben "easter", "easter+1", "easter-2".
 *
 * @internal
 * @package fields
 */
final class OpeningHoursDates
{
    /**
     * Löst eine Datumsangabe zu "YYYY-MM-DD" (im aktuellen Jahr) auf.
     */
    public static function resolve(string $date): ?string
    {
        if ('' === $date) {
            return null;
        }
        if (1 === preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return $date;
        }
        if (1 === preg_match('/^(\d{2})-(\d{2})$/', $date, $m)) {
            return date('Y') . '-' . $m[1] . '-' . $m[2];
        }

        return str_starts_with($date, 'easter') ? self::resolveEaster($date) : null;
    }

    /**
     * Formatiert "MM-DD" bzw. "YYYY-MM-DD" als "DD.MM.".
     */
    public static function format(?string $date): string
    {
        if (null === $date || '' === $date || '0' === $date) {
            return '';
        }
        if (1 === preg_match('/^(\d{2})-(\d{2})$/', $date, $m)) {
            return $m[2] . '.' . $m[1] . '.';
        }
        if (1 === preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $m)) {
            return $m[3] . '.' . $m[2] . '.';
        }

        return $date;
    }

    private static function resolveEaster(string $date): ?string
    {
        $year = (int) date('Y');
        $offset = 1 === preg_match('/easter([+-]\d+)/', $date, $m) ? (int) $m[1] : 0;
        if (function_exists('easter_date')) {
            try {
                return date('Y-m-d', easter_date($year) + ($offset * 86400));
            } catch (\Throwable) {
                // Fallback
            }
        }
        $timestamp = strtotime(self::calculateEaster($year) . ' +' . $offset . ' days');

        return false !== $timestamp ? date('Y-m-d', $timestamp) : null;
    }

    private static function calculateEaster(int $year): string
    {
        $a = $year % 19;
        $b = intdiv($year, 100);
        $c = $year % 100;
        $d = intdiv($b, 4);
        $e = $b % 4;
        $f = intdiv($b + 8, 25);
        $g = intdiv($b - $f + 1, 3);
        $h = (19 * $a + $b - $d - $g + 15) % 30;
        $i = intdiv($c, 4);
        $k = $c % 4;
        $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $month = intdiv($h + $l - 7 * $m + 114, 31);
        $day = (($h + $l - 7 * $m + 114) % 31) + 1;

        return sprintf('%04d-%02d-%02d', $year, $month, $day);
    }
}
