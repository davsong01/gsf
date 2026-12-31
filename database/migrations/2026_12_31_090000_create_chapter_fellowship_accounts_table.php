<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chapter_fellowship_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chapter_id')->constrained()->cascadeOnDelete();
            $table->string('bank_name', 120);
            $table->string('account_name', 160);
            $table->string('account_number', 40);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['chapter_id', 'sort_order']);
        });

        if (Schema::hasColumn('chapters', 'fellowship_bank_name')
            && Schema::hasColumn('chapters', 'fellowship_account_name')
            && Schema::hasColumn('chapters', 'fellowship_account_number')) {
            DB::table('chapters')
                ->select('id', 'fellowship_bank_name', 'fellowship_account_name', 'fellowship_account_number')
                ->whereNotNull('fellowship_bank_name')
                ->whereNotNull('fellowship_account_name')
                ->whereNotNull('fellowship_account_number')
                ->orderBy('id')
                ->get()
                ->each(function ($chapter) {
                    $bankName = trim((string) $chapter->fellowship_bank_name);
                    $accountName = trim((string) $chapter->fellowship_account_name);
                    $accountNumber = trim((string) $chapter->fellowship_account_number);

                    if ($bankName === '' || $accountName === '' || $accountNumber === '') {
                        return;
                    }

                    DB::table('chapter_fellowship_accounts')->insert([
                        'chapter_id' => $chapter->id,
                        'bank_name' => $bankName,
                        'account_name' => $accountName,
                        'account_number' => $accountNumber,
                        'sort_order' => 0,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('chapter_fellowship_accounts')
            && Schema::hasColumn('chapters', 'fellowship_bank_name')
            && Schema::hasColumn('chapters', 'fellowship_account_name')
            && Schema::hasColumn('chapters', 'fellowship_account_number')) {
            DB::table('chapter_fellowship_accounts')
                ->orderBy('chapter_id')
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->unique('chapter_id')
                ->each(function ($account) {
                    DB::table('chapters')->where('id', $account->chapter_id)->update([
                        'fellowship_bank_name' => $account->bank_name,
                        'fellowship_account_name' => $account->account_name,
                        'fellowship_account_number' => $account->account_number,
                    ]);
                });
        }

        Schema::dropIfExists('chapter_fellowship_accounts');
    }
};
