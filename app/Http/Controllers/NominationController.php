<?php

namespace App\Http\Controllers;

use App\Models\Nomination;
use App\Models\Stakeholder;
use App\Models\StakeholderCampaign;
use App\Models\StakeholderRole;
use App\Services\NominationGroupService;
use App\Services\NominationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class NominationController extends Controller
{
    private function authorizeManagement(): void
    {
        abort_unless(NominationService::allowed('nominations-manage'), 403);
    }

    public function index()
    {
        abort_unless(NominationService::allowed('nominations-view') || NominationService::allowed('nominations-manage'), 403);

        return view('admin.nominations.index', ['nominations' => Nomination::withCount(['offices', 'credentials'])->latest()->get()]);
    }

    public function create()
    {
        $this->authorizeManagement();

        return $this->form(new Nomination);
    }

    public function duplicate(Nomination $nomination)
    {
        $this->authorizeManagement();
        $copy = app(\App\Services\FormDuplicationService::class)->nomination($nomination);

        return redirect()->route('nominations.edit', $copy)->with('message', 'Nomination settings copied to a new draft. Review its year, dates and linked campaigns before publishing.');
    }

    public function edit(Nomination $nomination)
    {
        $this->authorizeManagement();

        return $this->form($nomination);
    }

    private function form(Nomination $nomination)
    {
        return view('admin.nominations.form', ['nomination' => $nomination, 'campaigns' => StakeholderCampaign::orderBy('title')->get(), 'groups' => StakeholderRole::orderBy('name')->get(), 'groupCounts' => Stakeholder::selectRaw('role_id, count(*) as total')->groupBy('role_id')->pluck('total', 'role_id')]);
    }

    public function store(Request $request)
    {
        return $this->save($request, new Nomination);
    }

    public function update(Request $request, Nomination $nomination)
    {
        return $this->save($request, $nomination);
    }

    private function save(Request $request, Nomination $nomination)
    {
        $this->authorizeManagement();
        if (blank($request->input('slug'))) {
            $request->merge(['slug' => \Illuminate\Support\Str::slug($request->input('title', ''))]);
        }
        $request->merge(['nominee_role_ids' => $request->input('office_role_ids', [])]);
        $data = $request->validate([
            'title' => 'required|string|max:255', 'slug' => ['required', 'alpha_dash', 'max:200', Rule::unique('nominations')->ignore($nomination->id)],
            'year' => 'required|integer|min:2000|max:2200', 'description' => 'nullable|string', 'instructions' => 'nullable|string',
            'opens_at' => 'required|date', 'closes_at' => 'required|date|after:opens_at', 'status' => 'required|in:draft,published,closed,archived',
            'campaign_ids' => 'required|array|min:1', 'campaign_ids.*' => 'integer|exists:stakeholder_campaigns,id',
            'office_role_ids' => 'required|array|min:1', 'office_role_ids.*' => 'integer|exists:stakeholder_roles,id',
            'nominee_role_ids' => 'required|array|min:1', 'nominee_role_ids.*' => 'integer|exists:stakeholder_roles,id',
        ]);
        DB::transaction(function () use ($data, $nomination) {
            $nomination->fill(collect($data)->except(['campaign_ids'])->all())->save();
            $nomination->campaigns()->sync($data['campaign_ids']);
            app(NominationGroupService::class)->sync($nomination);
        });

        return redirect()->route('nominations.index')->with('message', 'Nomination edition saved. Campaign credential protection is optional.');
    }

    public function results(Nomination $nomination)
    {
        abort_unless(NominationService::allowed('nominations-view') || NominationService::allowed('nominations-manage'), 403);

        return view('admin.nominations.results', ['nomination' => $nomination, ...app(\App\Services\NominationResultsService::class)->data($nomination)]);
    }

    public function participant(Nomination $nomination, int $credential)
    {
        abort_unless(NominationService::allowed('nominations-view') || NominationService::allowed('nominations-manage'), 403);
        $participant = $nomination->credentials()->with('choices')->findOrFail($credential);
        app(NominationService::class)->populateParticipantName($participant);
        $offices = $nomination->offices()->get();
        $nominees = Stakeholder::withTrashed()->with('user')->whereIn('id', $participant->choices->pluck('candidate_id'))->get()->keyBy('id');

        return view('admin.nominations.participant', compact('nomination', 'participant', 'offices', 'nominees'));
    }

    public function exportSummary(Nomination $nomination)
    {
        abort_unless(NominationService::allowed('nominations-view') || NominationService::allowed('nominations-manage'), 403);
        $rows = app(\App\Services\NominationResultsService::class)->summaryRows($nomination);
        $rows = array_map(function ($row) {
            foreach (['Office', 'Most nominated'] as $column) {
                if (preg_match('/^[\s]*[=+@-]/u', $row[$column])) {
                    $row[$column] = "'".$row[$column];
                }
            }

            return $row;
        }, $rows);

        return \App\Services\ExcelService::download(
            $rows,
            ['Office', 'Total nominations', 'Most nominated', 'Nominations per leading nominee'],
            'nomination-summary-'.\Illuminate\Support\Str::slug($nomination->title).'-'.now()->format('Y-m-d_His').'.xlsx'
        );
    }

    public function deleteSubmission(Nomination $nomination, int $credential)
    {
        $this->authorizeManagement();
        DB::transaction(function () use ($nomination, $credential) {
            $nomination = Nomination::lockForUpdate()->findOrFail($nomination->id);
            $participant = $nomination->credentials()->lockForUpdate()->findOrFail($credential);
            $participant->choices()->delete();
            $participant->update(['last_submitted_at' => null]);
        });

        return redirect()->route('nominations.results', $nomination)
            ->with('message', 'Submission deleted and nomination totals updated. The participant can submit again while nominations are open.');
    }

    public function show(Request $request, string $slug)
    {
        $nomination = Nomination::whereSlug($slug)->firstOrFail();
        $requiresCredentials = $nomination->requiresCredentials();
        if ($request->filled('code')) {
            $credential = $nomination->credentials()->where('secret_hash', hash('sha256', strtoupper(trim($request->string('code')))))->first();
            if (! $credential || ($requiresCredentials && ! $credential->campaign_response_id)) {
                return redirect()->route('nominations.public', $slug)->withErrors(['code' => 'Invalid nomination code.']);
            }
            app(NominationService::class)->populateParticipantName($credential);
            $request->session()->put('nomination_access.'.$nomination->id, $credential->id);

            return redirect()->route('nominations.public', $slug);
        }
        $credential = $nomination->credentials()->with('choices')->find($request->session()->get('nomination_access.'.$nomination->id, 0));
        if ($requiresCredentials && $credential && ! $credential->campaign_response_id) {
            $credential = null;
        }
        if ($credential) {
            app(NominationService::class)->populateParticipantName($credential);
        }
        $directory = app(\App\Services\StakeholderDirectoryService::class);
        $leaders = $directory->leaders($nomination->office_role_ids)->keyBy('id');
        $offices = $nomination->offices()->where('enabled', true)->get()
            ->filter(fn ($office) => $leaders->has($office->incumbent_id))
            ->sortBy(fn ($office) => $directory->sortKey($leaders->get($office->incumbent_id)))
            ->values();
        $offices->each(function ($office) use ($leaders, $directory) {
            $person = $leaders->get($office->incumbent_id);
            $office->title = $directory->officeTitle($person);
            $office->incumbent_name = $person->name;
            $office->incumbent_photo = $person->avatar ?: $person->user?->avatar;
        });
        $candidateIds = $offices->pluck('candidate_ids')->flatten()->unique()->intersect($leaders->keys());
        $candidates = ($credential || ! $requiresCredentials) ? Stakeholder::with('user')->whereIn('id', $candidateIds)->orderBy('name')->get() : collect();

        return view('nominations.show', compact('nomination', 'credential', 'offices', 'candidates', 'requiresCredentials'));
    }

    public function submit(Request $request, string $slug)
    {
        $nomination = Nomination::whereSlug($slug)->firstOrFail();
        [$credentialId, $requiresCredentials] = DB::transaction(function () use ($nomination, $request) {
            $nomination = Nomination::lockForUpdate()->findOrFail($nomination->id);
            abort_unless($nomination->isOpen(), 403, 'Nominations are closed.');
            $credential = $nomination->credentials()->lockForUpdate()->find($request->session()->get('nomination_access.'.$nomination->id, 0));
            if ($nomination->requiresCredentials()) {
                abort_unless($credential && $credential->campaign_response_id, 403, 'A campaign nomination code is required.');
            } elseif (! $credential) {
                $identity = $request->validate(['participant_name' => 'required|string|max:255']);
                $secret = \Illuminate\Support\Str::upper(\Illuminate\Support\Str::random(24));
                $credential = $nomination->credentials()->create([
                    'participant_name' => $identity['participant_name'],
                    'email' => 'public:'.\Illuminate\Support\Str::uuid(),
                    'secret' => $secret, 'secret_hash' => hash('sha256', $secret),
                ]);
            }
            $data = $request->validate(['choices' => 'nullable|array', 'choices.*' => 'nullable|integer']);
            $eligibleIds = app(\App\Services\StakeholderDirectoryService::class)->leaders($nomination->office_role_ids)->pluck('id')->map(fn ($id) => (int) $id)->all();
            foreach ($nomination->offices()->where('enabled', true)->whereIn('incumbent_id', $eligibleIds)->get() as $office) {
                $id = $data['choices'][$office->id] ?? null;
                if (! $id) {
                    $credential->choices()->where('office_id', $office->id)->delete();

                    continue;
                }
                abort_unless(in_array((int) $id, $eligibleIds, true) && in_array((int) $id, array_map('intval', $office->candidate_ids), true), 422, 'Invalid nominee for this office.');
                $candidate = Stakeholder::findOrFail($id);
                $credential->choices()->updateOrCreate(['office_id' => $office->id], ['candidate_id' => $candidate->id, 'candidate_name' => $candidate->name]);
            }
            $credential->update(['last_submitted_at' => now()]);

            return [$credential->id, $nomination->requiresCredentials()];
        });
        if ($requiresCredentials) {
            $request->session()->put('nomination_access.'.$nomination->id, $credentialId);
        } else {
            $request->session()->forget('nomination_access.'.$nomination->id);
        }

        return redirect()->route('nominations.public', $nomination->slug)->with('message', $requiresCredentials
            ? 'Your nominations have been saved. You can review and edit your choices until nominations close.'
            : 'Your nominations have been saved successfully. You can make another nomination below.');
    }
}
