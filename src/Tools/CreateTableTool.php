<?php

namespace Platform\Tables\Tools;

use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;
use Platform\Tables\Services\TableService;
use Platform\Tables\Tools\Concerns\HandlesTables;

class CreateTableTool implements ToolContract, ToolMetadataContract
{
    use HandlesTables;

    public function getName(): string
    {
        return 'tables.tables.POST';
    }

    public function getDescription(): string
    {
        return 'POST /tables - Tabelle mit Spalten (und optional Zeilen) anlegen. columns=[{name,type,config}], type ∈ text|number|select|date|checkbox|formula. '
            .'config je Spalte: select→{options:["A","B"]}, formula→{expr:"{Menge} * {Preis}"}, number/formula→{aggregate:"sum|avg|min|max|count", decimals, suffix}. rows=[{Spaltenname: Wert}].';
    }

    public function getSchema(): array
    {
        return ['type' => 'object', 'required' => ['title'], 'properties' => [
            'title' => ['type' => 'string'],
            'description' => ['type' => 'string'],
            'columns' => ['type' => 'array', 'items' => ['type' => 'object', 'properties' => [
                'name' => ['type' => 'string'], 'type' => ['type' => 'string'], 'config' => ['type' => 'object'],
            ]]],
            'rows' => ['type' => 'array', 'items' => ['type' => 'object'], 'description' => 'Je Zeile: Spaltenname => Wert.'],
            'config' => ['type' => 'object', 'description' => '{freeze_header, freeze_first_column}'],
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
            $title = trim((string) ($arguments['title'] ?? ''));
            if ($title === '') {
                return $this->validationError('title (string) fehlt.', $this->getSchema());
            }
            if (isset($arguments['columns']) && ! is_array($arguments['columns'])) {
                return $this->validationError('columns muss ein Array sein.', $this->getSchema());
            }
            $table = app(TableService::class)->createTable(
                $team->id,
                $context->user->id,
                $title,
                isset($arguments['description']) ? (string) $arguments['description'] : null,
                columns: array_values((array) ($arguments['columns'] ?? [])),
                rows: array_values((array) ($arguments['rows'] ?? [])),
                config: (array) ($arguments['config'] ?? []),
            );

            return ToolResult::success(['table' => app(TableService::class)->toArray($table, true), 'team_id' => $team->id]);
        } catch (\Throwable $e) {
            return ToolResult::error('EXECUTION_ERROR', 'Fehler beim Anlegen: '.$e->getMessage());
        }
    }

    public function getMetadata(): array
    {
        return $this->toolMetadata('action', ['create'], false, 'write', false);
    }
}
