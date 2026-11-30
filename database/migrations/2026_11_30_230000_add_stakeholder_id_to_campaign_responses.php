<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('stakeholder_campaign_responses', 'stakeholder_id')) {
            Schema::table('stakeholder_campaign_responses', function (Blueprint $table) {
                $table->foreignId('stakeholder_id')
                    ->nullable()
                    ->after('campaign_id')
                    ->constrained('stakeholders')
                    ->nullOnDelete();
                $table->index(['campaign_id', 'stakeholder_id']);
            });
        }

        DB::table('stakeholder_campaign_responses')
            ->whereNull('stakeholder_id')
            ->orderBy('id')
            ->chunkById(200, function ($responses) {
                foreach ($responses as $response) {
                    $answers = is_array($response->answers)
                        ? $response->answers
                        : (json_decode($response->answers ?? '{}', true) ?: []);
                    $identity = [
                        'name' => $this->answerEndingIn($answers, 'full-name'),
                        'email' => $this->answerEndingIn($answers, 'email'),
                        'phone' => $this->answerEndingIn($answers, 'phone'),
                    ];

                    $query = DB::table('stakeholders');
                    $hasIdentity = false;
                    foreach ($identity as $column => $value) {
                        if (filled($value)) {
                            $query->where($column, trim((string) $value));
                            $hasIdentity = true;
                        }
                    }

                    foreach ([
                        '__field' => ['table' => 'fields', 'column' => 'field_id'],
                        '__zone' => ['table' => 'zones', 'column' => 'zone_id'],
                        '__chapter' => ['table' => 'chapters', 'column' => 'chapter_id'],
                        '__designation' => ['table' => 'stakeholder_designations', 'column' => 'designation_id'],
                    ] as $answerKey => $definition) {
                        $value = trim((string) ($answers[$answerKey] ?? ''));
                        if ($value === '') {
                            continue;
                        }

                        $ids = DB::table($definition['table'])->where('name', $value)->pluck('id');
                        if ($ids->isEmpty()) {
                            $hasIdentity = false;
                            break;
                        }

                        $query->whereIn($definition['column'], $ids);
                        $hasIdentity = true;
                    }

                    if (! $hasIdentity) {
                        continue;
                    }

                    $matches = $query->limit(2)->pluck('id');
                    if ($matches->count() === 1) {
                        DB::table('stakeholder_campaign_responses')
                            ->where('id', $response->id)
                            ->update(['stakeholder_id' => $matches->first()]);
                    }
                }
            });
    }

    public function down(): void
    {
        if (Schema::hasColumn('stakeholder_campaign_responses', 'stakeholder_id')) {
            Schema::table('stakeholder_campaign_responses', function (Blueprint $table) {
                $table->dropForeign(['stakeholder_id']);
                $table->dropIndex(['campaign_id', 'stakeholder_id']);
                $table->dropColumn('stakeholder_id');
            });
        }
    }

    private function answerEndingIn(array $answers, string $suffix): ?string
    {
        foreach ($answers as $key => $value) {
            if (str_ends_with((string) $key, $suffix) && is_scalar($value)) {
                return trim((string) $value) ?: null;
            }
        }

        return null;
    }
};
