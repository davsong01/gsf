<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('nomination_credentials', function (Blueprint $table) {
            if (! Schema::hasColumn('nomination_credentials', 'participant_name')) {
                $table->string('participant_name')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('nomination_credentials', fn (Blueprint $table) => $table->dropColumn('participant_name'));
    }
};
