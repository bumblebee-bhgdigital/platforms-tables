<?php

namespace Platform\Tables\Livewire;

use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Platform\Tables\Models\Column;
use Platform\Tables\Models\Row;
use Platform\Tables\Models\Table;
use Platform\Tables\Services\TableService;

class Dashboard extends Component
{
    public bool $showCreate = false;

    public string $newTitle = '';

    public string $search = '';

    public function create()
    {
        $this->validate(['newTitle' => 'required|string|max:255']);

        $user = Auth::user();
        $table = app(TableService::class)->createTable(
            $user->currentTeam->id,
            $user->id,
            $this->newTitle,
            null,
            columns: [
                ['name' => 'Bezeichnung', 'type' => 'text'],
                ['name' => 'Status', 'type' => 'select', 'config' => ['options' => ['Offen', 'Erledigt']]],
                ['name' => 'Menge', 'type' => 'number', 'config' => ['aggregate' => 'sum']],
            ],
        );

        return redirect()->route('tables.tables.show', $table);
    }

    public function render()
    {
        $teamId = Auth::user()->currentTeam->id;
        $query = Table::where('team_id', $teamId)->orderByDesc('updated_at');
        if ($this->search !== '') {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $this->search).'%';
            $query->where('title', 'like', $like);
        }
        $tables = $query->get();

        $colCounts = Column::whereIn('table_id', $tables->pluck('id'))->selectRaw('table_id, count(*) as n')->groupBy('table_id')->pluck('n', 'table_id');
        $rowCounts = Row::whereIn('table_id', $tables->pluck('id'))->selectRaw('table_id, count(*) as n')->groupBy('table_id')->pluck('n', 'table_id');

        return view('tables::livewire.dashboard', [
            'tables' => $tables,
            'colCounts' => $colCounts,
            'rowCounts' => $rowCounts,
            'filtered' => $this->search !== '',
        ])->layout('platform::layouts.app');
    }
}
