<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            return;
        }
        foreach (['stakeholder_campaigns', 'stakeholder_campaign_responses', 'stakeholder_campaign_questions', 'nominations', 'nomination_offices', 'nomination_credentials', 'nomination_choices'] as $tableName) {
            if (! Schema::hasTable($tableName)) {
                continue;
            }
            $column = DB::table('information_schema.COLUMNS')
                ->where('TABLE_SCHEMA', DB::connection()->getDatabaseName())
                ->where('TABLE_NAME', $tableName)->where('COLUMN_NAME', 'id')->first();
            if (! $column || str_contains($column->EXTRA, 'auto_increment')) {
                continue;
            }
            $type = strtolower($column->COLUMN_TYPE);
            if (! preg_match('/^(tinyint|smallint|mediumint|int|bigint)(\(\d+\))?( unsigned)?$/', $type)) {
                throw new RuntimeException('Unexpected ID column type on '.$tableName);
            }
            $indexes = collect(DB::select("SHOW INDEX FROM `{$tableName}`"));
            if (! $indexes->contains(fn ($index) => $index->Column_name === 'id' && (int) $index->Seq_in_index === 1)) {
                Schema::table($tableName, fn (Blueprint $table) => $table->unique('id'));
            }
            // Retain the existing integer type and values while changing only
            // automatic numbering; other tables may already reference this ID.
            $checks = (int) DB::selectOne('SELECT @@SESSION.FOREIGN_KEY_CHECKS AS enabled')->enabled;
            try {
                DB::statement('SET SESSION FOREIGN_KEY_CHECKS=0');
                DB::statement("ALTER TABLE `{$tableName}` MODIFY `id` {$type} NOT NULL AUTO_INCREMENT");
            } finally {
                DB::statement('SET SESSION FOREIGN_KEY_CHECKS='.$checks);
            }
        }
    }

    public function down(): void
    {
        // Preserve automatic IDs, which the original table definitions require.
    }
};
