<?php

namespace Platform\Tables\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Symfony\Component\Uid\UuidV7;

/**
 * @ai.description Tabelle = typisierte Spalten + Zeilen (Werte je Spalte), team-weit sichtbar.
 *
 * @property-read string $uuid
 */
class Table extends Model
{
    use SoftDeletes;

    public const MORPH_ALIAS = 'tables_table';

    protected $table = 'tables_tables';

    protected $fillable = ['uuid', 'team_id', 'title', 'description', 'config', 'version', 'created_by_user_id'];

    protected $casts = [
        'uuid' => 'string',
        'config' => 'array',
        'version' => 'integer',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $model) {
            if (empty($model->uuid)) {
                $model->uuid = UuidV7::generate();
            }
        });
    }

    public function columns(): HasMany
    {
        return $this->hasMany(Column::class, 'table_id')->orderBy('position')->orderBy('id');
    }

    public function rows(): HasMany
    {
        return $this->hasMany(Row::class, 'table_id')->orderBy('position')->orderBy('id');
    }

    public function freezeHeader(): bool
    {
        return (bool) ($this->config['freeze_header'] ?? true);
    }

    public function freezeFirstColumn(): bool
    {
        return (bool) ($this->config['freeze_first_column'] ?? true);
    }
}
