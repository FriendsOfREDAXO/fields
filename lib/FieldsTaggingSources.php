<?php

namespace FriendsOfRedaxo\Fields;

use rex;
use rex_sql;
use rex_sql_exception;

/**
 * Vorschlagsquellen des Taggings: welche Tabellen/Spalten in fields_tagging-Feldern (YForm)
 * oder Metainfo-Feldern vom Typ „Fields Tagging“ konfiguriert sind.
 *
 * Nur für das AddOn selbst gedacht; öffentliche Schnittstelle ist FieldsTagging::isAllowedSuggestSource().
 * @package fields
 */
final class FieldsTaggingSources
{
    /**
     * Prüft, ob Tabelle/Spalte als Quelle für Tag-Vorschläge abgefragt werden darf.
     *
     * Erlaubt sind nur Quellen, die in einem fields_tagging-Feld (YForm) oder einem
     * Metainfo-Feld vom Typ „Fields Tagging“ konfiguriert sind. Bei YForm-Feldern
     * muss der Benutzer die Tabelle des Felds ansehen dürfen.
     */
    public static function isAllowed(string $table, string $field, \rex_user $user): bool
    {
        if ('' === $table || '' === $field || self::isProtectedTable($table)) {
            return false;
        }

        foreach (self::getYformSources() as $source) {
            if ($source['table'] !== $table || $source['field'] !== $field) {
                continue;
            }
            if ($user->isAdmin()) {
                return true;
            }
            $ownerTable = \rex_yform_manager_table::get($source['owner']);
            if (null !== $ownerTable && \rex_yform_manager_table_authorization::onAttribute(\rex_yform_manager_table_authorization::VIEW, $ownerTable, $user)) {
                return true;
            }
        }

        foreach (self::getMetainfoSources() as $source) {
            if ($source['table'] === $table && $source['field'] === $field) {
                return true;
            }
        }

        return false;
    }

    private static function isProtectedTable(string $table): bool
    {
        $table = strtolower($table);
        $protected = [rex::getTable('user'), rex::getTable('user_role'), rex::getTable('user_passkey'), rex::getTable('user_session'), rex::getTable('ycom_user')];

        return in_array($table, $protected, true);
    }

    private static function normalizeTable(string $table, string $fallback): string
    {
        $table = trim($table);
        if ('' === $table) {
            $table = $fallback;
        }
        if ('' !== $table && !str_starts_with($table, rex::getTablePrefix())) {
            $table = rex::getTable($table);
        }

        return $table;
    }

    /**
     * @return list<array{table:string,field:string,owner:string}>
     */
    private static function getYformSources(): array
    {
        if (!class_exists(\rex_yform_manager_table::class)) {
            return [];
        }

        $sources = [];
        try {
            $rows = rex_sql::factory()->getArray(
                'SELECT table_name, name, source_table, source_field FROM ' . rex::getTable('yform_field') . ' WHERE type_id = ? AND type_name = ?',
                ['value', 'fields_tagging'],
            );
        } catch (rex_sql_exception) {
            return [];
        }

        foreach ($rows as $row) {
            $owner = $row['table_name'];
            $sourceField = trim($row['source_field']);
            $sources[] = [
                'table' => self::normalizeTable($row['source_table'], $owner),
                'field' => '' !== $sourceField ? $sourceField : $row['name'],
                'owner' => $owner,
            ];
        }

        return $sources;
    }

    /**
     * @return list<array{table:string,field:string}>
     */
    private static function getMetainfoSources(): array
    {
        if (!\rex_addon::get('metainfo')->isAvailable()) {
            return [];
        }

        try {
            $rows = rex_sql::factory()->getArray(
                'SELECT f.name, f.params FROM ' . rex::getTable('metainfo_field') . ' f'
                . ' INNER JOIN ' . rex::getTable('metainfo_type') . ' t ON t.id = f.type_id'
                . ' WHERE t.label = ?',
                ['Fields Tagging'],
            );
        } catch (rex_sql_exception) {
            return [];
        }

        $sources = [];
        foreach ($rows as $row) {
            $name = (string) $row['name'];
            $options = self::parseMetainfoParams((string) $row['params']);
            $sourceTable = $options['source_table'] ?? '';
            $sourceField = $options['source_field'] ?? '';
            $sourceField = is_string($sourceField) ? trim($sourceField) : '';
            $sources[] = [
                'table' => self::normalizeTable(is_string($sourceTable) ? $sourceTable : '', self::defaultMetainfoTable($name)),
                'field' => '' !== $sourceField ? $sourceField : $name,
            ];
        }

        return $sources;
    }

    /**
     * Parameter eines Metainfo-Felds (JSON oder key=value-Zeilen).
     *
     * @return array<mixed>
     */
    public static function parseMetainfoParams(string $params): array
    {
        $params = trim($params);
        if ('' === $params) {
            return [];
        }
        $decoded = json_decode($params, true);
        if (is_array($decoded)) {
            return $decoded;
        }
        parse_str(str_replace(["\r\n", "\r", "\n", ';'], '&', $params), $options);

        return $options;
    }

    /**
     * Standard-Quelltabelle eines Metainfo-Felds anhand des Feldnamen-Präfixes.
     */
    public static function defaultMetainfoTable(string $name): string
    {
        if (str_starts_with($name, 'art_') || str_starts_with($name, 'cat_')) {
            return rex::getTable('article');
        }
        if (str_starts_with($name, 'med_')) {
            return rex::getTable('media');
        }
        if (str_starts_with($name, 'clang_')) {
            return rex::getTable('clang');
        }

        return '';
    }
}
