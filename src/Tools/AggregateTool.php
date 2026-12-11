<?php

namespace Platform\Tables\Tools;

use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;
use Platform\Tables\Services\TableService;
use Platform\Tables\Tools\Concerns\HandlesTables;

class AggregateTool implements ToolContract, ToolMetadataContract
{
    use HandlesTables;

    public function getName(): string
    {
        return 'tables.aggregate.GET';
    }

    public function getDescription(): string
    {
        return 'GET /tables/aggregate - Aggregate je Spalte (sum/avg/min/max/count/checked), wie in der Fußzeile. Aggregat-Art wird an der Spalte konfiguriert (config.aggregate).';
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

            return ToolResult::success(['aggregates' => app(TableService::class)->aggregates($table), 'version' => $table->version, 'team_id' => $team->id]);
        } catch (\Throwable $e) {
            return ToolResult::error('EXECUTION_ERROR', 'Fehler: '.$e->getMessage());
        }
    }

    public function getMetadata(): array
    {
        return $this->toolMetadata('query', ['aggregate', 'read'], true, 'low', true);
    }
}
