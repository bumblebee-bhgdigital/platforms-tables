# Platform Tabellen

Einfache Tabellen für **Listen & Register** (Inventar, Ansprechpartner, Lieferanten …):
typisierte Spalten + Zeilen, inline bearbeitbar, mit einfachem Rechnen.

> **Abgrenzung:** Kalkulation, Szenarien und Mehrperioden-Planung bleiben im **Zahlenwerk (Forecast)**.
> Tabellen hält Daten und rechnet nur einfach — Spalten-Aggregate und zeilenweise Formel-Spalten.

## Funktionen

- **Spaltentypen:** `text`, `number`, `select` (Badge), `date`, `checkbox`, `formula`.
- **Einfaches Rechnen:**
  - **Formel-Spalte** (`ƒ`): Arithmetik über Spalten *derselben Zeile* (`{Menge} * {Preis}`), `+ - * /`,
    Klammern, `round/abs/min/max`, Bezug `{Spaltenname}`. Server-seitig berechnet, read-only.
  - **Aggregat-Fußzeile** je Spalte: Summe / Ø / Min / Max / Anzahl / Anzahl ✓.
- **Grid:** inline bearbeiten, Zeile/Spalte hinzufügen & löschen, sortieren, suchen/filtern.
- **Fixieren (optional, pro Tabelle):** Kopfzeile (`freeze_header`) und erste Spalte (`freeze_first_column`).
- **Export:** CSV (Formel-Spalten berechnet, Checkbox als ja/nein).

## Oberfläche

- `/tables` → Übersicht (Liste aller Tabellen des Teams)
- `/tables/tables/{uuid}` → Grid-Ansicht einer Tabelle
- `/tables/tables/{uuid}/export/csv` → CSV-Download
- `/tables/showcase` → nx-Komponenten-Referenz

## Datenmodell

- `tables_tables`: Tabelle (uuid, team_id, title, description, `config` {freeze_header, freeze_first_column}, version, Soft-Delete)
- `tables_columns`: Spalte (`column_id` = stabile ULID, name, `type`, position, `config`)
- `tables_rows`: Zeile (`row_id` = stabile ULID, position, `values` = { column_id: Wert }; Formel-Spalten werden **nicht** gespeichert, sondern berechnet)

Spalten-`config`: `select` → `{options:[{value,label,tone}]}` · `formula` → `{expr}` ·
`number`/`formula` → `{aggregate, decimals, suffix}`.

## MCP-Tools (Präfix = Modul-Key `tables`)

Anleitung für Agenten: `tables.guide.GET`. Alle Tools akzeptieren `team_id` (Default: aktuelles Team)
und adressieren Tabellen über `table_id` (ID oder UUID). Schreibzugriffe erhöhen `version`;
`if_version` schützt vor Überschreiben.

| Tool | Zweck |
|------|-------|
| `tables.tables.GET` | Mit `table_id`: ganze Tabelle (Spalten, Zeilen inkl. berechneter Werte, Aggregate, version). Ohne: Liste |
| `tables.tables.POST` | Anlegen (Spalten + optional Zeilen) |
| `tables.tables.PUT` | Titel/Beschreibung/config ändern |
| `tables.tables.DELETE` | Soft-Delete |
| `tables.columns.POST` / `.PUT` / `.DELETE` | Spalten: Typ, Optionen, Formel, Aggregat, Position |
| `tables.rows.POST` / `.PUT` / `.DELETE` | Zeilen anlegen/ändern/löschen (`values` = { column_id: Wert }) |
| `tables.rows.batch.POST` | Mehrere Zeilenoperationen atomar, mit `if_version` |
| `tables.aggregate.GET` | Aggregate je Spalte |
| `tables.export.GET` | Export (CSV) |

Typischer Agenten-Ablauf: `tables.tables.POST` → `tables.tables.GET` (column_ids + version) →
`tables.rows.batch.POST` mit `if_version` → `tables.aggregate.GET` / `tables.export.GET`.

## Tests

`tests/run-in-app.sh tests/Feature/<Test>.php` führt Feature-Tests in der Verifikations-App (`/app`)
aus (sqlite `:memory:`, nie die Live-DB). Vorhanden: `TablesViewsTest` (Blade-Compile-Gate),
`TablesServiceTest` (Anlegen, Formel, Aggregate, Version, CSV).
