<?php

namespace Platform\Tables\Tools;

use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;
use Platform\Tables\Services\TableService;
use Platform\Tables\Tools\Concerns\HandlesTables;

class DeleteRowTool implements ToolContract, ToolMetadataContract
{
    use HandlesTables;

    public function getName(): string
    {
        return 'tables.rows.DELETE';
    }

    public function getDescription(): string
    {
        return 'DELETE /tables/rows - Zeile löschen.';
    }

    public function getSchema(): array
    {
        return ['type' => 'object', 'required' => ['table_id', 'row_id'], 'properties' => [
            'table_id' => ['type' => 'string'],
            'row_id' => ['type' => 'string'],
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
            $row = $this->findRow($table, $arguments['row_id'] ?? null);
            if (! $row) {
                return ToolResult::error('NOT_FOUND', 'Zeile nicht gefunden.');
            }
            app(TableService::class)->deleteRow($row);

            return ToolResult::success(['deleted' => true, 'row_id' => (string) $arguments['row_id'], 'version' => $table->refresh()->version, 'team_id' => $team->id]);
        } catch (\Throwable $e) {
            return ToolResult::error('EXECUTION_ERROR', 'Fehler: '.$e->getMessage());
        }
    }

    public function getMetadata(): array
    {
        return $this->toolMetadata('action', ['delete', 'row'], false, 'write', true);
    }
}
