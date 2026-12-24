<?php

namespace FriendsOfRedaxo\Fields;

/**
 * Prüft URLs aus redaktionellen Eingaben, bevor sie als Link ausgegeben werden.
 *
 * @api
 */
final class FieldsUrl
{
    private const ALLOWED_SCHEMES = ['http', 'https', 'mailto', 'tel'];

    /**
     * true für http(s)-, mailto-, tel- und relative URLs; false für leere URLs und
     * Schemata wie javascript:, data: oder vbscript:.
     */
    public static function isSafe(string $url): bool
    {
        // Browser ignorieren Steuerzeichen und Leerraum im Schema ("java\tscript:")
        $clean = preg_replace('/[\x00-\x20\x7F]+/', '', $url) ?? '';
        if ('' === $clean) {
            return false;
        }

        if (1 === preg_match('/^([a-z][a-z0-9+.\-]*):/i', $clean, $matches)) {
            return in_array(strtolower($matches[1]), self::ALLOWED_SCHEMES, true);
        }

        return true;
    }
}
