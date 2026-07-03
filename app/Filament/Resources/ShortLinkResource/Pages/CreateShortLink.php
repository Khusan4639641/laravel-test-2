<?php

namespace App\Filament\Resources\ShortLinkResource\Pages;

use App\Actions\ShortLinks\CreateShortLink as CreateShortLinkAction;
use App\Filament\Resources\ShortLinkResource;
use App\Models\User;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class CreateShortLink extends CreateRecord
{
    protected static string $resource = ShortLinkResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $user = Auth::user();

        abort_unless($user instanceof User, 403);

        return app(CreateShortLinkAction::class)->handle(
            user: $user,
            originalUrl: $data['original_url'],
            title: $data['title'] ?? null,
            customAlias: $data['custom_alias'] ?? null,
            isActive: $data['is_active'] ?? true,
            expiresAt: $data['expires_at'] ?? null,
        );
    }

    protected function getRedirectUrl(): string
    {
        return static::getResource()::getUrl('view', ['record' => $this->record]);
    }

    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Короткая ссылка создана.';
    }
}
