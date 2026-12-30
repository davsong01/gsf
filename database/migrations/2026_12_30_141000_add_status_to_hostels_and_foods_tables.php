<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hostels', function (Blueprint $table) {
            $table->string('status')->default('active');
        });

        Schema::table('food', function (Blueprint $table) {
            $table->string('status')->default('active');
        });
    }

    public function down(): void
    {
        Schema::table('hostels', function (Blueprint $table) {
            $table->dropColumn('status');
        });

        Schema::table('food', function (Blueprint $table) {
            $table->dropColumn('status');
        });
    }
};
