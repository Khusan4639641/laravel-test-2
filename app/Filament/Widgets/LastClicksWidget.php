<?php

namespace App\Filament\Widgets;

use App\Models\LinkClick;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Database\Eloquent\Builder;

class LastClicksWidget extends BaseWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->query(static::lastClicksQuery())
            ->columns([
                Tables\Columns\TextColumn::make('shortLink.title')
                    ->label('Ссылка')
                    ->placeholder('-')
                    ->limit(30),
                Tables\Columns\TextColumn::make('shortLink.short_code')
                    ->label('Short code'),
                Tables\Columns\TextColumn::make('ip_address')
                    ->label('IP')
                    ->searchable(),
                Tables\Columns\TextColumn::make('clicked_at')
                    ->label('Дата перехода')
                    ->dateTime('Y-m-d H:i:s')
                    ->sortable(),
                Tables\Columns\TextColumn::make('user_agent')
                    ->label('User agent')
                    ->limit(50)
                    ->placeholder('-'),
                Tables\Columns\TextColumn::make('referer')
                    ->label('Referer')
                    ->limit(50)
                    ->placeholder('-'),
            ])
            ->heading('Последние переходы')
            ->paginated(false);
    }

    public static function lastClicksQuery(): Builder
    {
        return LinkClick::query()
            ->with('shortLink')
            ->whereHas('shortLink', fn (Builder $query) => $query->where('user_id', auth()->id()))
            ->latest('clicked_at')
            ->limit(10);
    }
}
