<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('nominations', function (Blueprint $table) {
            if (! Schema::hasColumn('nominations', 'office_role_ids')) {
                $table->json('office_role_ids')->nullable();
            }
            if (! Schema::hasColumn('nominations', 'nominee_role_ids')) {
                $table->json('nominee_role_ids')->nullable();
            }
        });
        Schema::table('nomination_offices', function (Blueprint $table) {
            if (! Schema::hasColumn('nomination_offices', 'enabled')) {
                $table->boolean('enabled')->default(true);
            }
        });
    }

    public function down(): void
    {
        Schema::table('nomination_offices', fn (Blueprint $table) => $table->dropColumn('enabled'));
        Schema::table('nominations', fn (Blueprint $table) => $table->dropColumn(['office_role_ids', 'nominee_role_ids']));
    }
};
