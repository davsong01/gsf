<?php

namespace App\Http\Controllers;

use App\Models\Chapter;
use App\Models\ConferenceVolunteerApplication;
use App\Services\EmailService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ConferenceVolunteerController extends Controller
{
    public function create(): View
    {
        $whatsappUrl = config('services.conference_volunteers.whatsapp_invite_url');

        return view('frontend.site.conferences.volunteer', [
            'fields' => ConferenceVolunteerApplication::FIELDS,
            'chapters' => $this->chapterNames(),
            'whatsappInviteUrl' => is_string($whatsappUrl)
                && Str::isUrl($whatsappUrl, ['https'])
                && parse_url($whatsappUrl, PHP_URL_HOST) === 'chat.whatsapp.com'
                && trim(parse_url($whatsappUrl, PHP_URL_PATH) ?? '', '/') !== ''
                    ? $whatsappUrl
                    : null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $chapters = $this->chapterNames();
        $rules = [];
        $attributes = [];
        foreach (ConferenceVolunteerApplication::FIELDS as $key => $field) {
            $attributes[$key] = strtolower($field['label']);
            $presence = $field['required'] ? 'required' : 'nullable';

            if ($field['type'] === 'checkbox') {
                $rules[$key] = [$presence, 'array', 'min:1', 'max:'.count($field['options'])];
                $rules[$key.'.*'] = ['required', 'string', 'distinct', Rule::in(array_keys($field['options']))];
            } elseif ($field['type'] === 'chapter') {
                $rules[$key] = [
                    'bail', $presence, 'string',
                    function ($attribute, $value, $fail) use ($chapters) {
                        if ($value !== 'other' && ! $chapters->has($value)) {
                            $fail('Select a chapter from the list or choose Other.');
                        }
                    },
                ];
                $rules[$key.'_other'] = ['exclude_unless:'.$key.',other', 'required', 'string', 'max:'.$field['max']];
                $attributes[$key.'_other'] = 'assembly name';
            } elseif ($field['type'] === 'radio') {
                $rules[$key] = [$presence, 'string', Rule::in(array_keys($field['options']))];
            } else {
                $rules[$key] = [$presence, 'string', 'max:'.$field['max'], ...($field['rules'] ?? [])];
            }
        }

        $payload = $request->validate($rules, [
            'skills.required' => 'Choose one skill.',
            'skills.in' => 'Choose a skill from the options provided.',
            'phone.regex' => 'Enter a valid phone number, including the country code if applicable.',
            'fellowship.required' => 'Select a chapter or choose Other.',
            'fellowship_other.required' => 'Enter the name of your assembly.',
        ], $attributes);

        foreach (ConferenceVolunteerApplication::FIELDS as $key => $field) {
            if ($field['type'] === 'checkbox' && isset($payload[$key])) {
                $payload[$key] = array_values($payload[$key]);
            } elseif ($field['type'] === 'chapter') {
                $payload[$key] = $payload[$key] === 'other'
                    ? $payload[$key.'_other']
                    : $chapters->get($payload[$key]);
                unset($payload[$key.'_other']);
            }
        }

        DB::transaction(function () use ($payload) {
            $application = ConferenceVolunteerApplication::create(['payload' => $payload]);

            EmailService::logEmail([
                'type' => 'generic',
                'recipient' => 'gsfnationalpublicity@gmail.com',
                'subject' => 'New GSF conference volunteer application #'.$application->id,
                'content' => view('emails.conference-volunteer', [
                    'application' => $application,
                    'fields' => ConferenceVolunteerApplication::fieldLabels([$application]),
                ])->render(),
            ]);
        });

        return redirect()->route('conference.volunteers.create')
            ->withFragment('volunteer-application')
            ->with('volunteer_success', true);
    }

    private function chapterNames(): Collection
    {
        return Chapter::actualCampus()->orderBy('name')->pluck('name', 'id');
    }
}
