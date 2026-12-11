<?php

namespace Platform\Tables\Livewire\Table;

use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Platform\Tables\Enums\ColumnType;
use Platform\Tables\Models\Column;
use Platform\Tables\Models\Row;
use Platform\Tables\Models\Table;
use Platform\Tables\Services\TableService;

class Show extends Component
{
    public Table $table;

    /** Aktuell editierte Zelle als "rowId|columnId". */
    public string $editKey = '';

    public $draft = null;

    public ?string $sortCol = null;

    public string $sortDir = 'asc';

    public string $search = '';

    public bool $showAddColumn = false;

    public string $newColName = '';

    public string $newColType = 'text';

    public function mount(Table $table): void
    {
        abort_unless($table->team_id === Auth::user()->currentTeam->id, 404);
        $this->table = $table;
    }

    protected function svc(): TableService
    {
        return app(TableService::class);
    }

    public function editCell(string $rowId, string $columnId): void
    {
        $col = $this->table->columns()->where('column_id', $columnId)->first();
        if (! $col || ! $col->type->isEditable()) {
            return;
        }
        $row = $this->table->rows()->where('row_id', $rowId)->first();
        if (! $row) {
            return;
        }
        $this->editKey = $rowId.'|'.$columnId;
        $this->draft = ($row->values ?? [])[$columnId] ?? null;
    }

    public function saveCell(): void
    {
        [$rowId, $columnId] = array_pad(explode('|', $this->editKey, 2), 2, null);
        $row = $rowId ? $this->table->rows()->where('row_id', $rowId)->first() : null;
        if ($row && $columnId) {
            $this->svc()->updateRow($row, [$columnId => $this->draft]);
        }
        $this->editKey = '';
        $this->draft = null;
        $this->table->refresh();
    }

    public function cancelCell(): void
    {
        $this->editKey = '';
        $this->draft = null;
    }

    public function toggleCheck(string $rowId, string $columnId): void
    {
        $row = $this->table->rows()->where('row_id', $rowId)->first();
        if (! $row) {
            return;
        }
        $current = ($row->values ?? [])[$columnId] ?? false;
        $this->svc()->updateRow($row, [$columnId => ! ($current === true || $current === 1 || $current === '1')]);
        $this->table->refresh();
    }

    public function setSelect(string $rowId, string $columnId, string $value): void
    {
        $row = $this->table->rows()->where('row_id', $rowId)->first();
        if ($row) {
            $this->svc()->updateRow($row, [$columnId => $value]);
        }
        $this->table->refresh();
    }

    public function addRow(): void
    {
        $this->svc()->addRow($this->table, []);
        $this->table->refresh();
    }

    public function deleteRow(string $rowId): void
    {
        $row = $this->table->rows()->where('row_id', $rowId)->first();
        if ($row) {
            $this->svc()->deleteRow($row);
        }
        $this->table->refresh();
    }

    public function addColumn(): void
    {
        $this->validate(['newColName' => 'required|string|max:120']);
        $this->svc()->addColumn($this->table, $this->newColName, $this->newColType);
        $this->newColName = '';
        $this->newColType = 'text';
        $this->showAddColumn = false;
        $this->table->refresh();
    }

    public function deleteColumn(string $columnId): void
    {
        $col = $this->table->columns()->where('column_id', $columnId)->first();
        if ($col) {
            $this->svc()->deleteColumn($col);
        }
        if ($this->sortCol === $columnId) {
            $this->sortCol = null;
        }
        $this->table->refresh();
    }

    public function sortBy(string $columnId): void
    {
        if ($this->sortCol === $columnId) {
            $this->sortDir = $this->sortDir === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortCol = $columnId;
            $this->sortDir = 'asc';
        }
    }

    public function clearSort(): void
    {
        $this->sortCol = null;
    }

    public function toggleFreeze(string $which): void
    {
        $key = $which === 'header' ? 'freeze_header' : 'freeze_first_column';
        $cfg = (array) $this->table->config;
        $cfg[$key] = ! ($cfg[$key] ?? true);
        $this->svc()->updateTable($this->table, ['config' => $cfg]);
        $this->table->refresh();
    }

    public function export()
    {
        return redirect()->route('tables.tables.export', ['table' => $this->table->uuid, 'format' => 'csv']);
    }

    public function render()
    {
        $columns = $this->table->columns()->get();
        $rows = $this->table->rows()->get();
        $svc = $this->svc();

        // Suche (über alle Zellwerte, inkl. berechneter)
        if ($this->search !== '') {
            $needle = mb_strtolower($this->search);
            $rows = $rows->filter(function (Row $r) use ($columns, $svc, $needle) {
                $hay = mb_strtolower(implode(' ', array_map('strval', array_values($r->values ?? []))));
                foreach ($svc->computeRow($columns, $r) as $v) {
                    $hay .= ' '.$v;
                }

                return mb_strpos($hay, $needle) !== false;
            })->values();
        }

        // Sortierung
        if ($this->sortCol) {
            $col = $columns->firstWhere('column_id', $this->sortCol);
            $rows = $rows->sortBy(function (Row $r) use ($col, $svc, $columns) {
                if (! $col) {
                    return '';
                }
                if ($col->type === ColumnType::FORMULA) {
                    return $svc->computeRow($columns, $r)[$col->column_id] ?? -INF;
                }
                $v = ($r->values ?? [])[$col->column_id] ?? null;

                return $col->type->isNumeric() && is_numeric($v) ? (float) $v : mb_strtolower((string) $v);
            }, SORT_REGULAR, $this->sortDir === 'desc')->values();
        }

        $rowData = $rows->map(fn (Row $r) => ['model' => $r, 'computed' => $svc->computeRow($columns, $r)]);
        $aggregates = $svc->aggregates($this->table, $columns, $rows);

        return view('tables::livewire.table.show', [
            'columns' => $columns,
            'rowData' => $rowData,
            'aggregates' => $aggregates,
            'totalRows' => $this->table->rows()->count(),
            'svc' => $svc,
            'columnTypes' => ColumnType::cases(),
        ])->layout('platform::layouts.app');
    }
}
