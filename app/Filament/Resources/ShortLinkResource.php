<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ShortLinkResource\Pages;
use App\Filament\Resources\ShortLinkResource\RelationManagers;
use App\Models\ShortLink;
use Closure;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Js;

class ShortLinkResource extends Resource
{
    protected static ?string $model = ShortLink::class;

    protected static ?string $navigationIcon = 'heroicon-o-link';

    protected static ?string $navigationLabel = 'Ссылки';

    protected static ?string $navigationGroup = 'Кабинет';

    protected static ?string $modelLabel = 'ссылка';

    protected static ?string $pluralModelLabel = 'ссылки';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('title')
                    ->label('Заголовок')
                    ->maxLength(255),
                Forms\Components\TextInput::make('original_url')
                    ->label('Original URL')
                    ->placeholder('https://example.com/page')
                    ->url()
                    ->rule('url:http,https')
                    ->rule(static function (): Closure {
                        return static function (string $attribute, mixed $value, Closure $fail): void {
                            $host = strtolower((string) parse_url((string) $value, PHP_URL_HOST));
                            $appHost = strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST));

                            if ($appHost !== '' && $host === $appHost) {
                                $fail('Введите корректный URL.');
                            }
                        };
                    })
                    ->validationMessages([
                        'required' => 'Введите корректный URL.',
                        'url' => 'Введите корректный URL.',
                        'max' => 'Введите корректный URL.',
                    ])
                    ->required()
                    ->maxLength(2048)
                    ->columnSpanFull(),
                Forms\Components\TextInput::make('custom_alias')
                    ->label('Custom alias')
                    ->alphaDash()
                    ->minLength(3)
                    ->maxLength(32)
                    ->unique(table: 'short_links', column: 'short_code')
                    ->validationMessages([
                        'unique' => 'Этот короткий код уже занят.',
                    ])
                    ->visibleOn('create'),
                Forms\Components\Toggle::make('is_active')
                    ->label('Активна')
                    ->default(true),
                Forms\Components\DateTimePicker::make('expires_at')
                    ->label('Истекает')
                    ->native(false),
            ]);
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Section::make('Ссылка')
                    ->schema([
                        TextEntry::make('title')
                            ->label('Заголовок')
                            ->placeholder('-'),
                        TextEntry::make('original_url')
                            ->label('Original URL')
                            ->url(fn (ShortLink $record): string => $record->original_url)
                            ->openUrlInNewTab()
                            ->columnSpanFull(),
                        TextEntry::make('short_url')
                            ->label('Short URL')
                            ->copyable()
                            ->url(fn (ShortLink $record): string => $record->short_url)
                            ->openUrlInNewTab(),
                        TextEntry::make('short_code')
                            ->label('Short code'),
                        TextEntry::make('is_active')
                            ->label('Статус')
                            ->badge()
                            ->formatStateUsing(fn (bool $state): string => $state ? 'Активна' : 'Отключена')
                            ->color(fn (bool $state): string => $state ? 'success' : 'danger'),
                        TextEntry::make('expires_at')
                            ->label('Истекает')
                            ->dateTime('Y-m-d H:i:s')
                            ->placeholder('-'),
                        TextEntry::make('created_at')
                            ->label('Создана')
                            ->dateTime('Y-m-d H:i:s'),
                    ])
                    ->columns(2),
                Section::make('Статистика')
                    ->schema([
                        TextEntry::make('clicks_count')
                            ->label('Всего кликов'),
                        TextEntry::make('last_clicked_at')
                            ->label('Последний клик')
                            ->dateTime('Y-m-d H:i:s')
                            ->placeholder('-'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->label('Заголовок')
                    ->placeholder('-')
                    ->searchable(),
                Tables\Columns\TextColumn::make('original_url')
                    ->label('Original URL')
                    ->limit(60)
                    ->searchable(),
                Tables\Columns\TextColumn::make('short_code')
                    ->label('Short code')
                    ->searchable(),
                Tables\Columns\TextColumn::make('short_url')
                    ->label('Short URL')
                    ->copyable()
                    ->url(fn (ShortLink $record): string => $record->short_url)
                    ->openUrlInNewTab(),
                Tables\Columns\TextColumn::make('clicks_count')
                    ->label('Клики')
                    ->sortable(),
                Tables\Columns\TextColumn::make('last_clicked_at')
                    ->label('Последний клик')
                    ->dateTime('Y-m-d H:i:s')
                    ->sortable()
                    ->placeholder('-'),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Создана')
                    ->dateTime('Y-m-d H:i:s')
                    ->sortable(),
                Tables\Columns\ToggleColumn::make('is_active')
                    ->label('Активна'),
            ])
            ->defaultSort('created_at', 'desc')
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('copy_short_url')
                    ->label('Копировать')
                    ->icon('heroicon-o-clipboard-document')
                    ->color('gray')
                    ->extraAttributes(fn (ShortLink $record): array => [
                        'x-on:click' => 'window.navigator.clipboard.writeText('.Js::from($record->short_url).')',
                    ])
                    ->action(fn (): null => null),
                Tables\Actions\Action::make('statistics')
                    ->label('Статистика')
                    ->icon('heroicon-o-chart-bar')
                    ->url(fn (ShortLink $record): string => static::getUrl('view', ['record' => $record])),
                Tables\Actions\DeleteAction::make()
                    ->successNotificationTitle('Ссылка удалена.'),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->successNotificationTitle('Ссылка удалена.'),
                ]),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('user_id', Auth::id());
    }

    public static function resolveRecordRouteBinding(int|string $key): ?Model
    {
        return app(static::getModel())
            ->resolveRouteBindingQuery(static::getModel()::query(), $key, static::getRecordRouteKeyName())
            ->first();
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\ClicksRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListShortLinks::route('/'),
            'create' => Pages\CreateShortLink::route('/create'),
            'view' => Pages\ViewShortLink::route('/{record}'),
            'edit' => Pages\EditShortLink::route('/{record}/edit'),
        ];
    }
}
