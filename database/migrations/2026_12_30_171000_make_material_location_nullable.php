<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('materials', function (Blueprint $table) {
            $table->string('location')->nullable()->change();
        });
    }

    public function down(): void
    {
        DB::table('materials')->whereNull('location')->update(['location' => '']);

        Schema::table('materials', function (Blueprint $table) {
            $table->string('location')->nullable(false)->change();
        });
    }
};
