<?php

namespace Platform\Tables\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Platform\Tables\Enums\AggregateKind;
use Platform\Tables\Enums\ColumnType;
use Symfony\Component\Uid\Ulid;

/**
 * @ai.description Spalte einer Tabelle: stabile ID (ULID), Typ, Position, type-spezifische config.
 */
class Column extends Model
{
    protected $table = 'tables_columns';

    protected $fillable = ['column_id', 'table_id', 'name', 'type', 'config', 'position'];

    protected $casts = [
        'type' => ColumnType::class,
        'config' => 'array',
        'position' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $model) {
            if (empty($model->column_id)) {
                $model->column_id = (string) new Ulid();
            }
        });
    }

    public function table(): BelongsTo
    {
        return $this->belongsTo(Table::class, 'table_id');
    }

    /** @return array<int,array{value:string,label:string,tone:?string}> */
    public function options(): array
    {
        return array_values(array_filter((array) ($this->config['options'] ?? [])));
    }

    public function expr(): ?string
    {
        return $this->type === ColumnType::FORMULA ? (string) ($this->config['expr'] ?? '') : null;
    }

    public function aggregate(): AggregateKind
    {
        return AggregateKind::tryFrom((string) ($this->config['aggregate'] ?? 'none')) ?? AggregateKind::NONE;
    }

    public function decimals(): ?int
    {
        return isset($this->config['decimals']) ? (int) $this->config['decimals'] : null;
    }
}
