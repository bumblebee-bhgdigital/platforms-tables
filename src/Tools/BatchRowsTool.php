<?php

namespace Platform\Tables\Tools;

use Illuminate\Support\Facades\DB;
use Platform\Core\Contracts\ToolContext;
use Platform\Core\Contracts\ToolContract;
use Platform\Core\Contracts\ToolMetadataContract;
use Platform\Core\Contracts\ToolResult;
use Platform\Tables\Services\TableService;
use Platform\Tables\Tools\Concerns\HandlesTables;

class BatchRowsTool implements ToolContract, ToolMetadataContract
{
    use HandlesTables;

    public function getName(): string
    {
        return 'tables.rows.batch.POST';
    }

    public function getDescription(): string
    {
        return 'POST /tables/rows/batch - Mehrere Zeilenoperationen atomar. ops=[{op:"insert",values:{}},{op:"update",row_id,values:{}},{op:"delete",row_id}]. '
            .'Mit if_version (optimistische Sperre). values = { column_id: Wert }.';
    }

    public function getSchema(): array
    {
        return ['type' => 'object', 'required' => ['table_id', 'ops'], 'properties' => [
            'table_id' => ['type' => 'string'],
            'if_version' => ['type' => 'integer'],
            'ops' => ['type' => 'array', 'items' => ['type' => 'object', 'properties' => [
                'op' => ['type' => 'string', 'enum' => ['insert', 'update', 'delete']],
                'row_id' => ['type' => 'string'],
                'values' => ['type' => 'object'],
            ]]],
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
            if (! is_array($arguments['ops'] ?? null) || $arguments['ops'] === []) {
                return $this->validationError('ops (Array) fehlt.', $this->getSchema());
            }
            $svc = app(TableService::class);
            $inserted = [];
            DB::transaction(function () use ($svc, $table, $arguments, &$inserted) {
                foreach ($arguments['ops'] as $op) {
                    $kind = $op['op'] ?? '';
                    if ($kind === 'insert') {
                        $inserted[] = $svc->addRow($table, (array) ($op['values'] ?? []), null, bump: false)->row_id;
                    } elseif ($kind === 'update' && ! empty($op['row_id'])) {
                        $row = $this->findRow($table, (string) $op['row_id']);
                        if ($row) {
                            $svc->updateRow($row, (array) ($op['values'] ?? []));
                        }
                    } elseif ($kind === 'delete' && ! empty($op['row_id'])) {
                        $row = $this->findRow($table, (string) $op['row_id']);
                        if ($row) {
                            $svc->deleteRow($row);
                        }
                    }
                }
                $svc->bump($table);
            });

            return ToolResult::success(['inserted_row_ids' => $inserted, 'version' => $table->refresh()->version, 'team_id' => $team->id]);
        } catch (\Throwable $e) {
            return ToolResult::error('EXECUTION_ERROR', 'Fehler: '.$e->getMessage());
        }
    }

    public function getMetadata(): array
    {
        return $this->toolMetadata('action', ['batch', 'row'], false, 'write', false);
    }
}
