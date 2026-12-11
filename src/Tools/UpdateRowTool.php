<?php

namespace Platform\Tables\Tools;

use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;
use Platform\Tables\Services\TableService;
use Platform\Tables\Tools\Concerns\HandlesTables;

class UpdateRowTool implements ToolContract, ToolMetadataContract
{
    use HandlesTables;

    public function getName(): string
    {
        return 'tables.rows.PUT';
    }

    public function getDescription(): string
    {
        return 'PUT /tables/rows - Zellen einer Zeile setzen (merge). values = { column_id: Wert }. Mit if_version für optimistische Sperre.';
    }

    public function getSchema(): array
    {
        return ['type' => 'object', 'required' => ['table_id', 'row_id', 'values'], 'properties' => [
            'table_id' => ['type' => 'string'],
            'row_id' => ['type' => 'string'],
            'values' => ['type' => 'object', 'description' => '{ column_id: Wert }'],
            'if_version' => ['type' => 'integer'],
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
            if ($conflict = $this->versionConflict($table, $arguments)) {
                return $conflict;
            }
            $row = $this->findRow($table, $arguments['row_id'] ?? null);
            if (! $row) {
                return ToolResult::error('NOT_FOUND', 'Zeile nicht gefunden.');
            }
            if (! is_array($arguments['values'] ?? null)) {
                return $this->validationError('values (object column_id=>Wert) fehlt.', $this->getSchema());
            }
            app(TableService::class)->updateRow($row, $arguments['values']);

            return ToolResult::success(['row_id' => $row->row_id, 'version' => $table->refresh()->version, 'team_id' => $team->id]);
        } catch (\Throwable $e) {
            return ToolResult::error('EXECUTION_ERROR', 'Fehler: '.$e->getMessage());
        }
    }

    public function getMetadata(): array
    {
        return $this->toolMetadata('action', ['update', 'row'], false, 'write', true);
    }
}
