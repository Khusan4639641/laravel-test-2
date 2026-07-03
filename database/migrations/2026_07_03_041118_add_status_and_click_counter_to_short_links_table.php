<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('short_links', 'is_active') || ! Schema::hasColumn('short_links', 'clicks_count')) {
            Schema::table('short_links', function (Blueprint $table) {
                if (! Schema::hasColumn('short_links', 'is_active')) {
                    $table->boolean('is_active')->default(true)->after('original_url');
                }

                if (! Schema::hasColumn('short_links', 'clicks_count')) {
                    $table->unsignedBigInteger('clicks_count')->default(0)->after('is_active');
                }
            });
        }

        DB::table('short_links')
            ->select('id')
            ->orderBy('id')
            ->cursor()
            ->each(function (object $shortLink): void {
                DB::table('short_links')
                    ->where('id', $shortLink->id)
                    ->update([
                        'clicks_count' => DB::table('link_clicks')
                            ->where('short_link_id', $shortLink->id)
                            ->count(),
                    ]);
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('short_links', function (Blueprint $table) {
            if (Schema::hasColumn('short_links', 'is_active')) {
                $table->dropColumn('is_active');
            }

            if (Schema::hasColumn('short_links', 'clicks_count')) {
                $table->dropColumn('clicks_count');
            }
        });
    }
};
