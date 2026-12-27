<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conference_volunteer_applications', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('fellowship', 160);
            $table->json('skills');
            $table->text('portfolio')->nullable();
            $table->string('attendance', 3);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conference_volunteer_applications');
    }
};
