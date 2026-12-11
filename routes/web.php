<?php

/**
 * Tabellen Web Routes
 * 
 * Diese Datei definiert alle Web-Routes für das Modul.
 * 
 * WICHTIG FÜR LLMs:
 * - Routes werden automatisch mit dem Modul-Prefix versehen (aus Config)
 * - Middleware wird automatisch hinzugefügt (web, auth, etc.)
 * - Route-Namen sollten mit dem Modul-Prefix beginnen
 * 
 * BEISPIEL:
 * Route::get('/', Dashboard::class)->name('tables.dashboard');
 * 
 * Wird zu: /tables/ (wenn prefix = 'tables')
 * 
 * @see Platform\Core\Routing\ModuleRouter für Details
 */

use Platform\Tables\Livewire\Dashboard;
use Platform\Tables\Livewire\Showcase;
use Platform\Tables\Livewire\Table\Show;

/**
 * Dashboard Route
 *
 * Hauptübersicht des Moduls
 */
Route::get('/', Dashboard::class)->name('tables.dashboard');

Route::get('/tables/{table:uuid}', Show::class)->name('tables.tables.show');

Route::get('/tables/{table:uuid}/export/{format}', function (\Platform\Tables\Models\Table $table, string $format) {
    abort_unless($table->team_id === auth()->user()->currentTeam->id, 404);
    abort_unless($format === 'csv', 404);
    $csv = app(\Platform\Tables\Services\TableService::class)->exportCsv($table);
    $name = \Illuminate\Support\Str::slug($table->title) ?: 'tabelle';

    return response($csv, 200, [
        'Content-Type' => 'text/csv; charset=UTF-8',
        'Content-Disposition' => 'attachment; filename="'.$name.'.csv"',
    ]);
})->name('tables.tables.export');

/**
 * nx-Showcase Route
 *
 * Lebendes Verzeichnis aller x-nx-* Komponenten (Design-Referenz).
 */
Route::get('/showcase', Showcase::class)->name('tables.showcase');

/**
 * Weitere Routes hinzufügen:
 *
 * Route::get('/entities', Entity\Index::class)->name('tables.entities.index');
 * Route::get('/entities/{entity}', Entity\Show::class)->name('tables.entities.show');
 */
