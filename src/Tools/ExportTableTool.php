<?php

namespace Platform\Tables\Tools;

use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;
use Platform\Tables\Services\TableService;
use Platform\Tables\Tools\Concerns\HandlesTables;

class ExportTableTool implements ToolContract, ToolMetadataContract
{
    use HandlesTables;

    public function getName(): string
    {
        return 'tables.export.GET';
    }

    public function getDescription(): string
    {
        return 'GET /tables/export - Tabelle als CSV exportieren (Formel-Spalten berechnet, Checkbox als ja/nein). Rückgabe: csv (Text).';
    }

    public function getSchema(): array
    {
        return ['type' => 'object', 'required' => ['table_id'], 'properties' => [
            'table_id' => ['type' => 'string'],
            'format' => ['type' => 'string', 'enum' => ['csv'], 'default' => 'csv'],
            'team_id' => ['type' => 'integer'],
        ]];
    }

    public function execute(array $arguments, ToolContext $context): ToolResult
    {
        try {
            ['team' => $team, 'error' => $error] = $this->resolveTeam($arguments, $context);
            if ($error) {
                return $error;
            }
            $table = $this->findTable($arguments, $team->id);
            if (! $table) {
                return ToolResult::error('NOT_FOUND', 'Tabelle nicht gefunden.');
            }
            $format = (string) ($arguments['format'] ?? 'csv');
            if ($format !== 'csv') {
                return $this->validationError('Nur format=csv wird aktuell unterstützt.', $this->getSchema());
            }

            return ToolResult::success(['format' => 'csv', 'csv' => app(TableService::class)->exportCsv($table), 'team_id' => $team->id]);
        } catch (\Throwable $e) {
            return ToolResult::error('EXECUTION_ERROR', 'Fehler: '.$e->getMessage());
        }
    }

    public function getMetadata(): array
    {
        return $this->toolMetadata('query', ['export', 'read'], true, 'low', true);
    }
}
