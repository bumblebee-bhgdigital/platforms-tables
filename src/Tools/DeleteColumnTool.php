<?php

namespace Platform\Tables\Tools;

use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;
use Platform\Tables\Services\TableService;
use Platform\Tables\Tools\Concerns\HandlesTables;

class DeleteColumnTool implements ToolContract, ToolMetadataContract
{
    use HandlesTables;

    public function getName(): string
    {
        return 'tables.columns.DELETE';
    }

    public function getDescription(): string
    {
        return 'DELETE /tables/columns - Spalte samt ihrer Werte in allen Zeilen löschen.';
    }

    public function getSchema(): array
    {
        return ['type' => 'object', 'required' => ['table_id', 'column_id'], 'properties' => [
            'table_id' => ['type' => 'string'],
            'column_id' => ['type' => 'string'],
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
            $col = $this->findColumn($table, $arguments['column_id'] ?? null);
            if (! $col) {
                return ToolResult::error('NOT_FOUND', 'Spalte nicht gefunden.');
            }
            app(TableService::class)->deleteColumn($col);

            return ToolResult::success(['deleted' => true, 'column_id' => (string) $arguments['column_id'], 'version' => $table->refresh()->version, 'team_id' => $team->id]);
        } catch (\Throwable $e) {
            return ToolResult::error('EXECUTION_ERROR', 'Fehler: '.$e->getMessage());
        }
    }

    public function getMetadata(): array
    {
        return $this->toolMetadata('action', ['delete', 'column'], false, 'write', true);
    }
}
