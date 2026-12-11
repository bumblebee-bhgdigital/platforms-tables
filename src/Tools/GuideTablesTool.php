<?php

namespace Platform\Tables\Tools;

use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;
use Platform\Tables\Tools\Concerns\HandlesTables;

class GuideTablesTool implements ToolContract, ToolMetadataContract
{
    use HandlesTables;

    public function getName(): string
    {
        return 'tables.guide.GET';
    }

    public function getDescription(): string
    {
        return 'GET /tables/guide - Kurzanleitung für Agenten: Datenmodell, Spaltentypen, Formeln/Aggregate, typischer Ablauf.';
    }

    public function getSchema(): array
    {
        return ['type' => 'object', 'properties' => []];
    }

    public function execute(array $arguments, ToolContext $context): ToolResult
    {
        return ToolResult::success([
            'zweck' => 'Einfache Tabellen (Listen/Register). Für Kalkulation/Planung mit Zahlen: Zahlenwerk (Forecast), nicht dieses Modul.',
            'datenmodell' => [
                'table' => 'uuid, title, description, config{freeze_header,freeze_first_column}, version',
                'column' => 'column_id (ULID), name, type, position, config',
                'row' => 'row_id (ULID), position, values{column_id: Wert} (Formel-Spalten nicht gespeichert)',
            ],
            'spaltentypen' => ['text', 'number', 'select', 'date', 'checkbox', 'formula'],
            'config' => [
                'select' => '{options:[{value,label,tone}] oder ["A","B"]}',
                'formula' => '{expr:"{Menge} * {Preis}"} — Arithmetik (+ - * / , Klammern, round/abs/min/max), Bezug {Spaltenname} auf Spalten DERSELBEN Zeile; read-only',
                'number/formula' => '{aggregate:"sum|avg|min|max|count|checked|empty", decimals, suffix}',
            ],
            'ablauf' => [
                '1. tables.tables.POST (title + columns [+ rows])',
                '2. tables.tables.GET (column_ids + version lesen)',
                '3. tables.rows.batch.POST mit if_version füllen/ändern',
                '4. tables.aggregate.GET / tables.export.GET',
            ],
            'hinweise' => 'Alle Tools nehmen team_id (Default: aktuelles Team), Tabellen per id oder uuid. Schreibzugriffe erhöhen version; if_version schützt vor Überschreiben.',
        ]);
    }

    public function getMetadata(): array
    {
        return $this->toolMetadata('query', ['guide', 'read'], true, 'low', true);
    }
}
