<?php

namespace Platform\Tables\Enums;

enum ColumnType: string
{
    case TEXT = 'text';
    case NUMBER = 'number';
    case SELECT = 'select';
    case DATE = 'date';
    case CHECKBOX = 'checkbox';
    /** Berechnete Spalte: config.expr = Arithmetik über Spalten derselben Zeile. */
    case FORMULA = 'formula';

    public function label(): string
    {
        return match ($this) {
            self::TEXT => 'Text',
            self::NUMBER => 'Zahl',
            self::SELECT => 'Auswahl',
            self::DATE => 'Datum',
            self::CHECKBOX => 'Ja/Nein',
            self::FORMULA => 'Formel',
        };
    }

    /** Liefert die Spalte numerische Werte (für Aggregate/Formeln)? */
    public function isNumeric(): bool
    {
        return in_array($this, [self::NUMBER, self::FORMULA], true);
    }

    /** Vom Nutzer/Agenten direkt beschreibbar (Formeln sind read-only). */
    public function isEditable(): bool
    {
        return $this !== self::FORMULA;
    }
}
