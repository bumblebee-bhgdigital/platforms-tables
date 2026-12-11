<?php

namespace Platform\Tables\Tools;

use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;
use Platform\Tables\Models\Table;
use Platform\Tables\Services\TableService;
use Platform\Tables\Tools\Concerns\HandlesTables;

class ListTablesTool implements ToolContract, ToolMetadataContract
{
    use HandlesTables;

    public function getName(): string
    {
        return 'tables.tables.GET';
    }

    public function getDescription(): string
    {
        return 'GET /tables - Mit table_id: ganze Tabelle (Spalten-Defs, Zeilen inkl. berechneter Formelwerte, Aggregate, version). Ohne: Liste aller Tabellen des Teams.';
    }

    public function getSchema(): array
    {
        return ['type' => 'object', 'properties' => [
            'table_id' => ['type' => 'string', 'description' => 'ID oder UUID. Weglassen = Liste.'],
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
            $svc = app(TableService::class);

            if (! empty($arguments['table_id']) || ! empty($arguments['id'])) {
                $table = $this->findTable($arguments, $team->id);
                if (! $table) {
                    return ToolResult::error('NOT_FOUND', 'Tabelle nicht gefunden.');
                }

                return ToolResult::success(['table' => $svc->toArray($table, true), 'team_id' => $team->id]);
            }

            $tables = Table::where('team_id', $team->id)->orderByDesc('updated_at')->get()
                ->map(fn (Table $t) => [
                    'id' => $t->id,
                    'uuid' => $t->uuid,
                    'title' => $t->title,
                    'version' => $t->version,
                    'columns' => $t->columns()->count(),
                    'rows' => $t->rows()->count(),
                    'updated_at' => $t->updated_at?->toIso8601String(),
                ])->all();

            return ToolResult::success(['tables' => $tables, 'team_id' => $team->id]);
        } catch (\Throwable $e) {
            return ToolResult::error('EXECUTION_ERROR', 'Fehler: '.$e->getMessage());
        }
    }

    public function getMetadata(): array
    {
        return $this->toolMetadata('query', ['list', 'read'], true, 'low', true);
    }
}
