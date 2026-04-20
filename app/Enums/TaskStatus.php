<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum TaskStatus: string implements HasLabel, HasColor
{
    case Todo = 'todo';
    case InProgress = 'in_progress';
    case Review = 'review';
    case Done = 'done';

    public function getLabel(): ?string
    {
        return match ($this) {
            self::Todo => 'Tugas Baru',
            self::InProgress => 'Sedang Dikerjakan',
            self::Review => 'Ditinjau',
            self::Done => 'Selesai',
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::Todo => 'gray',
            self::InProgress => 'info',
            self::Review => 'warning',
            self::Done => 'success',
        };
    }
    public static function statuses(): \Illuminate\Support\Collection
    {
        return collect(self::cases())
            ->map(fn (self $status) => [
                'id' => $status->value,
                'title' => $status->getLabel(),
            ]);
    }
}
