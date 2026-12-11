<?php

namespace Platform\Tables\Enums;

enum AggregateKind: string
{
    case NONE = 'none';
    case SUM = 'sum';
    case AVG = 'avg';
    case MIN = 'min';
    case MAX = 'max';
    case COUNT = 'count';   // ausgefüllte Zellen
    case FILLED = 'filled'; // Alias zu count (ausgefüllt)
    case EMPTY = 'empty';   // leere Zellen
    case CHECKED = 'checked'; // Checkbox: Anzahl true

    public function label(): string
    {
        return match ($this) {
            self::NONE => '—',
            self::SUM => 'Summe',
            self::AVG => 'Ø Schnitt',
            self::MIN => 'Minimum',
            self::MAX => 'Maximum',
            self::COUNT, self::FILLED => 'Anzahl',
            self::EMPTY => 'Leer',
            self::CHECKED => 'Anzahl ✓',
        };
    }
}
