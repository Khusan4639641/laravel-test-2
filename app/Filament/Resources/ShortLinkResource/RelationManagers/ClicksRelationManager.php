<?php

namespace App\Filament\Resources\ShortLinkResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class ClicksRelationManager extends RelationManager
{
    protected static string $relationship = 'clicks';

    protected static ?string $title = 'Переходы';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('ip_address')
                    ->disabled(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('ip_address')
            ->columns([
                Tables\Columns\TextColumn::make('ip_address')
                    ->label('IP address')
                    ->searchable(),
                Tables\Columns\TextColumn::make('referer')
                    ->label('Referer')
                    ->limit(50)
                    ->placeholder('-')
                    ->searchable(),
                Tables\Columns\TextColumn::make('user_agent')
                    ->label('User agent')
                    ->limit(50)
                    ->placeholder('-')
                    ->searchable(),
                Tables\Columns\TextColumn::make('clicked_at')
                    ->label('Дата перехода')
                    ->dateTime('Y-m-d H:i:s')
                    ->sortable(),
            ])
            ->defaultSort('clicked_at', 'desc')
            ->headerActions([])
            ->actions([])
            ->bulkActions([]);
    }
}
