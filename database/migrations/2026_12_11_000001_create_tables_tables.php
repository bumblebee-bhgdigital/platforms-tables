<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * tables-Modul: Tabellen = Spalten (typisiert) + Zeilen (Werte je Spalte).
 * Idempotent (hasTable-Guards), da Forge-Deploys abbrechen und die Kette blockieren können.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tables_tables')) {
            Schema::create('tables_tables', function (Blueprint $table) {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('team_id')->constrained('teams')->cascadeOnDelete();
                $table->string('title');
                $table->text('description')->nullable();
                // { freeze_header: bool, freeze_first_column: bool }
                $table->json('config')->nullable();
                // Hochgezählt bei jeder Änderung (Basis für if_version)
                $table->unsignedInteger('version')->default(1);
                $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();

                $table->index(['team_id']);
            });
        }

        if (! Schema::hasTable('tables_columns')) {
            Schema::create('tables_columns', function (Blueprint $table) {
                $table->id();
                // Stabile Spalten-ID (ULID): bleibt bei Umsortieren/Umbenennen gleich
                $table->char('column_id', 26)->unique();
                $table->foreignId('table_id')->constrained('tables_tables')->cascadeOnDelete();
                $table->string('name');
                // text | number | select | date | checkbox | formula
                $table->string('type', 20)->default('text');
                // { options:[{value,label,tone}], decimals, suffix, expr, aggregate }
                $table->json('config')->nullable();
                $table->unsignedInteger('position');
                $table->timestamps();

                $table->index(['table_id', 'position']);
            });
        }

        if (! Schema::hasTable('tables_rows')) {
            Schema::create('tables_rows', function (Blueprint $table) {
                $table->id();
                // Stabile Zeilen-ID (ULID)
                $table->char('row_id', 26)->unique();
                $table->foreignId('table_id')->constrained('tables_tables')->cascadeOnDelete();
                // { column_id: value, … } — Formel-Spalten werden nicht gespeichert
                $table->json('values')->nullable();
                $table->unsignedInteger('position');
                $table->timestamps();

                $table->index(['table_id', 'position']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('tables_rows');
        Schema::dropIfExists('tables_columns');
        Schema::dropIfExists('tables_tables');
    }
};
