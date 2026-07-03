<?php

namespace App\Filament\Widgets;

use App\Models\ShortLink;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class TotalLinksWidget extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        return [
            Stat::make('Всего ссылок', ShortLink::query()
                ->where('user_id', auth()->id())
                ->count()),
        ];
    }
}
