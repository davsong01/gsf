<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('stakeholder_appraisal_editions')) {
            Schema::create('stakeholder_appraisal_editions', function (Blueprint $table) {
                $table->id();
                $table->string('name')->unique();
                $table->unsignedSmallInteger('year');
                $table->string('status')->default('open');
                $table->timestamp('opened_at')->nullable();
                $table->timestamp('closed_at')->nullable();
                $table->timestamp('archived_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasColumn('stakeholder_appraisals', 'edition_id')) {
            Schema::table('stakeholder_appraisals', function (Blueprint $table) {
                $table->foreignId('edition_id')->nullable()->after('id')->constrained('stakeholder_appraisal_editions')->nullOnDelete();
            });
        }

        // Existing appraisal rows belong to the first 2026 edition regardless of
        // when this migration is deployed. This migration is also safe to retry
        // after MySQL has applied only some of its DDL statements.
        $edition = DB::table('stakeholder_appraisal_editions')->where('name', 'Appraisal 2026')->first();
        if (! $edition) {
            $editionId = DB::table('stakeholder_appraisal_editions')->insertGetId([
                'name' => 'Appraisal 2026', 'year' => 2026, 'status' => 'open', 'opened_at' => now(),
                'created_at' => now(), 'updated_at' => now(),
            ]);
        } else {
            $editionId = $edition->id;
        }
        DB::table('stakeholder_appraisals')->update(['edition_id' => $editionId]);

        $indexNames = collect(DB::select('SHOW INDEX FROM stakeholder_appraisals'))->pluck('Key_name')->all();
        // Keep a non-unique index for the existing appraisee foreign key before
        // dropping the unique index that previously enforced one appraisal ever.
        if (! in_array('stakeholder_appraisals_appraisee_id_index', $indexNames, true)) {
            Schema::table('stakeholder_appraisals', function (Blueprint $table) {
                $table->index('appraisee_id', 'stakeholder_appraisals_appraisee_id_index');
            });
        }
        if (in_array('stakeholder_appraisals_appraisee_id_unique', $indexNames, true)) {
            Schema::table('stakeholder_appraisals', function (Blueprint $table) {
                $table->dropUnique('stakeholder_appraisals_appraisee_id_unique');
            });
        }
        if (! in_array('appraisal_edition_appraisee_unique', $indexNames, true)) {
            Schema::table('stakeholder_appraisals', function (Blueprint $table) {
                $table->unique(['edition_id', 'appraisee_id'], 'appraisal_edition_appraisee_unique');
            });
        }
    }

    public function down(): void
    {
        Schema::table('stakeholder_appraisals', function (Blueprint $table) {
            $table->dropUnique('appraisal_edition_appraisee_unique');
            $table->dropConstrainedForeignId('edition_id');
            $table->unique('appraisee_id');
        });
        Schema::dropIfExists('stakeholder_appraisal_editions');
    }
};
