<?php

namespace App\Filament\Pages;

use App\Models\Task;
use App\Enums\TaskStatus;
use Mokhosh\FilamentKanban\Pages\KanbanBoard;
use Illuminate\Support\Collection;

class TaskBoard extends KanbanBoard
{
    protected static string $model = Task::class;
    
    protected static string $statusEnum = TaskStatus::class;

    protected static ?string $title = 'Papan Kanban Tugas';

    protected static ?string $navigationLabel = 'Kanban';

    protected static ?string $navigationGroup = 'Manajemen Proyek';

    protected static ?string $navigationIcon = 'heroicon-o-view-columns';

    protected function records(): Collection
    {
        return Task::latest()->get();
    }
}
