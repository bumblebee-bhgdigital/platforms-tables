<?php

namespace Tests\Feature;

require_once __DIR__.'/TablesTestHarness.php';

use Platform\Tables\Services\TableService;
use Tests\TestCase;

/** Kernlogik: Tabelle anlegen, Formel-Spalte berechnen, Aggregate, CSV. */
class TablesServiceTest extends TestCase
{
    use TablesTestHarness;

    public function test_create_compute_and_aggregate(): void
    {
        $this->bootTables();
        $ctx = $this->seedUsers();
        $svc = app(TableService::class);

        $table = $svc->createTable(
            $ctx['teamId'],
            $ctx['user']->id,
            'Inventar',
            null,
            columns: [
                ['name' => 'Artikel', 'type' => 'text'],
                ['name' => 'Menge', 'type' => 'number', 'config' => ['aggregate' => 'sum']],
                ['name' => 'Preis', 'type' => 'number'],
                ['name' => 'Wert', 'type' => 'formula', 'config' => ['expr' => '{Menge} * {Preis}', 'aggregate' => 'sum']],
                ['name' => 'Bereit', 'type' => 'checkbox', 'config' => ['aggregate' => 'checked']],
            ],
            rows: [
                ['Artikel' => 'A', 'Menge' => 18, 'Preis' => 149, 'Bereit' => true],
                ['Artikel' => 'B', 'Menge' => 40, 'Preis' => 12.5, 'Bereit' => false],
            ],
        );

        $arr = $svc->toArray($table, true);
        $this->assertCount(5, $arr['columns']);
        $this->assertCount(2, $arr['rows']);

        // Formelwerte je Zeile
        $wertCol = $table->columns()->where('name', 'Wert')->first();
        $this->assertEqualsWithDelta(18 * 149, $arr['rows'][0]['computed'][$wertCol->column_id], 0.001);
        $this->assertEqualsWithDelta(40 * 12.5, $arr['rows'][1]['computed'][$wertCol->column_id], 0.001);

        // Aggregate
        $mengeCol = $table->columns()->where('name', 'Menge')->first();
        $this->assertEqualsWithDelta(58, $arr['aggregates'][$mengeCol->column_id]['value'], 0.001);
        $this->assertEqualsWithDelta(18 * 149 + 40 * 12.5, $arr['aggregates'][$wertCol->column_id]['value'], 0.001);
        $bereitCol = $table->columns()->where('name', 'Bereit')->first();
        $this->assertEquals(1, $arr['aggregates'][$bereitCol->column_id]['value']);

        // Version steigt bei Änderung
        $v = $table->version;
        $row = $table->rows()->first();
        $svc->updateRow($row, [$mengeCol->column_id => 20]);
        $this->assertGreaterThan($v, $table->refresh()->version);

        // CSV enthält Kopf + Zeilen
        $csv = $svc->exportCsv($table->refresh());
        $this->assertStringContainsString('Artikel', $csv);
        $this->assertStringContainsString('Wert', $csv);
    }
}
