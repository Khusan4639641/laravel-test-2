<?php

namespace App\Http\Controllers;

use App\Actions\ShortLinks\TrackShortLinkClick;
use App\Models\ShortLink;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class RedirectShortLinkController extends Controller
{
    public function __construct(
        private readonly TrackShortLinkClick $trackShortLinkClick,
    ) {}

    public function __invoke(Request $request, string $shortCode): RedirectResponse
    {
        $shortLink = ShortLink::query()
            ->where('short_code', $shortCode)
            ->where('is_active', true)
            ->where(fn ($query) => $query
                ->whereNull('expires_at')
                ->orWhere('expires_at', '>', now()))
            ->firstOrFail();

        try {
            $this->trackShortLinkClick->handle($shortLink, $request);
        } catch (Throwable $exception) {
            Log::error('Failed to track short link click.', [
                'short_link_id' => $shortLink->id,
                'short_code' => $shortLink->short_code,
                'exception' => $exception,
            ]);
        }

        return redirect()->away($shortLink->original_url);
    }
}
