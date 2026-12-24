<?php

namespace FriendsOfRedaxo\Fields;

use rex;
use rex_api_function;
use rex_api_result;
use rex_request;
use rex_response;
use rex_sql;

/**
 * API: Tagging Vorschläge
 *
 * Liefert eindeutige Tag-Objekte {text, color} aus einer Quelltabelle/-spalte.
 * Versteht sowohl neues JSON-Format als auch Legacy-Kommalisten.
 */
class rex_api_fields_tagging_suggest extends rex_api_function
{
    protected $published = false; // Backend-only: requires logged-in REDAXO user

    private const DEFAULT_COLOR = '#7f8c8d';

    public function execute(): rex_api_result
    {
        rex_response::cleanOutputBuffers();

        if (!rex::isBackend() || null === rex::getUser()) {
            rex_response::setStatus(rex_response::HTTP_FORBIDDEN);
            rex_response::sendJson(['success' => false, 'message' => 'Forbidden']);
            exit;
        }

        $table = trim(rex_request::request('table', 'string', ''));
        $field = trim(rex_request::request('field', 'string', ''));

        if ($table === '' || $field === '') {
            rex_response::setStatus(rex_response::HTTP_BAD_REQUEST);
            rex_response::sendJson(['success' => false, 'message' => 'table and field are required']);
            exit;
        }

        if (!str_starts_with($table, rex::getTablePrefix())) {
            $table = rex::getTable($table);
        }

        // Nur konfigurierte Tagging-Quellen zulassen (keine beliebigen Tabellen/Spalten)
        if (!FieldsTagging::isAllowedSuggestSource($table, $field, rex::requireUser())) {
            rex_response::setStatus(rex_response::HTTP_FORBIDDEN);
            rex_response::sendJson(['success' => false, 'message' => 'Forbidden']);
            exit;
        }

        // Table / field existence check
        if (!self::columnExists($table, $field)) {
            rex_response::sendJson(['success' => true, 'tags' => []]);
            exit;
        }

        $sql  = rex_sql::factory();
        $rows = $sql->getArray(
            'SELECT DISTINCT ' . $sql->escapeIdentifier($field) . ' AS v'
            . ' FROM ' . $sql->escapeIdentifier($table)
            . ' WHERE ' . $sql->escapeIdentifier($field) . ' IS NOT NULL'
            . ' AND ' . $sql->escapeIdentifier($field) . ' <> ""'
            . ' LIMIT 500',
        );

        rex_response::sendJson([
            'success' => true,
            'tags'    => self::collectTags($rows),
        ]);
        exit;
    }

    private static function columnExists(string $table, string $field): bool
    {
        foreach (rex_sql::showColumns($table) as $col) {
            if ($col['name'] === $field) {
                return true;
            }
        }

        return false;
    }

    /**
     * Collect: text → last used color
     *
     * @param array<array<string, mixed>> $rows
     * @return list<array{text: string, color: string}>
     */
    private static function collectTags(array $rows): array
    {
        $seen = [];
        foreach ($rows as $row) {
            $raw = trim(self::stringValue($row['v'] ?? ''));
            if ($raw === '') {
                continue;
            }

            // Try JSON format first, legacy: comma-separated plain strings
            $decoded = json_decode($raw, true);
            $tags = is_array($decoded) ? self::tagsFromJson($decoded) : self::tagsFromList($raw);
            foreach ($tags as $tag) {
                $seen[mb_strtolower($tag['text'])] = $tag;
            }
        }

        return array_values($seen);
    }

    /**
     * @param array<mixed> $decoded
     * @return list<array{text: string, color: string}>
     */
    private static function tagsFromJson(array $decoded): array
    {
        $tags = [];
        foreach ($decoded as $item) {
            if (!is_array($item) || !isset($item['text'])) {
                continue;
            }
            $text  = trim(self::stringValue($item['text']));
            $color = isset($item['color']) && is_string($item['color']) && 1 === preg_match('/^#[0-9a-fA-F]{3,6}$/', $item['color'])
                ? $item['color']
                : self::DEFAULT_COLOR;
            if ($text !== '') {
                $tags[] = ['text' => $text, 'color' => $color];
            }
        }

        return $tags;
    }

    /**
     * @return list<array{text: string, color: string}>
     */
    private static function tagsFromList(string $raw): array
    {
        $parts = preg_split('/[,;]+/', $raw);
        if (!is_array($parts)) {
            return [];
        }
        $tags = [];
        foreach ($parts as $part) {
            $text = trim($part);
            if ($text !== '') {
                $tags[] = ['text' => $text, 'color' => self::DEFAULT_COLOR];
            }
        }

        return $tags;
    }

    /** Skalare Werte als String (wie ein String-Cast), alles andere als leerer String */
    private static function stringValue(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }
}
