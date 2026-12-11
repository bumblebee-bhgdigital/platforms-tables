<?php

namespace Platform\Tables\Tools\Concerns;

use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolResult;
use Platform\Tables\Models\Column;
use Platform\Tables\Models\Row;
use Platform\Tables\Models\Table;

trait HandlesTables
{
    protected function resolveTeam(array $arguments, ToolContext $context): array
    {
        if (! $context->user) {
            return ['team' => null, 'error' => ToolResult::error('AUTH_ERROR', 'Kein User im Kontext gefunden.')];
        }
        $teamId = ($arguments['team_id'] ?? null) ?: $context->team?->id;
        if (! $teamId) {
            return ['team' => null, 'error' => ToolResult::error('MISSING_TEAM', 'Kein Team angegeben und kein Team im Kontext. Nutze "core.teams.GET".')];
        }
        $team = $context->user->teams()->where('teams.id', (int) $teamId)->first();
        if (! $team) {
            return ['team' => null, 'error' => ToolResult::error('ACCESS_DENIED', "Kein Zugriff auf Team {$teamId}. Nutze 'core.teams.GET'.")];
        }

        return ['team' => $team, 'error' => null];
    }

    protected function validationError(string $message, array $schema): ToolResult
    {
        return ToolResult::error('VALIDATION_ERROR', $message.' Erwartetes Schema: '.json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    protected function findTable(array $arguments, int $teamId): ?Table
    {
        $key = $arguments['table_id'] ?? $arguments['id'] ?? null;
        if (! $key) {
            return null;
        }

        return Table::query()->where('team_id', $teamId)
            ->where(fn ($q) => $q->where('uuid', (string) $key)->orWhere('id', is_numeric($key) ? (int) $key : 0))
            ->first();
    }

    protected function findColumn(Table $table, ?string $columnId): ?Column
    {
        return $columnId ? $table->columns()->where('column_id', $columnId)->first() : null;
    }

    protected function findRow(Table $table, ?string $rowId): ?Row
    {
        return $rowId ? $table->rows()->where('row_id', $rowId)->first() : null;
    }

    /** Optimistische Sperre: erwartete Version prüfen. */
    protected function versionConflict(Table $table, array $arguments): ?ToolResult
    {
        if (isset($arguments['if_version']) && (int) $arguments['if_version'] !== (int) $table->version) {
            return ToolResult::error('VERSION_CONFLICT', "Tabelle wurde geändert (erwartet {$arguments['if_version']}, ist {$table->version}). Erst 'tables.tables.GET', dann erneut.");
        }

        return null;
    }

    protected function toolMetadata(string $category, array $tags, bool $readOnly, string $risk, bool $idempotent): array
    {
        return [
            'category' => $category,
            'tags' => array_merge(['tables'], $tags),
            'read_only' => $readOnly,
            'requires_auth' => true,
            'requires_team' => false,
            'risk_level' => $risk,
            'idempotent' => $idempotent,
        ];
    }
}
