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
        if (Schema::hasColumn('short_links', 'code') && ! Schema::hasColumn('short_links', 'short_code')) {
            Schema::table('short_links', function (Blueprint $table) {
                $table->renameColumn('code', 'short_code');
            });
        }

        Schema::table('short_links', function (Blueprint $table) {
            if (! Schema::hasColumn('short_links', 'title')) {
                $table->string('title')->nullable()->after('short_code');
            }

            if (! Schema::hasColumn('short_links', 'last_clicked_at')) {
                $table->timestamp('last_clicked_at')->nullable()->after('is_active');
            }

            if (! Schema::hasColumn('short_links', 'expires_at')) {
                $table->timestamp('expires_at')->nullable()->after('last_clicked_at');
            }

            if (! Schema::hasColumn('short_links', 'deleted_at')) {
                $table->softDeletes()->after('updated_at');
            }
        });

        $clicksCountColumn = collect(Schema::getColumns('short_links'))->firstWhere('name', 'clicks_count');

        if (
            $clicksCountColumn !== null
            && DB::connection()->getDriverName() !== 'sqlite'
            && ! str_contains((string) $clicksCountColumn['type'], 'bigint')
        ) {
            Schema::table('short_links', function (Blueprint $table) {
                $table->unsignedBigInteger('clicks_count')->default(0)->change();
            });
        }

        $shortCodeColumn = collect(Schema::getColumns('short_links'))->firstWhere('name', 'short_code');

        if (
            $shortCodeColumn !== null
            && DB::connection()->getDriverName() !== 'sqlite'
            && (string) $shortCodeColumn['type'] !== 'varchar(32)'
        ) {
            Schema::table('short_links', function (Blueprint $table) {
                $table->string('short_code', 32)->change();
            });
        }

        if (! $this->hasIndex('short_links', 'short_links_user_id_index')) {
            Schema::table('short_links', function (Blueprint $table) {
                $table->index('user_id');
            });
        }

        if (! $this->hasIndex('short_links', 'short_links_is_active_index')) {
            Schema::table('short_links', function (Blueprint $table) {
                $table->index('is_active');
            });
        }

        if (! $this->hasIndex('short_links', 'short_links_created_at_index')) {
            Schema::table('short_links', function (Blueprint $table) {
                $table->index('created_at');
            });
        }

        Schema::table('link_clicks', function (Blueprint $table) {
            if (! Schema::hasColumn('link_clicks', 'user_agent')) {
                $table->text('user_agent')->nullable()->after('ip_address');
            }

            if (! Schema::hasColumn('link_clicks', 'referer')) {
                $table->text('referer')->nullable()->after('user_agent');
            }

            if (! Schema::hasColumn('link_clicks', 'created_at')) {
                $table->timestamps();
            }
        });

        if (! $this->hasIndex('link_clicks', 'link_clicks_short_link_id_index')) {
            Schema::table('link_clicks', function (Blueprint $table) {
                $table->index('short_link_id');
            });
        }

        if (! $this->hasIndex('link_clicks', 'link_clicks_clicked_at_index')) {
            Schema::table('link_clicks', function (Blueprint $table) {
                $table->index('clicked_at');
            });
        }

        if (! $this->hasIndex('link_clicks', 'link_clicks_ip_address_index')) {
            Schema::table('link_clicks', function (Blueprint $table) {
                $table->index('ip_address');
            });
        }

        DB::table('short_links')
            ->select('id')
            ->orderBy('id')
            ->cursor()
            ->each(function (object $shortLink): void {
                $lastClickedAt = DB::table('link_clicks')
                    ->where('short_link_id', $shortLink->id)
                    ->max('clicked_at');

                DB::table('short_links')
                    ->where('id', $shortLink->id)
                    ->update([
                        'clicks_count' => DB::table('link_clicks')
                            ->where('short_link_id', $shortLink->id)
                            ->count(),
                        'last_clicked_at' => $lastClickedAt,
                    ]);
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('link_clicks', function (Blueprint $table) {
            if (Schema::hasColumn('link_clicks', 'user_agent')) {
                $table->dropColumn('user_agent');
            }

            if (Schema::hasColumn('link_clicks', 'referer')) {
                $table->dropColumn('referer');
            }

            if (Schema::hasColumn('link_clicks', 'created_at')) {
                $table->dropTimestamps();
            }
        });

        Schema::table('short_links', function (Blueprint $table) {
            if (Schema::hasColumn('short_links', 'title')) {
                $table->dropColumn('title');
            }

            if (Schema::hasColumn('short_links', 'last_clicked_at')) {
                $table->dropColumn('last_clicked_at');
            }

            if (Schema::hasColumn('short_links', 'expires_at')) {
                $table->dropColumn('expires_at');
            }

            if (Schema::hasColumn('short_links', 'deleted_at')) {
                $table->dropSoftDeletes();
            }
        });

        if (Schema::hasColumn('short_links', 'short_code') && ! Schema::hasColumn('short_links', 'code')) {
            Schema::table('short_links', function (Blueprint $table) {
                $table->renameColumn('short_code', 'code');
            });
        }
    }

    private function hasIndex(string $table, string $name): bool
    {
        return collect(Schema::getIndexes($table))->contains(fn (array $index): bool => $index['name'] === $name);
    }
};
