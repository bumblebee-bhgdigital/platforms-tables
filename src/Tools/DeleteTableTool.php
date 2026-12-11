<?php

namespace Platform\Tables\Tools;

use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;
use Platform\Tables\Tools\Concerns\HandlesTables;

class DeleteTableTool implements ToolContract, ToolMetadataContract
{
    use HandlesTables;

    public function getName(): string
    {
        return 'tables.tables.DELETE';
    }

    public function getDescription(): string
    {
        return 'DELETE /tables - Tabelle in den Papierkorb (Soft-Delete).';
    }

    public function getSchema(): array
    {
        return ['type' => 'object', 'required' => ['table_id'], 'properties' => [
            'table_id' => ['type' => 'string'],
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
            $table->delete();

            return ToolResult::success(['deleted' => true, 'table_id' => $table->uuid, 'team_id' => $team->id]);
        } catch (\Throwable $e) {
            return ToolResult::error('EXECUTION_ERROR', 'Fehler: '.$e->getMessage());
        }
    }

    public function getMetadata(): array
    {
        return $this->toolMetadata('action', ['delete'], false, 'write', true);
    }
}
