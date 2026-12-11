<?php

namespace Platform\Tables\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Symfony\Component\Uid\Ulid;

/**
 * @ai.description Zeile einer Tabelle: stabile ID (ULID), values = { column_id: value }.
 * Formel-Spalten werden NICHT gespeichert, sondern beim Lesen berechnet.
 */
class Row extends Model
{
    protected $table = 'tables_rows';

    protected $fillable = ['row_id', 'table_id', 'values', 'position'];

    protected $casts = [
        'values' => 'array',
        'position' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $model) {
            if (empty($model->row_id)) {
                $model->row_id = (string) new Ulid();
            }
        });
    }

    public function table(): BelongsTo
    {
        return $this->belongsTo(Table::class, 'table_id');
    }

    public function value(string $columnId): mixed
    {
        return ($this->values ?? [])[$columnId] ?? null;
    }
}
