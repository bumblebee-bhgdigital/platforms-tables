@php
    $freezeHead = $table->freezeHeader();
    $freezeCol = $table->freezeFirstColumn();
    $firstId = $columns->first()?->column_id;
@endphp
<x-ui-page>
    <x-slot name="navbar">
        <x-ui-page-navbar :title="$table->title" />
    </x-slot>

    <x-slot name="actionbar">
        <x-ui-page-actionbar :breadcrumbs="[
            ['label' => 'Tabellen', 'href' => route('tables.dashboard'), 'icon' => 'table-cells'],
            ['label' => $table->title],
        ]">
            <x-slot name="left">
                <input type="search" wire:model.live.debounce.300ms="search" placeholder="In Tabelle suchen …"
                       class="h-8 w-48 rounded-[6px] border border-[color:var(--nx-line)] bg-[color:var(--nx-surface)] px-2.5 text-sm placeholder:text-[color:var(--nx-faint)] focus:outline-none focus:ring-2 focus:ring-[color:var(--nx-line-strong)]" />
                @if($sortCol)
                    @php $sc = $columns->firstWhere('column_id', $sortCol); @endphp
                    <button wire:click="clearSort" class="inline-flex h-8 items-center gap-1.5 rounded-[6px] border border-[color:var(--nx-line)] bg-[color:var(--nx-surface)] px-2.5 text-xs text-[color:var(--nx-muted)] hover:bg-[color:var(--nx-hover)]">
                        Sortiert: <b class="text-[color:var(--nx-text)]">{{ $sc?->name }} {{ $sortDir === 'asc' ? '↑' : '↓' }}</b> <span class="text-[color:var(--nx-faint)]">✕</span>
                    </button>
                @endif
            </x-slot>

            <x-nx-button variant="primary" size="sm" wire:click="addRow">
                @svg('heroicon-o-plus', 'w-4 h-4') <span>Zeile hinzufügen</span>
            </x-nx-button>
            <x-nx-dropdown label="Tabelle" width="w-60">
                <x-nx-dropdown-item wire:click="$set('showAddColumn', true)">@svg('heroicon-o-plus', 'w-4 h-4') Spalte hinzufügen</x-nx-dropdown-item>
                <x-nx-dropdown-item wire:click="toggleFreeze('header')">
                    @svg('heroicon-o-bars-3', 'w-4 h-4') Kopfzeile fixieren
                    <span class="ml-auto text-[color:var(--nx-info)]">{{ $freezeHead ? '✓' : '' }}</span>
                </x-nx-dropdown-item>
                <x-nx-dropdown-item wire:click="toggleFreeze('col')">
                    @svg('heroicon-o-bars-3-bottom-left', 'w-4 h-4') Erste Spalte fixieren
                    <span class="ml-auto text-[color:var(--nx-info)]">{{ $freezeCol ? '✓' : '' }}</span>
                </x-nx-dropdown-item>
                <x-nx-dropdown-divider />
                <x-nx-dropdown-item wire:click="export">@svg('heroicon-o-arrow-down-tray', 'w-4 h-4') Export CSV</x-nx-dropdown-item>
            </x-nx-dropdown>
        </x-ui-page-actionbar>
    </x-slot>

    <x-ui-page-container width="full" spacing="space-y-3">
        <style>
            .tbl-wrap{border:1px solid var(--nx-line);border-radius:var(--nx-radius-lg);background:var(--nx-surface);overflow:hidden}
            .tbl-scroll{overflow:auto;max-height:calc(100vh - 230px)}
            table.tbl{border-collapse:collapse;width:100%;font-size:13.5px;color:var(--nx-text)}
            table.tbl th,table.tbl td{border-right:1px solid var(--nx-line);border-bottom:1px solid var(--nx-line);padding:0;text-align:left;vertical-align:middle}
            table.tbl th:last-child,table.tbl td:last-child{border-right:none}
            table.tbl thead th{background:var(--nx-bg)}
            table.tbl.fh thead th{position:sticky;top:0;z-index:4}
            table.tbl.fc .c1{position:sticky;left:40px;z-index:2;background:var(--nx-surface);box-shadow:inset -1px 0 0 var(--nx-line)}
            table.tbl.fc .rh{position:sticky;left:0;z-index:3;box-shadow:inset -1px 0 0 var(--nx-line)}
            table.tbl.fc tbody tr:hover .c1{background:var(--nx-hover)}
            table.tbl.fc thead .rh{z-index:6}
            table.tbl.fc thead .c1,table.tbl.fc tfoot .c1{background:var(--nx-bg);z-index:5}
            .tbl .th-in{display:flex;align-items:center;gap:7px;padding:9px 12px;height:38px;white-space:nowrap;color:var(--nx-muted);font-weight:600;font-size:12.5px}
            .tbl .th-in .typ{color:var(--nx-faint);display:inline-flex}
            .tbl .th-in button.sort{margin-left:auto;color:var(--nx-faint);display:inline-flex}
            .tbl .th-in button.sort:hover{color:var(--nx-text)}
            .tbl .th-in button.sort.on{color:var(--nx-text)}
            .tbl .th-in .colx{color:var(--nx-faint);opacity:0}
            .tbl th:hover .th-in .colx{opacity:1}
            .tbl .th-in .colx:hover{color:var(--nx-danger)}
            .tbl .rh{width:40px;text-align:center;color:var(--nx-faint);font-size:11.5px;background:var(--nx-bg);position:relative}
            .tbl .rh .num{display:inline-block}
            .tbl .rh .rx{display:none;color:var(--nx-danger)}
            .tbl tbody tr:hover .rh .num{display:none}
            .tbl tbody tr:hover .rh .rx{display:inline-block}
            .tbl td .cell{display:block;padding:9px 12px;min-height:38px;line-height:20px}
            .tbl td.clickable .cell{cursor:text}
            .tbl tbody tr:hover td{background:var(--nx-hover)}
            .tbl td.num .cell{text-align:right;font-variant-numeric:tabular-nums}
            .tbl td.fx .cell,.tbl th.fx .th-in{background:color-mix(in srgb,var(--nx-accent) 4%,#fff)}
            .fxg{font-family:var(--nx-mono);font-style:italic;font-weight:700;color:var(--nx-tone-indigo)}
            .tbl input.cin,.tbl select.cin{width:100%;height:38px;border:none;outline:none;padding:9px 11px;font:inherit;background:#fff;box-shadow:inset 0 0 0 2px var(--nx-info)}
            .tbl td.num input.cin{text-align:right}
            .tbl .bdg{display:inline-flex;align-items:center;gap:5px;height:20px;padding:0 9px;border-radius:999px;font-size:11.5px;font-weight:500;background:var(--nx-active);color:var(--nx-muted)}
            .tbl .chk{display:inline-grid;place-items:center;width:17px;height:17px;border-radius:4px;border:1.5px solid var(--nx-line-strong);color:transparent}
            .tbl .chk.on{background:var(--nx-success);border-color:var(--nx-success);color:#fff}
            .tbl .faint{color:var(--nx-faint)}
            .tbl th.addcol{width:44px}
            .tbl th.addcol button{width:100%;height:38px;display:grid;place-items:center;color:var(--nx-faint)}
            .tbl th.addcol button:hover{background:var(--nx-hover);color:var(--nx-text)}
            .tbl tfoot td{border-top:1px solid var(--nx-line-strong);border-bottom:none;background:var(--nx-bg)}
            .tbl tfoot .cell{padding:6px 12px;min-height:38px}
            .agg-k{display:block;font-size:9.5px;letter-spacing:.04em;text-transform:uppercase;color:var(--nx-faint);line-height:1.3}
            .agg-v{font-weight:600;font-variant-numeric:tabular-nums}
            .tbl-addrow{display:flex;align-items:center;gap:8px;padding:9px 14px;color:var(--nx-muted);font-size:13px;border-top:1px solid var(--nx-line);background:var(--nx-surface);cursor:pointer;width:100%}
            .tbl-addrow:hover{background:var(--nx-hover);color:var(--nx-text)}
        </style>

        <div>
            <h1 class="text-2xl font-semibold tracking-tight text-[color:var(--nx-text)]">{{ $table->title }}</h1>
            <div class="mt-1 text-xs text-[color:var(--nx-faint)]">
                {{ $columns->count() }} Spalten · {{ $totalRows }} Zeilen
                @if($table->description) · {{ $table->description }} @endif
            </div>
        </div>

        <div class="tbl-wrap">
            <div class="tbl-scroll">
                <table class="tbl {{ $freezeHead ? 'fh' : '' }} {{ $freezeCol ? 'fc' : '' }}">
                    <thead>
                        <tr>
                            <th class="rh">#</th>
                            @foreach($columns as $col)
                                @php $isFx = $col->type === \Platform\Tables\Enums\ColumnType::FORMULA; $isFirst = $col->column_id === $firstId; @endphp
                                <th class="{{ $isFirst ? 'c1' : '' }} {{ $isFx ? 'fx' : '' }}" wire:key="h-{{ $col->column_id }}">
                                    <div class="th-in">
                                        <span class="typ" title="{{ $col->type->label() }}">
                                            @if($isFx)<span class="fxg" title="Formel: {{ $col->expr() }}">ƒ</span>
                                            @else @svg('heroicon-o-'.match($col->type){ \Platform\Tables\Enums\ColumnType::NUMBER => 'hashtag', \Platform\Tables\Enums\ColumnType::SELECT => 'check-circle', \Platform\Tables\Enums\ColumnType::DATE => 'calendar', \Platform\Tables\Enums\ColumnType::CHECKBOX => 'check', default => 'bars-3-bottom-left' }, 'w-3.5 h-3.5')
                                            @endif
                                        </span>
                                        <span>{{ $col->name }}</span>
                                        <button class="sort {{ $sortCol === $col->column_id ? 'on' : '' }}" wire:click="sortBy('{{ $col->column_id }}')" title="Sortieren">
                                            @if($sortCol === $col->column_id)
                                                {!! $sortDir === 'asc' ? '&#9650;' : '&#9660;' !!}
                                            @else @svg('heroicon-o-chevron-up-down', 'w-3.5 h-3.5') @endif
                                        </button>
                                        <button class="colx" wire:click="deleteColumn('{{ $col->column_id }}')" wire:confirm="Spalte „{{ $col->name }}“ samt Werten löschen?" title="Spalte löschen">@svg('heroicon-o-x-mark', 'w-3.5 h-3.5')</button>
                                    </div>
                                </th>
                            @endforeach
                            <th class="addcol"><button wire:click="$set('showAddColumn', true)" title="Spalte hinzufügen">@svg('heroicon-o-plus', 'w-4 h-4')</button></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rowData as $i => $rd)
                            @php $row = $rd['model']; $computed = $rd['computed']; @endphp
                            <tr wire:key="r-{{ $row->row_id }}">
                                <td class="rh">
                                    <span class="num">{{ $i + 1 }}</span>
                                    <button class="rx" wire:click="deleteRow('{{ $row->row_id }}')" wire:confirm="Zeile löschen?" title="Zeile löschen">@svg('heroicon-o-trash', 'w-3.5 h-3.5')</button>
                                </td>
                                @foreach($columns as $col)
                                    @php
                                        $cid = $col->column_id;
                                        $isFirst = $cid === $firstId;
                                        $raw = ($row->values ?? [])[$cid] ?? null;
                                        $editing = $editKey === ($row->row_id.'|'.$cid);
                                        $numClass = $col->type->isNumeric() ? 'num' : '';
                                    @endphp
                                    <td class="{{ $isFirst ? 'c1' : '' }} {{ $numClass }} {{ $col->type === \Platform\Tables\Enums\ColumnType::FORMULA ? 'fx' : '' }} {{ $col->type->isEditable() && ! in_array($col->type, [\Platform\Tables\Enums\ColumnType::CHECKBOX, \Platform\Tables\Enums\ColumnType::SELECT], true) ? 'clickable' : '' }}"
                                        wire:key="c-{{ $row->row_id }}-{{ $cid }}">
                                        @switch($col->type)
                                            @case(\Platform\Tables\Enums\ColumnType::FORMULA)
                                                <span class="cell tnum">{{ isset($computed[$cid]) ? $svc->fmt($computed[$cid], $col) : '—' }}</span>
                                                @break
                                            @case(\Platform\Tables\Enums\ColumnType::CHECKBOX)
                                                <span class="cell">
                                                    <button wire:click="toggleCheck('{{ $row->row_id }}','{{ $cid }}')">
                                                        <span class="chk {{ ($raw === true || $raw === 1 || $raw === '1') ? 'on' : '' }}">@svg('heroicon-o-check', 'w-3 h-3')</span>
                                                    </button>
                                                </span>
                                                @break
                                            @case(\Platform\Tables\Enums\ColumnType::SELECT)
                                                <select class="cin" style="box-shadow:none;background:transparent" wire:change="setSelect('{{ $row->row_id }}','{{ $cid }}', $event.target.value)">
                                                    <option value=""></option>
                                                    @foreach($col->options() as $opt)
                                                        <option value="{{ $opt['value'] }}" @selected((string) $raw === (string) $opt['value'])>{{ $opt['label'] }}</option>
                                                    @endforeach
                                                </select>
                                                @break
                                            @default
                                                @if($editing)
                                                    <input type="{{ $col->type === \Platform\Tables\Enums\ColumnType::NUMBER ? 'number' : ($col->type === \Platform\Tables\Enums\ColumnType::DATE ? 'date' : 'text') }}"
                                                           class="cin" wire:model="draft"
                                                           wire:keydown.enter="saveCell" wire:keydown.escape="cancelCell" wire:blur="saveCell" autofocus />
                                                @else
                                                    <span class="cell" wire:click="editCell('{{ $row->row_id }}','{{ $cid }}')">
                                                        @if($raw === null || $raw === '')
                                                            <span class="faint">—</span>
                                                        @elseif($col->type === \Platform\Tables\Enums\ColumnType::NUMBER)
                                                            {{ is_numeric($raw) ? $svc->fmt((float) $raw, $col) : $raw }}
                                                        @else
                                                            {{ $raw }}
                                                        @endif
                                                    </span>
                                                @endif
                                        @endswitch
                                    </td>
                                @endforeach
                                <td></td>
                            </tr>
                        @empty
                            <tr><td class="rh"></td><td colspan="{{ $columns->count() + 1 }}"><span class="cell faint">Noch keine Zeilen — unten „Zeile hinzufügen“.</span></td></tr>
                        @endforelse
                    </tbody>
                    @if(! empty($aggregates))
                        <tfoot>
                            <tr>
                                <td class="rh"></td>
                                @foreach($columns as $col)
                                    @php $agg = $aggregates[$col->column_id] ?? null; $isFirst = $col->column_id === $firstId; @endphp
                                    <td class="{{ $isFirst ? 'c1' : '' }} {{ $col->type->isNumeric() ? 'num' : '' }} {{ $col->type === \Platform\Tables\Enums\ColumnType::FORMULA ? 'fx' : '' }}" wire:key="f-{{ $col->column_id }}">
                                        @if($agg)
                                            <span class="cell"><span class="agg-k">{{ $agg['label'] }}</span><span class="agg-v">{{ $agg['text'] }}</span></span>
                                        @else
                                            <span class="cell"></span>
                                        @endif
                                    </td>
                                @endforeach
                                <td></td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
            <button class="tbl-addrow" wire:click="addRow">@svg('heroicon-o-plus', 'w-4 h-4') Zeile hinzufügen</button>
        </div>

        <div class="text-xs text-[color:var(--nx-faint)]">
            Zelle anklicken zum Bearbeiten · Formel-Spalten (<span class="fxg">ƒ</span>) werden berechnet.
        </div>
    </x-ui-page-container>

    <x-nx-modal wire:model="showAddColumn" size="md">
        <x-slot name="header">Spalte hinzufügen</x-slot>
        <div class="space-y-3">
            <x-nx-input-text name="newColName" label="Name" wire:model="newColName" required />
            <x-nx-input-select name="newColType" label="Typ" wire:model="newColType"
                :options="collect($columnTypes)->map(fn($t) => ['value' => $t->value, 'label' => $t->label()])->all()" />
            <p class="text-xs text-[color:var(--nx-faint)]">Formel-Spalten (z. B. <span class="fxg">ƒ</span> <code>{Menge} * {Preis}</code>) sowie Auswahl-Optionen und Aggregate lassen sich anschließend über die MCP-Tools bzw. später im Spalten-Menü feinjustieren.</p>
        </div>
        <x-slot name="footer">
            <div class="flex justify-end gap-3">
                <x-nx-button variant="ghost" wire:click="$set('showAddColumn', false)">Abbrechen</x-nx-button>
                <x-nx-button variant="primary" wire:click="addColumn">Hinzufügen</x-nx-button>
            </div>
        </x-slot>
    </x-nx-modal>
</x-ui-page>
