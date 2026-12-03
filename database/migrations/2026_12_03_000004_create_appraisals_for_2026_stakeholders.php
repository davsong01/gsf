<?php

use App\Models\Stakeholder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $edition = DB::table('stakeholder_appraisal_editions')->where('name', 'Appraisal 2026')->first();
        if (! $edition) return;

        Stakeholder::query()->whereHas('role', fn ($query) => $query->where('slug', '!=', 'chapter-representative'))
            ->select('id')->chunkById(500, function ($stakeholders) use ($edition) {
                $now = now();
                DB::table('stakeholder_appraisals')->insertOrIgnore($stakeholders->map(fn ($stakeholder) => [
                    'edition_id' => $edition->id,
                    'appraisee_id' => $stakeholder->id,
                    'self_status' => 'draft',
                    'evaluation_status' => 'draft',
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->all());
            });
    }

    public function down(): void
    {
        // Preserve the appraisal records created for the initial edition.
    }
};
