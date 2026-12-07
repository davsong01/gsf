<?php

namespace App\Services;

use App\Models\Nomination;
use App\Models\NominationCredential;
use App\Models\StakeholderCampaignResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class NominationService
{
    public function issue(StakeholderCampaignResponse $response): array
    {
        if (! $response->campaign->enable_nomination_access || ! $response->respondent_email) {
            return [];
        }
        $links = [];
        foreach (Nomination::whereIn('status', ['draft', 'published'])->where('closes_at', '>', now())->whereHas('campaigns', fn ($q) => $q->where('stakeholder_campaigns.id', $response->campaign_id))->get() as $nomination) {
            $code = Str::upper(Str::random(24));
            $credential = NominationCredential::firstOrCreate(['nomination_id' => $nomination->id, 'email' => strtolower(trim($response->respondent_email))], ['campaign_response_id' => $response->id, 'participant_name' => $this->registrantName($response), 'secret' => $code, 'secret_hash' => hash('sha256', $code)]);
            $qr = new \SimpleSoftwareIO\QrCode\Generator;
            $url = route('nominations.public', ['slug' => $nomination->slug, 'code' => $credential->secret]);
            $links[] = ['title' => $nomination->title, 'code' => $credential->secret, 'url' => $url];
            try {
                $directory = storage_path('app/nomination-qrs');
                File::ensureDirectoryExists($directory);
                $qrPath = $directory.'/'.$credential->id.'.svg';
                File::put($qrPath, (string) $qr->format('svg')->size(300)->generate($url));
                EmailService::logEmail([
                    'type' => 'nomination_access',
                    'recipient' => $credential->email,
                    'subject' => 'Your nomination access: '.$nomination->title,
                    'content' => view('emails.nomination-access', ['nomination' => $nomination, 'code' => $credential->secret, 'url' => $url])->render(),
                    'attachments' => [$qrPath],
                ]);
            } catch (\Throwable $e) {
                Log::error('Nomination credential email logging failed', ['credential_id' => $credential->id, 'error' => $e->getMessage()]);
            }
        }

        return $links;
    }

    public function registrantName(StakeholderCampaignResponse $response): ?string
    {
        $question = $response->campaign->questions->first(fn ($question) => str_contains(strtolower($question->label), 'name'));
        $answer = $question ? data_get($response->answers ?? [], $question->slug) : null;
        if (is_string($answer) && trim($answer) !== '') {
            return mb_substr(trim($answer), 0, 255);
        }

        return $response->stakeholder?->name;
    }

    public function populateParticipantName(NominationCredential $credential): void
    {
        if (! $credential->participant_name && $credential->campaign_response_id) {
            $response = StakeholderCampaignResponse::find($credential->campaign_response_id);
            $name = $response ? $this->registrantName($response) : null;
            if ($name) {
                $credential->update(['participant_name' => $name]);
            }
        }
    }

    public static function allowed(string $permission): bool
    {
        // Keep the web administrator and stakeholder identities separate.
        // The default guard can be switched to `stakeholder` by middleware,
        // where `role` is a StakeholderRole model rather than the web user's
        // numeric role value.
        $admin = auth('web')->user();
        if ($admin) {
            $role = $admin->getAttribute('role');
            $isAdmin = is_scalar($role) && (string) $role === '1';

            $adminPermissions = $admin->getAttribute('permissions') ?? [];
            $hasPermission = collect(is_array($adminPermissions) ? $adminPermissions : [$adminPermissions])
                ->contains(function ($granted) use ($permission) {
                    if (is_object($granted)) {
                        $granted = $granted->slug ?? $granted->permission ?? null;
                    } elseif (is_array($granted)) {
                        $granted = $granted['slug'] ?? $granted['permission'] ?? null;
                    }

                    return is_scalar($granted) && (string) $granted === $permission;
                });

            if ($isAdmin || $hasPermission) {
                return true;
            }
        }

        $stakeholder = auth('stakeholder')->user();

        return $stakeholder && collect($stakeholder->permissions())->contains(fn ($p) => in_array($p->slug, [$permission, 'nominations-manage'], true));
    }
}
