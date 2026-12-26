<?php

namespace App\Http\Controllers;

use App\Moels\Setting;
use App\Models\Chapter;
use Illuminate\Http\Request;
use App\Models\GeneralSetting;
use Illuminate\Support\Carbon;
use App\Models\ConferenceEdition;
use App\Models\ConferenceFaq;
use App\Models\ConferenceSchedule;
use App\Models\ConferenceSpeaker;
use App\Models\Transaction;
use App\Http\Controllers\Controller;

class ConferenceController extends Controller
{
    public function index()
    {
        $edition = activeConferenceEdition();

        return $edition
            ? redirect()->route('conferences.show', $edition->slug)
            : redirect()->route('conferences.index');
    }

    public function archive()
    {
        $currentEdition = activeConferenceEdition();
        $activeConference = $currentEdition ? ConferenceEdition::with(['conferenceplans' => function ($query) {
                $query->where('status', 1)->orderBy('id');
            }])->find($currentEdition->id) : null;

        $editions = ConferenceEdition::query()
            ->when($activeConference, fn ($query) => $query->where('id', '<>', $activeConference->id))
            ->orderByDesc('start_date')
            ->paginate(12);

        return view('frontend.site.conferences.index', compact('activeConference', 'editions'));
    }

    public function show($slug)
    {
        $edition = ConferenceEdition::with(['conferenceplans' => function ($query) {
                $query->where('status', 1)->orderBy('id');
            }])->where('slug', $slug)->firstOrFail();

        $registrationTickerPeople = collect();
        $showRegistrationTicker = ($edition->registration_tickers_enabled ?? true)
            && $this->registrationIsOpen($edition);
        if ($showRegistrationTicker) {
            $registrations = Transaction::query()
                ->with(['user.campus', 'allocationFields'])
                ->where('conference_edition_id', $edition->id)
                ->where('purpose', 'conference')
                ->where('registration_status', 'Complete')
                ->whereNotNull('user_id')
                ->latest('created_at')
                ->get()
                ->unique('user_id')
                ->values();

            // Until this edition has three unique registrants, use a few people
            // from previous conference editions so the ticker is not empty or sparse.
            $fallbackCount = max(0, 3 - $registrations->count());
            if ($fallbackCount > 0) {
                $fallbackUserIds = Transaction::query()
                    ->where('purpose', 'conference')
                    ->where('registration_status', 'Complete')
                    ->whereNotNull('user_id')
                    ->where('conference_edition_id', '<>', $edition->id)
                    ->when($registrations->isNotEmpty(), fn ($query) => $query->whereNotIn('user_id', $registrations->pluck('user_id')))
                    ->select('user_id')
                    ->distinct()
                    ->inRandomOrder()
                    ->limit($fallbackCount)
                    ->pluck('user_id');

                if ($fallbackUserIds->isNotEmpty()) {
                    $fallbackRegistrations = Transaction::query()
                        ->with(['user.campus', 'allocationFields'])
                        ->where('purpose', 'conference')
                        ->where('registration_status', 'Complete')
                        ->where('conference_edition_id', '<>', $edition->id)
                        ->whereIn('user_id', $fallbackUserIds)
                        ->latest('created_at')
                        ->get()
                        ->unique('user_id')
                        ->values();

                    $registrations = $registrations->concat($fallbackRegistrations);
                }
            }

            $chapterIds = $registrations
                ->map(fn ($registration) => $registration->allocationFields->firstWhere('key', 'chapter')?->value)
                ->filter(fn ($id) => is_numeric($id))
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values();
            $chapterNames = $chapterIds->isEmpty()
                ? collect()
                : Chapter::whereIn('id', $chapterIds)->pluck('name', 'id');

            $registrationTickerPeople = $registrations
                ->map(function ($registration) use ($chapterNames) {
                    $name = trim((string) ($registration->user?->name ?? ''));
                    $chapterValue = $registration->allocationFields->firstWhere('key', 'chapter')?->value;
                    $campus = $registration->user?->campus?->name
                        ?? (is_numeric($chapterValue) ? $chapterNames->get((int) $chapterValue) : $chapterValue);

                    return [
                        'name' => $name,
                        'campus' => trim((string) $campus),
                    ];
                })
                ->filter(fn ($person) => $person['name'] !== '' && $person['campus'] !== '')
                ->values();
        }

        $activeEdition = activeConferenceEdition();
        $isRegistrationOpen = $activeEdition && (int) $activeEdition->id === (int) $edition->id;
        $isUpcoming = $edition->start_date && Carbon::parse($edition->start_date)->isFuture();

        $speakerIds = $edition->speaker_ids ?: [];
        $speakers = empty($speakerIds)
            ? collect()
            : ConferenceSpeaker::whereIn('id', $speakerIds)->where('status', 1)->get();

        $faqIds = $edition->faq_ids ?: [];
        $faqs = empty($faqIds)
            ? collect()
            : ConferenceFaq::whereIn('id', $faqIds)->where('status', 1)->orderBy('display_order')->get();

        $schedule = ConferenceSchedule::where('conference_edition_id', $edition->id)
            ->where('status', 1)->orderBy('date')->get();

        $showSpeakerSection = (int) $edition->speaker_section_status === 1
            && $speakers->isNotEmpty();
        $showScheduleSection = $schedule->isNotEmpty();
        $showFaqSection = (int) $edition->faq_section_status === 1;

        return view('frontend.site.conferences.show', compact(
            'edition', 'isRegistrationOpen', 'isUpcoming', 'speakers', 'faqs', 'schedule',
            'showSpeakerSection', 'showScheduleSection', 'showFaqSection', 'registrationTickerPeople',
            'showRegistrationTicker'
        ));
    }

    private function registrationIsOpen(ConferenceEdition $edition): bool
    {
        $today = Carbon::today();

        if ($edition->end_date && Carbon::parse($edition->end_date)->isBefore($today)) {
            return false;
        }

        if ($edition->start_registration && Carbon::parse($edition->start_registration)->isAfter($today)) {
            return false;
        }

        return !$edition->close_registration
            || Carbon::parse($edition->close_registration)->endOfDay()->isFuture();
    }
    
    public function thankyou()
    {
        return view('frontend.conference.thankyou');
    }

    public function  necRegistration()
    {
        $chapters = Chapter::orderBy('name')->get();
        $setting =  $this->conferenceEdition();
        $conference_year = Carbon::parse($setting->start_date)->year;

        return view('frontend.conference.necregistration', compact('conference_year'));
    }
}
