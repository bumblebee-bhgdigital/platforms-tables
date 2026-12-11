<?php

namespace Platform\Tables\Tools;

use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;
use Platform\Tables\Services\TableService;
use Platform\Tables\Tools\Concerns\HandlesTables;

class CreateColumnTool implements ToolContract, ToolMetadataContract
{
    use HandlesTables;

    public function getName(): string
    {
        return 'tables.columns.POST';
    }

    public function getDescription(): string
    {
        return 'POST /tables/columns - Spalte hinzufügen. type ∈ text|number|select|date|checkbox|formula. '
            .'config: select→{options:[{value,label,tone}]}, formula→{expr:"{Menge}*{Preis}"}, number/formula→{aggregate, decimals, suffix}.';
    }

    public function getSchema(): array
    {
        return ['type' => 'object', 'required' => ['table_id', 'name'], 'properties' => [
            'table_id' => ['type' => 'string'],
            'name' => ['type' => 'string'],
            'type' => ['type' => 'string', 'enum' => ['text', 'number', 'select', 'date', 'checkbox', 'formula']],
            'config' => ['type' => 'object'],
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
            if (trim((string) ($arguments['name'] ?? '')) === '') {
                return $this->validationError('name (string) fehlt.', $this->getSchema());
            }
            $col = app(TableService::class)->addColumn(
                $table,
                (string) $arguments['name'],
                (string) ($arguments['type'] ?? 'text'),
                (array) ($arguments['config'] ?? []),
                isset($arguments['position']) ? (int) $arguments['position'] : null,
            );

            return ToolResult::success(['column' => app(TableService::class)->columnToArray($col), 'version' => $table->refresh()->version, 'team_id' => $team->id]);
        } catch (\Throwable $e) {
            return ToolResult::error('EXECUTION_ERROR', 'Fehler: '.$e->getMessage());
        }
    }

    public function getMetadata(): array
    {
        return $this->toolMetadata('action', ['create', 'column'], false, 'write', false);
    }
}
