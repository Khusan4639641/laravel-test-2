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
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('short_links', 'short_code') && DB::connection()->getDriverName() !== 'sqlite') {
            Schema::table('short_links', function (Blueprint $table) {
                $table->string('short_code', 12)->change();
            });
        }
    }
};
