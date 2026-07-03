<?php

namespace App\Actions\ShortLinks;

use App\Models\ShortLink;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TrackShortLinkClick
{
    public function handle(ShortLink $shortLink, Request $request): void
    {
        $clickedAt = now();

        DB::transaction(function () use ($clickedAt, $request, $shortLink): void {
            $shortLink->clicks()->create([
                'ip_address' => $request->ip() ?? '0.0.0.0',
                'user_agent' => $request->userAgent(),
                'referer' => $request->headers->get('referer'),
                'clicked_at' => $clickedAt,
            ]);

            $shortLink->increment('clicks_count', 1, [
                'last_clicked_at' => $clickedAt,
            ]);
        });
    }
}
