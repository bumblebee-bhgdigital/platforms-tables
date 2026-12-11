<?php

namespace Platform\Tables\Services;

use Illuminate\Support\Collection;
use Platform\Tables\Enums\AggregateKind;
use Platform\Tables\Enums\ColumnType;
use Platform\Tables\Models\Column;
use Platform\Tables\Models\Row;
use Platform\Tables\Models\Table;

class TableService
{
    public function __construct(private FormulaEvaluator $formula = new FormulaEvaluator()) {}

    /**
     * Tabelle mit Spalten (und optional Zeilen) anlegen.
     *
     * @param  array<int,array{name:string,type?:string,config?:array}>  $columns
     * @param  array<int,array<string,mixed>>  $rows  je Zeile: Spaltenname => Wert
     */
    public function createTable(int $teamId, ?int $userId, string $title, ?string $description, array $columns = [], array $rows = [], array $config = []): Table
    {
        $table = Table::create([
            'team_id' => $teamId,
            'title' => $title,
            'description' => $description,
            'created_by_user_id' => $userId,
            'config' => $this->normalizeConfig($config),
            'version' => 1,
        ]);

        $pos = 1;
        $byName = [];
        foreach ($columns as $c) {
            $col = $this->addColumn($table, (string) ($c['name'] ?? 'Spalte'), $c['type'] ?? 'text', (array) ($c['config'] ?? []), $pos++, bump: false);
            $byName[mb_strtolower($col->name)] = $col->column_id;
        }

        $rpos = 1;
        foreach ($rows as $r) {
            $values = [];
            foreach ($r as $name => $val) {
                $cid = $byName[mb_strtolower((string) $name)] ?? $name; // Name ODER column_id
                $values[$cid] = $val;
            }
            $this->addRow($table, $values, $rpos++, bump: false);
        }

        return $table->refresh();
    }

    public function addColumn(Table $table, string $name, string|ColumnType $type, array $config = [], ?int $position = null, bool $bump = true): Column
    {
        $type = $type instanceof ColumnType ? $type : (ColumnType::tryFrom($type) ?? ColumnType::TEXT);
        $position ??= ((int) $table->columns()->max('position')) + 1;
        $col = Column::create([
            'table_id' => $table->id,
            'name' => $name,
            'type' => $type,
            'config' => $this->normalizeColumnConfig($type, $config),
            'position' => $position,
        ]);
        if ($bump) {
            $this->bump($table);
        }

        return $col;
    }

    public function updateColumn(Column $column, array $attrs): Column
    {
        if (array_key_exists('name', $attrs)) {
            $column->name = (string) $attrs['name'];
        }
        if (array_key_exists('type', $attrs)) {
            $column->type = $attrs['type'] instanceof ColumnType ? $attrs['type'] : (ColumnType::tryFrom((string) $attrs['type']) ?? $column->type);
        }
        if (array_key_exists('config', $attrs)) {
            $column->config = $this->normalizeColumnConfig($column->type, array_merge((array) $column->config, (array) $attrs['config']));
        }
        if (array_key_exists('position', $attrs)) {
            $column->position = (int) $attrs['position'];
        }
        $column->save();
        $this->bump($column->table);

        return $column;
    }

    public function deleteColumn(Column $column): void
    {
        $table = $column->table;
        $cid = $column->column_id;
        $column->delete();
        // Werte dieser Spalte aus den Zeilen entfernen
        foreach ($table->rows()->get() as $row) {
            $values = $row->values ?? [];
            if (array_key_exists($cid, $values)) {
                unset($values[$cid]);
                $row->update(['values' => $values]);
            }
        }
        $this->bump($table);
    }

    public function addRow(Table $table, array $values = [], ?int $position = null, bool $bump = true): Row
    {
        $position ??= ((int) $table->rows()->max('position')) + 1;
        $row = Row::create([
            'table_id' => $table->id,
            'values' => $this->coerceValues($table, $values),
            'position' => $position,
        ]);
        if ($bump) {
            $this->bump($table);
        }

        return $row;
    }

    /** Zellen einer Zeile setzen (merge). */
    public function updateRow(Row $row, array $values): Row
    {
        $merged = array_merge($row->values ?? [], $this->coerceValues($row->table, $values));
        $row->update(['values' => $merged]);
        $this->bump($row->table);

        return $row;
    }

    public function deleteRow(Row $row): void
    {
        $table = $row->table;
        $row->delete();
        $this->bump($table);
    }

    public function updateTable(Table $table, array $attrs): Table
    {
        if (array_key_exists('title', $attrs)) {
            $table->title = (string) $attrs['title'];
        }
        if (array_key_exists('description', $attrs)) {
            $table->description = $attrs['description'] !== null ? (string) $attrs['description'] : null;
        }
        if (array_key_exists('config', $attrs)) {
            $table->config = $this->normalizeConfig(array_merge((array) $table->config, (array) $attrs['config']));
        }
        $table->save();
        $this->bump($table);

        return $table;
    }

    public function bump(Table $table): void
    {
        $table->increment('version');
        $table->touch();
    }

    // ---- Berechnung ----

    /**
     * Berechnete Formelwerte je Zeile.
     *
     * @return array<string,?float> column_id => Wert (null = nicht berechenbar)
     */
    public function computeRow(Collection $columns, Row $row): array
    {
        $raw = $row->values ?? [];
        $byName = [];
        $computed = [];
        // zwei Durchläufe: eine Formel darf eine spätere Formel referenzieren
        for ($pass = 0; $pass < 2; $pass++) {
            foreach ($columns as $col) {
                $key = mb_strtolower($col->name);
                if ($col->type === ColumnType::NUMBER) {
                    $v = $raw[$col->column_id] ?? null;
                    $byName[$key] = is_numeric($v) ? (float) $v : null;
                } elseif ($col->type === ColumnType::FORMULA) {
                    $val = $this->formula->evaluate((string) $col->expr(), $byName);
                    $computed[$col->column_id] = $val;
                    $byName[$key] = $val;
                }
            }
        }

        return $computed;
    }

    /**
     * Aggregat je Spalte über alle Zeilen (oder eine vorgefilterte Menge).
     *
     * @return array<string,array{kind:string,label:string,value:?float,text:string}>
     */
    public function aggregates(Table $table, ?Collection $columns = null, ?Collection $rows = null): array
    {
        $columns ??= $table->columns()->get();
        $rows ??= $table->rows()->get();
        $computedByRow = $rows->mapWithKeys(fn (Row $r) => [$r->id => $this->computeRow($columns, $r)]);

        $out = [];
        foreach ($columns as $col) {
            $kind = $col->aggregate();
            if ($kind === AggregateKind::NONE) {
                continue;
            }
            $nums = [];
            $filled = 0;
            $checked = 0;
            foreach ($rows as $r) {
                if ($col->type === ColumnType::FORMULA) {
                    $v = $computedByRow[$r->id][$col->column_id] ?? null;
                    if ($v !== null) {
                        $nums[] = $v;
                        $filled++;
                    }

                    continue;
                }
                $raw = ($r->values ?? [])[$col->column_id] ?? null;
                if ($col->type === ColumnType::CHECKBOX) {
                    if ($this->truthy($raw)) {
                        $checked++;
                        $filled++;
                    }

                    continue;
                }
                if ($raw !== null && $raw !== '') {
                    $filled++;
                    if (is_numeric($raw)) {
                        $nums[] = (float) $raw;
                    }
                }
            }
            $total = $rows->count();
            [$value, $text] = match ($kind) {
                AggregateKind::SUM => [array_sum($nums), $this->fmt(array_sum($nums), $col)],
                AggregateKind::AVG => [$nums ? array_sum($nums) / count($nums) : null, $nums ? $this->fmt(array_sum($nums) / count($nums), $col) : '—'],
                AggregateKind::MIN => [$nums ? min($nums) : null, $nums ? $this->fmt(min($nums), $col) : '—'],
                AggregateKind::MAX => [$nums ? max($nums) : null, $nums ? $this->fmt(max($nums), $col) : '—'],
                AggregateKind::COUNT, AggregateKind::FILLED => [$filled, (string) $filled],
                AggregateKind::EMPTY => [$total - $filled, (string) ($total - $filled)],
                AggregateKind::CHECKED => [$checked, $checked.' / '.$total],
                default => [null, '—'],
            };
            $out[$col->column_id] = ['kind' => $kind->value, 'label' => $kind->label(), 'value' => $value === null ? null : (float) $value, 'text' => $text];
        }

        return $out;
    }

    /** Zahl gemäß Spalten-config formatieren (deutsche Schreibweise). */
    public function fmt(?float $v, Column $col): string
    {
        if ($v === null) {
            return '—';
        }
        $dec = $col->decimals();
        if ($dec === null) {
            $dec = ($col->type === ColumnType::FORMULA || fmod($v, 1.0) !== 0.0) ? 2 : 0;
        }
        $s = number_format($v, $dec, ',', '.');
        $suffix = (string) ($col->config['suffix'] ?? '');

        return $suffix !== '' ? $s.' '.$suffix : $s;
    }

    // ---- Ausgabe ----

    /** @return array<string,mixed> */
    public function toArray(Table $table, bool $withData = true): array
    {
        $columns = $table->columns()->get();
        $out = [
            'id' => $table->id,
            'uuid' => $table->uuid,
            'title' => $table->title,
            'description' => $table->description,
            'version' => $table->version,
            'team_id' => $table->team_id,
            'config' => ['freeze_header' => $table->freezeHeader(), 'freeze_first_column' => $table->freezeFirstColumn()],
            'columns' => $columns->map(fn (Column $c) => $this->columnToArray($c))->values()->all(),
        ];
        if ($withData) {
            $rows = $table->rows()->get();
            $out['rows'] = $rows->map(function (Row $r) use ($columns) {
                $computed = $this->computeRow($columns, $r);

                return ['row_id' => $r->row_id, 'position' => $r->position, 'values' => $r->values ?? [], 'computed' => $computed];
            })->values()->all();
            $out['aggregates'] = $this->aggregates($table, $columns, $rows);
            $out['row_count'] = $rows->count();
        }

        return $out;
    }

    public function columnToArray(Column $c): array
    {
        return [
            'column_id' => $c->column_id,
            'name' => $c->name,
            'type' => $c->type->value,
            'position' => $c->position,
            'config' => $c->config ?? [],
        ];
    }

    public function exportCsv(Table $table): string
    {
        $columns = $table->columns()->get();
        $fh = fopen('php://temp', 'r+');
        fputcsv($fh, $columns->map(fn (Column $c) => $c->name)->all());
        foreach ($table->rows()->get() as $row) {
            $computed = $this->computeRow($columns, $row);
            $line = [];
            foreach ($columns as $col) {
                if ($col->type === ColumnType::FORMULA) {
                    $line[] = $computed[$col->column_id] !== null ? $this->fmt($computed[$col->column_id], $col) : '';
                } elseif ($col->type === ColumnType::CHECKBOX) {
                    $line[] = $this->truthy(($row->values ?? [])[$col->column_id] ?? null) ? 'ja' : 'nein';
                } else {
                    $line[] = (string) (($row->values ?? [])[$col->column_id] ?? '');
                }
            }
            fputcsv($fh, $line);
        }
        rewind($fh);
        $csv = stream_get_contents($fh);
        fclose($fh);

        return (string) $csv;
    }

    // ---- intern ----

    private function coerceValues(Table $table, array $values): array
    {
        $types = $table->columns()->get()->mapWithKeys(fn (Column $c) => [$c->column_id => $c->type])->all();
        $out = [];
        foreach ($values as $cid => $v) {
            $type = $types[$cid] ?? null;
            if ($type === ColumnType::FORMULA) {
                continue; // Formeln werden nicht gespeichert
            }
            if ($type === ColumnType::CHECKBOX) {
                $out[$cid] = $this->truthy($v);
            } elseif ($type === ColumnType::NUMBER) {
                $out[$cid] = ($v === null || $v === '') ? null : (is_numeric($v) ? (float) $v : $v);
            } else {
                $out[$cid] = $v;
            }
        }

        return $out;
    }

    private function truthy(mixed $v): bool
    {
        return $v === true || $v === 1 || $v === '1' || $v === 'true' || $v === 'ja' || $v === 'yes';
    }

    private function normalizeConfig(array $config): array
    {
        return [
            'freeze_header' => (bool) ($config['freeze_header'] ?? true),
            'freeze_first_column' => (bool) ($config['freeze_first_column'] ?? true),
        ];
    }

    private function normalizeColumnConfig(ColumnType $type, array $config): array
    {
        $out = [];
        if ($type === ColumnType::SELECT && isset($config['options'])) {
            $out['options'] = array_values(array_map(function ($o) {
                if (is_string($o)) {
                    return ['value' => $o, 'label' => $o, 'tone' => null];
                }

                return ['value' => (string) ($o['value'] ?? $o['label'] ?? ''), 'label' => (string) ($o['label'] ?? $o['value'] ?? ''), 'tone' => $o['tone'] ?? null];
            }, (array) $config['options']));
        }
        if ($type === ColumnType::FORMULA) {
            $out['expr'] = (string) ($config['expr'] ?? '');
        }
        if (isset($config['aggregate'])) {
            $out['aggregate'] = AggregateKind::tryFrom((string) $config['aggregate'])?->value ?? 'none';
        }
        if (isset($config['decimals'])) {
            $out['decimals'] = (int) $config['decimals'];
        }
        if (isset($config['suffix'])) {
            $out['suffix'] = (string) $config['suffix'];
        }

        return $out;
    }
}
