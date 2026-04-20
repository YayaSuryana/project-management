<?php

namespace App\Filament\Resources;

use App\Enums\TaskPriority;
use App\Enums\TaskStatus;
use App\Filament\Resources\TaskResource\Pages;
use App\Models\Task;
use App\Models\TimeLog;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Actions\Action;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Carbon\Carbon;

class TaskResource extends Resource
{
    protected static ?string $model = Task::class;

    protected static ?string $navigationIcon = 'heroicon-o-check-circle';

    protected static ?string $label = 'Tugas';

    protected static ?string $pluralLabel = 'Daftar Tugas';

    protected static ?string $navigationGroup = 'Manajemen Proyek';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Card::make()
                    ->schema([
                        Select::make('project_id')
                            ->label('Proyek')
                            ->relationship('project', 'title')
                            ->required()
                            ->searchable()
                            ->reactive()
                            ->afterStateUpdated(fn (callable $set) => $set('milestone_id', null))
                            ->afterStateUpdated(fn (callable $set) => $set('parent_task_id', null)),
                        
                        Select::make('milestone_id')
                            ->label('Milestone')
                            ->relationship('milestone', 'name', fn (Builder $query, Forms\Get $get) => 
                                $query->where('project_id', $get('project_id'))
                            )
                            ->searchable(),

                        TextInput::make('title')
                            ->label('Judul Tugas')
                            ->required()
                            ->maxLength(255),

                        Select::make('assignee_id')
                            ->label('Penerima Tugas')
                            ->relationship('assignee', 'name')
                            ->searchable(),

                        Select::make('priority')
                            ->label('Prioritas')
                            ->options(TaskPriority::class)
                            ->required()
                            ->default(TaskPriority::Medium),

                        Select::make('status')
                            ->label('Status')
                            ->options(TaskStatus::class)
                            ->required()
                            ->default(TaskStatus::Todo)
                            ->rules([
                                fn (Forms\Get $get): \Closure => function (string $attribute, $value, \Closure $fail) use ($get) {
                                    if ($value === TaskStatus::Done->value) {
                                        $parentId = $get('parent_task_id');
                                        if ($parentId) {
                                            $parentTask = Task::find($parentId);
                                            if ($parentTask && $parentTask->status !== TaskStatus::Done) {
                                                $fail("Tugas ini tidak bisa diselesaikan karena tugas prasyarat ({$parentTask->title}) belum selesai.");
                                            }
                                        }
                                    }
                                },
                            ]),

                        Select::make('parent_task_id')
                            ->label('Tugas Prasyarat (Dependency)')
                            ->relationship('parentTask', 'title', fn (Builder $query, Forms\Get $get, ?Task $record) => 
                                $query->where('project_id', $get('project_id'))
                                    ->when($record, fn ($q) => $q->where('id', '!=', $record->id))
                            )
                            ->searchable()
                            ->placeholder('Pilih tugas yang harus selesai lebih dulu'),

                        Textarea::make('description')
                            ->label('Deskripsi Tugas')
                            ->columnSpanFull(),
                    ])->columns(2)
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->label('Judul Tugas')
                    ->searchable()
                    ->sortable()
                    ->description(fn (Task $record): string => $record->parentTask ? "Prasyarat: {$record->parentTask->title}" : ''),
                
                TextColumn::make('project.title')
                    ->label('Proyek')
                    ->searchable()
                    ->sortable(),
                
                TextColumn::make('assignee.name')
                    ->label('PIC')
                    ->sortable(),

                TextColumn::make('priority')
                    ->label('Prioritas')
                    ->badge(),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge(),
            ])
            ->filters([
                Tables\Filters\TrashedFilter::make(),
                Tables\Filters\SelectFilter::make('project_id')
                    ->label('Proyek')
                    ->relationship('project', 'title'),
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options(TaskStatus::class),
            ])
            ->actions([
                Action::make('mulaiKerja')
                    ->label('Mulai Kerja')
                    ->icon('heroicon-o-play')
                    ->color('success')
                    ->hidden(fn (Task $record): bool => 
                        TimeLog::where('task_id', $record->id)
                            ->where('user_id', auth()->id())
                            ->whereNull('end_time')
                            ->exists()
                    )
                    ->action(function (Task $record) {
                        TimeLog::create([
                            'task_id' => $record->id,
                            'user_id' => auth()->id(),
                            'start_time' => now(),
                        ]);

                        Notification::make()
                            ->title('Waktu kerja dimulai')
                            ->success()
                            ->send();
                    }),

                Action::make('selesaiKerja')
                    ->label('Selesai Kerja')
                    ->icon('heroicon-o-stop')
                    ->color('danger')
                    ->visible(fn (Task $record): bool => 
                        TimeLog::where('task_id', $record->id)
                            ->where('user_id', auth()->id())
                            ->whereNull('end_time')
                            ->exists()
                    )
                    ->action(function (Task $record) {
                        $log = TimeLog::where('task_id', $record->id)
                            ->where('user_id', auth()->id())
                            ->whereNull('end_time')
                            ->first();
                        
                        if ($log) {
                            $endTime = now();
                            $duration = $endTime->diffInSeconds($log->start_time);
                            
                            $log->update([
                                'end_time' => $endTime,
                                'duration_seconds' => $duration,
                            ]);

                            Notification::make()
                                ->title('Waktu kerja dihentikan')
                                ->body("Durasi: " . gmdate("H:i:s", $duration))
                                ->success()
                                ->send();
                        }
                    }),

                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTasks::route('/'),
            'create' => Pages\CreateTask::route('/create'),
            'edit' => Pages\EditTask::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
