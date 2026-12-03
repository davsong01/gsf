<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('stakeholder_appraisal_editions')
            || ! Schema::hasColumn('stakeholder_appraisals', 'edition_id')) {
            return;
        }

        $edition = DB::table('stakeholder_appraisal_editions')->where('name', 'Appraisal 2026')->first();
        if (! $edition) {
            $id = DB::table('stakeholder_appraisal_editions')->insertGetId([
                'name' => 'Appraisal 2026', 'year' => 2026, 'status' => 'open', 'opened_at' => now(),
                'created_at' => now(), 'updated_at' => now(),
            ]);
        } else {
            $id = $edition->id;
            DB::table('stakeholder_appraisal_editions')->where('id', $id)->update([
                'year' => 2026,
                'updated_at' => now(),
            ]);
        }

        // All records present before edition management was introduced are the
        // first appraisal cycle and should be grouped under the 2026 edition.
        DB::table('stakeholder_appraisals')->update(['edition_id' => $id]);

        $indexes = collect(DB::select('SHOW INDEX FROM stakeholder_appraisals'))->pluck('Key_name')->all();
        if (! in_array('stakeholder_appraisals_appraisee_id_index', $indexes, true)) {
            Schema::table('stakeholder_appraisals', function (Blueprint $table) {
                $table->index('appraisee_id', 'stakeholder_appraisals_appraisee_id_index');
            });
        }
        if (in_array('stakeholder_appraisals_appraisee_id_unique', $indexes, true)) {
            Schema::table('stakeholder_appraisals', function (Blueprint $table) {
                $table->dropUnique('stakeholder_appraisals_appraisee_id_unique');
            });
        }
        if (! in_array('appraisal_edition_appraisee_unique', $indexes, true)) {
            Schema::table('stakeholder_appraisals', function (Blueprint $table) {
                $table->unique(['edition_id', 'appraisee_id'], 'appraisal_edition_appraisee_unique');
            });
        }
    }

    public function down(): void
    {
        // Keep records in the 2026 edition on rollback to avoid detaching them
        // from their appraisal history.
    }
};
