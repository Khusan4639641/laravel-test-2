<?php

namespace App\Actions\ShortLinks;

use App\Models\ShortLink;
use App\Models\User;
use App\Services\ShortLinks\ShortCodeGenerator;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CreateShortLink
{
    private const RESERVED_ALIASES = [
        'dashboard',
        'login',
        'register',
        'admin',
        'api',
        'livewire',
        'storage',
    ];

    public function __construct(
        private readonly ShortCodeGenerator $shortCodeGenerator,
    ) {}

    public function handle(
        User $user,
        string $originalUrl,
        ?string $title = null,
        ?string $customAlias = null,
        bool $isActive = true,
        mixed $expiresAt = null,
    ): ShortLink {
        $data = $this->validate([
            'original_url' => trim($originalUrl),
            'title' => filled($title) ? trim((string) $title) : null,
            'custom_alias' => filled($customAlias) ? trim((string) $customAlias) : null,
            'is_active' => $isActive,
            'expires_at' => $expiresAt,
        ]);

        $shortLink = ShortLink::query()->create([
            'user_id' => $user->id,
            'original_url' => $data['original_url'],
            'short_code' => $data['custom_alias'] ?: $this->shortCodeGenerator->generate(),
            'title' => $data['title'],
            'is_active' => $data['is_active'],
            'expires_at' => $data['expires_at'],
        ]);

        return $shortLink->refresh();
    }

    /**
     * @param  array{original_url: string, title: string|null, custom_alias: string|null, is_active: bool, expires_at: mixed}  $data
     * @return array{original_url: string, title: string|null, custom_alias: string|null, is_active: bool, expires_at: mixed}
     *
     * @throws ValidationException
     */
    private function validate(array $data): array
    {
        $validator = Validator::make(
            $data,
            [
                'original_url' => ['required', 'url:http,https', 'max:2048'],
                'title' => ['nullable', 'string', 'max:255'],
                'is_active' => ['boolean'],
                'expires_at' => ['nullable', 'date'],
                'custom_alias' => [
                    'nullable',
                    'alpha_dash',
                    'min:3',
                    'max:32',
                    Rule::unique('short_links', 'short_code'),
                ],
            ],
            [
                'original_url.required' => 'Введите корректный URL.',
                'original_url.url' => 'Введите корректный URL.',
                'original_url.max' => 'Введите корректный URL.',
                'custom_alias.unique' => 'Этот короткий код уже занят.',
            ],
        );

        $validator->after(function ($validator) use ($data): void {
            $this->validateOriginalUrl($validator, $data['original_url']);
            $this->validateCustomAlias($validator, $data['custom_alias']);
        });

        return $validator->validate();
    }

    private function validateOriginalUrl($validator, string $originalUrl): void
    {
        $scheme = strtolower((string) parse_url($originalUrl, PHP_URL_SCHEME));
        $host = strtolower((string) parse_url($originalUrl, PHP_URL_HOST));

        if (! str_starts_with(strtolower($originalUrl), 'http://') && ! str_starts_with(strtolower($originalUrl), 'https://')) {
            $validator->errors()->add('original_url', 'Введите корректный URL.');
        }

        if (! in_array($scheme, ['http', 'https'], true) || blank($host)) {
            $validator->errors()->add('original_url', 'Введите корректный URL.');
        }

        $appHost = strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST));

        if ($appHost !== '' && $host === $appHost) {
            $validator->errors()->add('original_url', 'Введите корректный URL.');
        }
    }

    private function validateCustomAlias($validator, ?string $customAlias): void
    {
        if ($customAlias === null) {
            return;
        }

        if (in_array(strtolower($customAlias), self::RESERVED_ALIASES, true)) {
            $validator->errors()->add('custom_alias', 'Этот короткий код уже занят.');
        }
    }
}
