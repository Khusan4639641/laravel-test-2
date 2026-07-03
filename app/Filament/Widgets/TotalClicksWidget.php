<?php

namespace App\Filament\Widgets;

use App\Models\ShortLink;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class TotalClicksWidget extends BaseWidget
{
    protected static ?int $sort = 2;

    protected function getStats(): array
    {
        return [
            Stat::make('Всего кликов', ShortLink::query()
                ->where('user_id', auth()->id())
                ->sum('clicks_count')),
        ];
    }
}
