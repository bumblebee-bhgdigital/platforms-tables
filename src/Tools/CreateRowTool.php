<?php

namespace Platform\Tables\Tools;

use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;
use Platform\Tables\Services\TableService;
use Platform\Tables\Tools\Concerns\HandlesTables;

class CreateRowTool implements ToolContract, ToolMetadataContract
{
    use HandlesTables;

    public function getName(): string
    {
        return 'tables.rows.POST';
    }

    public function getDescription(): string
    {
        return 'POST /tables/rows - Zeile anlegen. values = { column_id: Wert }. Formel-Spalten werden ignoriert (berechnet). Für viele Zeilen: tables.rows.batch.POST.';
    }

    public function getSchema(): array
    {
        return ['type' => 'object', 'required' => ['table_id'], 'properties' => [
            'table_id' => ['type' => 'string'],
            'values' => ['type' => 'object', 'description' => '{ column_id: Wert }'],
            'position' => ['type' => 'integer'],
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
            $row = app(TableService::class)->addRow($table, (array) ($arguments['values'] ?? []), isset($arguments['position']) ? (int) $arguments['position'] : null);

            return ToolResult::success(['row_id' => $row->row_id, 'version' => $table->refresh()->version, 'team_id' => $team->id]);
        } catch (\Throwable $e) {
            return ToolResult::error('EXECUTION_ERROR', 'Fehler: '.$e->getMessage());
        }
    }

    public function getMetadata(): array
    {
        return $this->toolMetadata('action', ['create', 'row'], false, 'write', false);
    }
}
