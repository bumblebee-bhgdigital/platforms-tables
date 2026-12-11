<x-ui-page>
    <x-slot name="navbar">
        <x-ui-page-navbar title="Tabellen" />
    </x-slot>

    <x-slot name="actionbar">
        <x-ui-page-actionbar :breadcrumbs="[['label' => 'Tabellen', 'icon' => 'table-cells']]">
            <x-slot name="left">
                <input type="search" wire:model.live.debounce.300ms="search" placeholder="Tabellen suchen …"
                       class="h-8 w-56 rounded-[6px] border border-[color:var(--nx-line)] bg-[color:var(--nx-surface)] px-2.5 text-sm placeholder:text-[color:var(--nx-faint)] focus:outline-none focus:ring-2 focus:ring-[color:var(--nx-line-strong)]" />
            </x-slot>
            <x-nx-button variant="primary" size="sm" wire:click="$set('showCreate', true)">
                @svg('heroicon-o-plus', 'w-4 h-4')
                <span>Neue Tabelle</span>
            </x-nx-button>
        </x-ui-page-actionbar>
    </x-slot>

    <x-ui-page-container width="contained" spacing="space-y-6">
        <x-nx-callout variant="info" title="Einfache Tabellen für Listen &amp; Register">
            Für Kalkulation, Szenarien und Planung mit Zahlen nutze das <strong>Zahlenwerk</strong>. Tabellen hält Daten und rechnet nur einfach (Spalten-Summen und Formel-Spalten je Zeile).
        </x-nx-callout>

        <x-nx-section title="Alle Tabellen" :hint="(string) $tables->count()">
            @if($tables->isEmpty())
                <x-nx-card>
                    <x-nx-empty icon="heroicon-o-table-cells">
                        {{ $filtered ? 'Keine Tabellen für diese Suche.' : 'Noch keine Tabellen im Team.' }}
                        <x-slot name="action">
                            <x-nx-button variant="primary" size="sm" wire:click="$set('showCreate', true)">Erste Tabelle anlegen</x-nx-button>
                        </x-slot>
                    </x-nx-empty>
                </x-nx-card>
            @else
                <x-nx-card flush>
                    <div class="divide-y divide-[color:var(--nx-line)]">
                        @foreach($tables as $table)
                            <x-nx-list-item :href="route('tables.tables.show', $table)"
                                            icon="heroicon-o-table-cells"
                                            :title="$table->title"
                                            :subtitle="($colCounts[$table->id] ?? 0).' Spalten · '.($rowCounts[$table->id] ?? 0).' Zeilen'"
                                            :meta="$table->updated_at->diffForHumans()"
                                            wire:key="tbl-{{ $table->id }}" />
                        @endforeach
                    </div>
                </x-nx-card>
            @endif
        </x-nx-section>
    </x-ui-page-container>

    <x-nx-modal wire:model="showCreate" size="md">
        <x-slot name="header">Tabelle anlegen</x-slot>
        <x-nx-input-text name="newTitle" label="Titel" wire:model="newTitle" required />
        <p class="mt-2 text-xs text-[color:var(--nx-faint)]">Startet mit drei Spalten (Bezeichnung, Status, Menge) — anpassbar.</p>
        <x-slot name="footer">
            <div class="flex justify-end gap-3">
                <x-nx-button variant="ghost" wire:click="$set('showCreate', false)">Abbrechen</x-nx-button>
                <x-nx-button variant="primary" wire:click="create">Anlegen</x-nx-button>
            </div>
        </x-slot>
    </x-nx-modal>
</x-ui-page>
