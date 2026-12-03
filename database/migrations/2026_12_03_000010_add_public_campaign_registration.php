<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('stakeholder_campaigns', 'allow_public_registration')) {
            Schema::table('stakeholder_campaigns', function (Blueprint $table) {
                // Public registration must be enabled explicitly per campaign.
                $table->boolean('allow_public_registration')->default(false);
            });
        }
    }

    public function down(): void
    {
        Schema::table('stakeholder_campaigns', fn (Blueprint $table) => $table->dropColumn('allow_public_registration'));
    }
};
