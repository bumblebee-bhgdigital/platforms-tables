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

/**
 * Dashboard Route
 *
 * Hauptübersicht des Moduls
 */
Route::get('/', Dashboard::class)->name('tables.dashboard');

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
