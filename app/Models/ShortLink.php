<?php

namespace App\Models;

use App\Services\ShortLinks\ShortCodeGenerator;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ShortLink extends Model
{
    use HasFactory, SoftDeletes;

    protected $appends = [
        'short_url',
    ];

    protected $fillable = [
        'user_id',
        'original_url',
        'short_code',
        'title',
        'is_active',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'expires_at' => 'datetime',
            'last_clicked_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (ShortLink $shortLink): void {
            if (blank($shortLink->short_code)) {
                $shortLink->short_code = app(ShortCodeGenerator::class)->generate();
            }
        });

        static::deleting(function (ShortLink $shortLink): void {
            $shortLink->clicks()->delete();
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function clicks(): HasMany
    {
        return $this->hasMany(LinkClick::class);
    }

    protected function shortUrl(): Attribute
    {
        return Attribute::get(fn (): string => rtrim((string) config('app.url'), '/').'/'.$this->short_code);
    }
}
