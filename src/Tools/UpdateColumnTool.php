<?php

namespace Platform\Tables\Tools;

use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;
use Platform\Tables\Services\TableService;
use Platform\Tables\Tools\Concerns\HandlesTables;

class UpdateColumnTool implements ToolContract, ToolMetadataContract
{
    use HandlesTables;

    public function getName(): string
    {
        return 'tables.columns.PUT';
    }

    public function getDescription(): string
    {
        return 'PUT /tables/columns - Spalte ändern: name, type, position oder config (options, expr, aggregate, decimals, suffix). config wird gemerged.';
    }

    public function getSchema(): array
    {
        return ['type' => 'object', 'required' => ['table_id', 'column_id'], 'properties' => [
            'table_id' => ['type' => 'string'],
            'column_id' => ['type' => 'string'],
            'name' => ['type' => 'string'],
            'type' => ['type' => 'string'],
            'position' => ['type' => 'integer'],
            'config' => ['type' => 'object'],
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
            $attrs = array_intersect_key($arguments, array_flip(['name', 'type', 'position', 'config']));
            if (! $attrs) {
                return $this->validationError('Nichts zu ändern.', $this->getSchema());
            }
            app(TableService::class)->updateColumn($col, $attrs);

            return ToolResult::success(['column' => app(TableService::class)->columnToArray($col->refresh()), 'version' => $table->refresh()->version, 'team_id' => $team->id]);
        } catch (\Throwable $e) {
            return ToolResult::error('EXECUTION_ERROR', 'Fehler: '.$e->getMessage());
        }
    }

    public function getMetadata(): array
    {
        return $this->toolMetadata('action', ['update', 'column'], false, 'write', true);
    }
}
