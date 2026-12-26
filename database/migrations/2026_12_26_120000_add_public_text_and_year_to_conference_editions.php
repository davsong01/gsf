<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('conference_editions', function (Blueprint $table) {
            if (!Schema::hasColumn('conference_editions', 'conference_year')) {
                $table->unsignedSmallInteger('conference_year')->nullable();
            }
            if (!Schema::hasColumn('conference_editions', 'hero_description')) {
                $table->text('hero_description')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('conference_editions', function (Blueprint $table) {
            if (Schema::hasColumn('conference_editions', 'hero_description')) {
                $table->dropColumn('hero_description');
            }
            if (Schema::hasColumn('conference_editions', 'conference_year')) {
                $table->dropColumn('conference_year');
            }
        });
    }
};
