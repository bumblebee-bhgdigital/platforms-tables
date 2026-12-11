<?php

namespace Platform\Tables\Tools;

use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;
use Platform\Tables\Services\TableService;
use Platform\Tables\Tools\Concerns\HandlesTables;

class UpdateTableTool implements ToolContract, ToolMetadataContract
{
    use HandlesTables;

    public function getName(): string
    {
        return 'tables.tables.PUT';
    }

    public function getDescription(): string
    {
        return 'PUT /tables - Titel, Beschreibung oder config (freeze_header, freeze_first_column) einer Tabelle ändern.';
    }

    public function getSchema(): array
    {
        return ['type' => 'object', 'required' => ['table_id'], 'properties' => [
            'table_id' => ['type' => 'string'],
            'title' => ['type' => 'string'],
            'description' => ['type' => 'string'],
            'config' => ['type' => 'object', 'description' => '{freeze_header:bool, freeze_first_column:bool}'],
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
            $attrs = array_intersect_key($arguments, array_flip(['title', 'description', 'config']));
            if (! $attrs) {
                return $this->validationError('Nichts zu ändern (title/description/config).', $this->getSchema());
            }
            app(TableService::class)->updateTable($table, $attrs);

            return ToolResult::success(['table' => app(TableService::class)->toArray($table->refresh(), false), 'team_id' => $team->id]);
        } catch (\Throwable $e) {
            return ToolResult::error('EXECUTION_ERROR', 'Fehler: '.$e->getMessage());
        }
    }

    public function getMetadata(): array
    {
        return $this->toolMetadata('action', ['update'], false, 'write', true);
    }
}
