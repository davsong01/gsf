<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Some local database imports omit indexes required by foreign keys.
        if (DB::connection()->getDriverName() === 'mysql') {
            foreach (['stakeholders', 'stakeholder_campaigns', 'stakeholder_campaign_responses', 'stakeholder_permissions'] as $referencedTable) {
                $engine = DB::table('information_schema.TABLES')->where('TABLE_SCHEMA', DB::connection()->getDatabaseName())->where('TABLE_NAME', $referencedTable)->value('ENGINE');
                if ($engine && $engine !== 'InnoDB') {
                    DB::statement("ALTER TABLE `{$referencedTable}` ENGINE=InnoDB");
                }
                $indexes = collect(DB::select("SHOW INDEX FROM `{$referencedTable}`"));
                if (! $indexes->contains(fn ($index) => $index->Column_name === 'id' && (int) $index->Seq_in_index === 1)) {
                    Schema::table($referencedTable, fn (Blueprint $table) => $table->unique('id'));
                }
            }
        }
        if (! Schema::hasTable('nominations')) {
            Schema::create('nominations', function (Blueprint $t) {
                $t->id();
                $t->string('title');
                $t->string('slug')->unique();
                $t->unsignedSmallInteger('year');
                $t->text('description')->nullable();
                $t->text('instructions')->nullable();
                $t->dateTime('opens_at');
                $t->dateTime('closes_at');
                $t->string('status')->default('draft');
                $t->timestamps();
            });
        }
        if (! Schema::hasTable('nomination_campaign')) {
            Schema::create('nomination_campaign', function (Blueprint $t) {
                $t->foreignId('nomination_id')->constrained()->cascadeOnDelete();
                $t->foreignId('campaign_id')->constrained('stakeholder_campaigns')->cascadeOnDelete();
                $t->unique(['nomination_id', 'campaign_id']);
            });
        }
        if (! Schema::hasTable('nomination_offices')) {
            Schema::create('nomination_offices', function (Blueprint $t) {
                $t->id();
                $t->foreignId('nomination_id')->constrained()->cascadeOnDelete();
                $t->string('title');
                $t->foreignId('incumbent_id')->nullable()->constrained('stakeholders')->nullOnDelete();
                $t->json('candidate_ids');
                $t->string('incumbent_name')->nullable();
                $t->string('incumbent_photo')->nullable();
                $t->timestamps();
            });
        }
        if (! Schema::hasTable('nomination_credentials')) {
            Schema::create('nomination_credentials', function (Blueprint $t) {
                $t->id();
                $t->foreignId('nomination_id')->constrained()->cascadeOnDelete();
                $t->foreignId('campaign_response_id')->nullable()->constrained('stakeholder_campaign_responses')->nullOnDelete();
                $t->string('email');
                $t->text('secret');
                $t->string('secret_hash', 64)->unique();
                $t->timestamp('last_submitted_at')->nullable();
                $t->timestamps();
                $t->unique(['nomination_id', 'email']);
            });
        }
        if (! Schema::hasTable('nomination_choices')) {
            Schema::create('nomination_choices', function (Blueprint $t) {
                $t->id();
                $t->foreignId('credential_id')->constrained('nomination_credentials')->cascadeOnDelete();
                $t->foreignId('office_id')->constrained('nomination_offices')->cascadeOnDelete();
                $t->foreignId('candidate_id')->constrained('stakeholders');
                $t->string('candidate_name');
                $t->timestamps();
                $t->unique(['credential_id', 'office_id']);
            });
        }
        // Resume any foreign-key DDL interrupted by a partially applied migration.
        if (DB::connection()->getDriverName() === 'mysql') {
            foreach ([
                ['nomination_offices', 'incumbent_id', 'stakeholders', 'set null'],
                ['nomination_offices', 'nomination_id', 'nominations', 'cascade'],
                ['nomination_credentials', 'campaign_response_id', 'stakeholder_campaign_responses', 'set null'],
                ['nomination_credentials', 'nomination_id', 'nominations', 'cascade'],
                ['nomination_choices', 'credential_id', 'nomination_credentials', 'cascade'],
                ['nomination_choices', 'office_id', 'nomination_offices', 'cascade'],
                ['nomination_choices', 'candidate_id', 'stakeholders', 'restrict'],
            ] as [$tableName, $column, $target, $onDelete]) {
                $exists = DB::table('information_schema.KEY_COLUMN_USAGE')
                    ->where('TABLE_SCHEMA', DB::connection()->getDatabaseName())
                    ->where('TABLE_NAME', $tableName)->where('COLUMN_NAME', $column)
                    ->whereNotNull('REFERENCED_TABLE_NAME')->exists();
                if (! $exists) {
                    Schema::table($tableName, fn (Blueprint $table) => $table->foreign($column)->references('id')->on($target)->onDelete($onDelete));
                }
            }
        }
        if (DB::connection()->getDriverName() === 'mysql') {
            foreach ([
                ['nominations', ['slug'], 'nominations_slug_unique'],
                ['nomination_campaign', ['nomination_id', 'campaign_id'], 'nomination_campaign_nomination_id_campaign_id_unique'],
                ['nomination_credentials', ['secret_hash'], 'nomination_credentials_secret_hash_unique'],
                ['nomination_credentials', ['nomination_id', 'email'], 'nomination_credentials_nomination_id_email_unique'],
                ['nomination_choices', ['credential_id', 'office_id'], 'nomination_choices_credential_id_office_id_unique'],
            ] as [$tableName, $columns, $indexName]) {
                if (! collect(DB::select("SHOW INDEX FROM `{$tableName}`"))->contains('Key_name', $indexName)) {
                    Schema::table($tableName, fn (Blueprint $table) => $table->unique($columns, $indexName));
                }
            }
        }
        if (! Schema::hasColumn('stakeholder_campaigns', 'enable_nomination_access')) {
            Schema::table('stakeholder_campaigns', fn (Blueprint $t) => $t->boolean('enable_nomination_access')->default(false));
        }
        if (DB::connection()->getDriverName() === 'mysql') {
            $idColumn = DB::table('information_schema.COLUMNS')->where('TABLE_SCHEMA', DB::connection()->getDatabaseName())->where('TABLE_NAME', 'stakeholder_permissions')->where('COLUMN_NAME', 'id')->first();
            if ($idColumn && ! str_contains($idColumn->EXTRA, 'auto_increment')) {
                DB::statement('ALTER TABLE `stakeholder_permissions` MODIFY `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT');
            }
        }
        foreach (['nominations-view' => 'View nomination results', 'nominations-manage' => 'Manage nominations'] as $slug => $name) {
            DB::table('stakeholder_permissions')->updateOrInsert(['slug' => $slug], ['name' => $name, 'type' => 'action', 'description' => 'Nominations', 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('nomination_choices');
        Schema::dropIfExists('nomination_credentials');
        Schema::dropIfExists('nomination_offices');
        Schema::dropIfExists('nomination_campaign');
        Schema::dropIfExists('nominations');
        Schema::table('stakeholder_campaigns', fn (Blueprint $t) => $t->dropColumn('enable_nomination_access'));
    }
};
