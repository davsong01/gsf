<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('stakeholder_campaigns', 'audiences')) {
            Schema::table('stakeholder_campaigns', function (Blueprint $table) {
                $table->json('audiences')->nullable()->after('status');
            });
        }

        if (! Schema::hasColumn('stakeholder_campaign_responses', 'respondent_email')) {
            Schema::table('stakeholder_campaign_responses', function (Blueprint $table) {
                $table->string('respondent_email', 255)->nullable()->after('stakeholder_id');
            });
        }

        foreach (DB::table('stakeholder_campaign_responses')->distinct()->pluck('campaign_id') as $campaignId) {
            $seenEmails = [];
            $responses = DB::table('stakeholder_campaign_responses')
                ->where('campaign_id', $campaignId)
                ->orderByDesc('submitted_at')
                ->orderByDesc('id')
                ->get();

            foreach ($responses as $response) {
                $answers = is_array($response->answers)
                    ? $response->answers
                    : (json_decode($response->answers ?? '{}', true) ?: []);
                $email = null;
                foreach ($answers as $key => $value) {
                    $candidate = is_scalar($value) ? strtolower(trim((string) $value)) : '';
                    if (str_contains((string) $key, 'email') && filter_var($candidate, FILTER_VALIDATE_EMAIL)) {
                        $email = $candidate;
                        break;
                    }
                }

                if (! $email) {
                    continue;
                }

                if (isset($seenEmails[$email])) {
                    // Keep legacy duplicate rows for audit, but leave them out of the unique email index.
                    DB::table('stakeholder_campaign_responses')->where('id', $response->id)->update(['respondent_email' => null]);
                    continue;
                }

                $seenEmails[$email] = true;
                DB::table('stakeholder_campaign_responses')->where('id', $response->id)->update(['respondent_email' => $email]);
            }
        }

        Schema::table('stakeholder_campaign_responses', function (Blueprint $table) {
            $table->unique(['campaign_id', 'respondent_email'], 'campaign_responses_campaign_email_unique');
        });
    }

    public function down(): void
    {
        if (Schema::hasColumn('stakeholder_campaign_responses', 'respondent_email')) {
            Schema::table('stakeholder_campaign_responses', function (Blueprint $table) {
                $table->dropUnique('campaign_responses_campaign_email_unique');
                $table->dropColumn('respondent_email');
            });
        }

        if (Schema::hasColumn('stakeholder_campaigns', 'audiences')) {
            Schema::table('stakeholder_campaigns', function (Blueprint $table) {
                $table->dropColumn('audiences');
            });
        }
    }
};
