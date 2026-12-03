<?php

namespace App\Http\Controllers;

use App\Models\StakeholderCampaign;
use App\Models\Stakeholder;
use App\Models\Chapter;
use App\Models\Field;
use App\Models\StakeholderDesignation;
use App\Models\StakeholderRole;
use App\Models\StakeholderReportQuestion;
use App\Models\Zone;
use App\Services\ExcelService;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;

class StakeholderCampaignController extends Controller
{
    public function index()
    {
        $campaigns = StakeholderCampaign::withCount(['questions', 'responses'])->latest()->paginate(25);

        return view('admin.stakeholder-campaigns.index', compact('campaigns'));
    }

    public function responses(Request $request, StakeholderCampaign $campaign)
    {
        $this->authorizeCampaignManagement();

        $campaignQuestions = $campaign->questions()->get()->keyBy('slug');
        $requiredQuestionSlugs = $campaignQuestions
            ->filter(fn ($question) => (bool) $question->is_required)
            ->pluck('slug')
            ->all();
        $nameQuestionSlug = $campaignQuestions->first(fn ($question) => str_contains(strtolower($question->label), 'name'))?->slug;
        $emailQuestionSlug = $campaignQuestions->first(fn ($question) => str_contains(strtolower($question->label), 'email'))?->slug;
        $phoneQuestionSlug = $campaignQuestions->first(fn ($question) => str_contains(strtolower($question->label), 'phone'))?->slug;
        $filters = collect(['name', 'email', 'phone', 'field', 'zone', 'chapter', 'designation'])
            ->mapWithKeys(fn ($key) => [$key => trim((string) $request->query($key, ''))])
            ->all();

        $activeStakeholderQuery = Stakeholder::where('status', 'active');
        $this->applyAudienceScope($activeStakeholderQuery, $campaign->audiences ?? []);
        $this->applyStakeholderFilters($activeStakeholderQuery, $filters);
        $activeStakeholderIds = $activeStakeholderQuery->pluck('id');
        $activeStakeholders = $activeStakeholderIds->count();

        $filteredResponses = $campaign->responses()->with('stakeholder')
            ->when($filters['name'] !== '', function ($query) use ($filters, $nameQuestionSlug) {
                $this->applyNameSearch($query, $filters['name'], $nameQuestionSlug);
            })
            ->when($filters['email'] !== '', function ($query) use ($filters, $emailQuestionSlug) {
                $query->where(function ($query) use ($filters, $emailQuestionSlug) {
                    $query->whereHas('stakeholder', fn ($stakeholder) => $stakeholder->where('email', 'like', '%' . $filters['email'] . '%'));
                    if ($emailQuestionSlug) $query->orWhere("answers->{$emailQuestionSlug}", 'like', '%' . $filters['email'] . '%');
                });
            })
            ->when($filters['phone'] !== '', function ($query) use ($filters, $phoneQuestionSlug) {
                $query->where(function ($query) use ($filters, $phoneQuestionSlug) {
                    $query->whereHas('stakeholder', fn ($stakeholder) => $stakeholder->where('phone', 'like', '%' . $filters['phone'] . '%'));
                    if ($phoneQuestionSlug) $query->orWhere("answers->{$phoneQuestionSlug}", 'like', '%' . $filters['phone'] . '%');
                });
            });

        foreach ([
            'field' => ['relation' => 'field', 'answer' => '__field', 'model' => Field::class],
            'zone' => ['relation' => 'zone', 'answer' => '__zone', 'model' => Zone::class],
            'chapter' => ['relation' => 'chapter', 'answer' => '__chapter'],
            'designation' => ['relation' => 'designation', 'answer' => '__designation'],
        ] as $filter => $definition) {
            if ($filters[$filter] === '') continue;
            $filteredResponses->where(function ($query) use ($filters, $filter, $definition) {
                if (isset($definition['model'])) {
                    $item = $definition['model']::find($filters[$filter]);
                    if ($item) {
                        $query->whereHas('stakeholder.' . $definition['relation'], fn ($related) => $related->whereKey($item->id))
                            ->orWhere("answers->{$definition['answer']}", $item->name);
                    } else {
                        $query->whereRaw('1 = 0');
                    }
                } else {
                    $query->whereHas('stakeholder.' . $definition['relation'], fn ($related) => $related->where('name', 'like', '%' . $filters[$filter] . '%'))
                        ->orWhere("answers->{$definition['answer']}", 'like', '%' . $filters[$filter] . '%');
                }
            });
        }

        $filteredResponseRows = $this->uniqueResponses(
            (clone $filteredResponses)->latest('submitted_at')->latest('id')->get(),
            $emailQuestionSlug
        );
        $responseStats = $filteredResponseRows
            ->reduce(function (array $stats, $response) use ($requiredQuestionSlugs) {
                $stats['submitted']++;
                $answers = $response->answers ?? [];
                $isComplete = collect($requiredQuestionSlugs)->every(function ($slug) use ($answers) {
                    $answer = data_get($answers, $slug);

                    return is_array($answer) ? count(array_filter($answer, fn ($value) => filled($value))) > 0 : filled($answer);
                });

                if ($isComplete) {
                    $stats['complete']++;
                } else {
                    $stats['incomplete']++;
                }

                return $stats;
            }, ['submitted' => 0, 'complete' => 0, 'incomplete' => 0]);
        $filledStakeholders = $filteredResponseRows->pluck('stakeholder_id')->filter()
            ->intersect($activeStakeholderIds)->unique()->count();
        $estimatedNotResponded = max(0, $activeStakeholders - $filledStakeholders);
        $unmatchedResponses = $filteredResponseRows->filter(fn ($response) => ! $response->stakeholder_id)->count();
        $matchedAudienceResponses = $filteredResponseRows->filter(fn ($response) => $response->stakeholder_id && $activeStakeholderIds->contains($response->stakeholder_id))->count();
        $outsideAudienceResponses = $responseStats['submitted'] - $unmatchedResponses - $matchedAudienceResponses;
        $responseRate = $activeStakeholders > 0
            ? min(100, round(($filledStakeholders / $activeStakeholders) * 100))
            : 0;
        $page = LengthAwarePaginator::resolveCurrentPage();
        $responses = new LengthAwarePaginator(
            $filteredResponseRows->forPage($page, 20)->values(),
            $filteredResponseRows->count(),
            20,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $fields = Field::orderBy('name')->get(['id', 'name']);
        $zones = Zone::orderBy('name')->get(['id', 'name']);

        return view('admin.stakeholder-campaigns.responses', compact(
            'campaign',
            'campaignQuestions',
            'responses',
            'responseStats',
            'filledStakeholders',
            'activeStakeholders',
            'estimatedNotResponded',
            'unmatchedResponses',
            'matchedAudienceResponses',
            'outsideAudienceResponses',
            'activeStakeholderIds',
            'responseRate',
            'filters',
            'nameQuestionSlug',
            'emailQuestionSlug',
            'phoneQuestionSlug',
            'fields',
            'zones'
        ));
    }

    public function deleteResponse(StakeholderCampaign $campaign, int $response)
    {
        $this->authorizeCampaignManagement();
        DB::transaction(function () use ($campaign, $response) {
            $submission = $campaign->responses()->lockForUpdate()->findOrFail($response);
            // Keep submitted nomination history when its campaign registration
            // is deleted, including on databases imported without foreign keys.
            if (\Illuminate\Support\Facades\Schema::hasTable('nomination_credentials')) {
                DB::table('nomination_credentials')->where('campaign_response_id', $submission->id)
                    ->update(['campaign_response_id' => null]);
            }
            $submission->delete();
        });

        return redirect()->route('campaigns.responses', $campaign)
            ->with('message', 'Campaign response deleted. Any submitted nominations have been preserved.');
    }

    protected function applyNameSearch($query, string $search, ?string $nameQuestionSlug): void
    {
        foreach (preg_split('/\s+/u', trim($search), -1, PREG_SPLIT_NO_EMPTY) as $term) {
            $query->where(function ($query) use ($term, $nameQuestionSlug) {
                $query->whereHas('stakeholder', fn ($stakeholder) => $stakeholder->where('name', 'like', '%' . $term . '%'));
                if ($nameQuestionSlug) {
                    $query->orWhere("answers->{$nameQuestionSlug}", 'like', '%' . $term . '%');
                }
            });
        }
    }

    protected function uniqueResponses($responses, ?string $emailQuestionSlug)
    {
        return $responses->unique(function ($response) use ($emailQuestionSlug) {
            $email = $response->respondent_email
                ?: ($emailQuestionSlug ? data_get($response->answers ?? [], $emailQuestionSlug) : null);
            $email = strtolower(trim((string) $email));

            return $email !== '' ? $email : 'response:' . $response->id;
        })->values();
    }

    protected function applyAudienceScope($query, array $audiences): void
    {
        if (! $audiences || in_array('all_stakeholders', $audiences, true)) {
            return;
        }

        $roleIds = [];
        if (in_array('nec_members', $audiences, true)) {
            $roleIds = array_merge($roleIds, [1, 2, 3, 4, 6, 7]);
        }
        $roleSlugs = collect($audiences)
            ->filter(fn ($audience) => str_starts_with($audience, 'role:'))
            ->map(fn ($audience) => substr($audience, 5))
            ->values();
        if ($roleSlugs->isNotEmpty()) {
            $roleIds = array_merge($roleIds, StakeholderRole::whereIn('slug', $roleSlugs)->pluck('id')->all());
        }

        $roleIds = array_values(array_unique($roleIds));
        if ($roleIds) {
            $query->whereIn('role_id', $roleIds);
        } else {
            $query->whereRaw('1 = 0');
        }
    }

    protected function applyStakeholderFilters($query, array $filters): void
    {
        foreach (preg_split('/\s+/u', trim($filters['name']), -1, PREG_SPLIT_NO_EMPTY) as $term) {
            $query->where('name', 'like', '%' . $term . '%');
        }

        foreach (['email', 'phone'] as $column) {
            if ($filters[$column] !== '') {
                $query->where($column, 'like', '%' . $filters[$column] . '%');
            }
        }

        foreach (['field' => 'field_id', 'zone' => 'zone_id'] as $filter => $column) {
            if ($filters[$filter] !== '' && ctype_digit($filters[$filter])) {
                $query->where($column, (int) $filters[$filter]);
            }
        }

        foreach ([
            'chapter' => 'chapter',
            'designation' => 'designation',
        ] as $filter => $relation) {
            if ($filters[$filter] !== '') {
                $query->whereHas($relation, fn ($related) => $related->where('name', 'like', '%' . $filters[$filter] . '%'));
            }
        }
    }

    public function exportResponses(StakeholderCampaign $campaign)
    {
        $this->authorizeCampaignManagement();

        $questions = $campaign->questions()->get();
        $emailQuestionSlug = $questions->first(fn ($question) => str_contains(strtolower($question->label), 'email'))?->slug;
        $responses = $this->uniqueResponses(
            $campaign->responses()->latest('submitted_at')->latest('id')->get(),
            $emailQuestionSlug
        )->sortBy('submitted_at')->values();
        $baseHeaders = ['Submission ID', 'Submitted At', 'Field', 'Zone', 'Chapter', 'Designation'];
        $headers = $baseHeaders;
        $questionHeaders = [];
        foreach ($questions as $index => $question) {
            $label = trim((string) $question->label) ?: 'Question ' . ($index + 1);
            $header = $label;
            $suffix = 2;
            while (in_array($header, $headers, true)) {
                $header = $label . ' (' . $suffix++ . ')';
            }
            $headers[] = $header;
            $questionHeaders[$question->slug] = $header;
        }

        $rows = $responses->map(function ($response) use ($questions, $baseHeaders, $questionHeaders) {
            $answers = $response->answers ?? [];
            $row = array_combine($baseHeaders, [
                $response->id,
                $response->submitted_at?->format('Y-m-d H:i:s') ?? $response->created_at?->format('Y-m-d H:i:s'),
                $this->safeExcelCell($answers['__field'] ?? ''),
                $this->safeExcelCell($answers['__zone'] ?? ''),
                $this->safeExcelCell($answers['__chapter'] ?? ''),
                $this->safeExcelCell($answers['__designation'] ?? ''),
            ]);

            foreach ($questions as $question) {
                $value = $answers[$question->slug] ?? null;
                if (is_array($value)) {
                    $value = implode(', ', array_map(
                        fn ($item) => is_scalar($item) ? (string) $item : json_encode($item, JSON_UNESCAPED_UNICODE),
                        $value
                    ));
                }
                $row[$questionHeaders[$question->slug]] = $this->safeExcelCell($value);
            }

            return $row;
        })->all();

        return ExcelService::download(
            $rows,
            $headers,
            Str::slug($campaign->title ?: 'campaign') . '-responses.xlsx'
        );
    }

    protected function authorizeCampaignManagement(): void
    {
        $permissions = auth()->user()->permissions ?? [];
        abort_unless(
            (isAdmin()['status'] ?? false)
                || in_array('campaigns.index', $permissions, true)
                || in_array('stakeholder.questions.index', $permissions, true),
            403
        );
    }

    protected function safeExcelCell($value): string
    {
        $value = is_scalar($value) ? (string) $value : '';

        return preg_match('/^[\s]*[=+\-@]/u', $value) ? "'" . $value : $value;
    }

    public function showPublic(string $slug)
    {
        $campaign = StakeholderCampaign::where('slug', $slug)->firstOrFail();
        $questions = $campaign->questions()->where('status', 1)->get();
        $fields = $campaign->enable_field_options ? Field::orderBy('name')->get(['id', 'name']) : collect();
        $zones = $campaign->enable_zone_options ? Zone::orderBy('name')->get(['id', 'name', 'field_id']) : collect();
        $chapters = $campaign->enable_chapter_option ? Chapter::actualCampus()->orderBy('name')->get(['id', 'name', 'zone_id', 'field_id']) : collect();
        $designations = $campaign->enable_designation_options
            ? StakeholderDesignation::where('status', 'active')->orderBy('order')->orderBy('name')->get(['id', 'name'])
            : collect();
        $isOpen = $campaign->status === 'active'
            && now()->between($campaign->open_from, $campaign->open_until);
        $antiSpamNumbers = [random_int(1, 9), random_int(1, 9)];
        session()->put('campaign_antispam.' . $campaign->slug, array_sum($antiSpamNumbers));

        return view('campaigns.show', compact('campaign', 'questions', 'isOpen', 'antiSpamNumbers', 'fields', 'zones', 'chapters', 'designations'));
    }

    public function publicDesignationStakeholderName(string $slug, StakeholderDesignation $designation)
    {
        $campaign = StakeholderCampaign::where('slug', $slug)->firstOrFail();
        abort_unless(
            $campaign->enable_designation_options
                && $campaign->status === 'active'
                && now()->between($campaign->open_from, $campaign->open_until)
                && $designation->status === 'active',
            404
        );
        $stakeholder = $designation->stakeholder()
            ->with('user:id,email,gender')
            ->first(['id', 'name', 'email', 'phone', 'gender', 'field_id', 'zone_id', 'chapter_id']);

        return response()->json([
            'name' => $stakeholder?->name,
            'email' => $stakeholder?->email,
            'phone' => $stakeholder?->phone,
            'gender' => $stakeholder?->gender ?: $stakeholder?->user?->gender,
            'field_id' => $stakeholder?->field_id,
            'zone_id' => $stakeholder?->zone_id,
            'chapter_id' => $stakeholder?->chapter_id,
        ]);
    }

    public function submitPublic(Request $request, string $slug)
    {
        $campaign = StakeholderCampaign::where('slug', $slug)->firstOrFail();
        abort_unless($campaign->status === 'active' && now()->between($campaign->open_from, $campaign->open_until), 404);
        $questions = $campaign->questions()->where('status', 1)->get();
        $expectedAntiSpamAnswer = session('campaign_antispam.' . $campaign->slug);
        $rules = [
            'answers' => ['required', 'array'],
            'anti_spam' => ['required', 'integer', Rule::in($expectedAntiSpamAnswer === null ? [] : [$expectedAntiSpamAnswer])],
        ];

        foreach ($questions as $question) {
            $key = 'answers.' . $question->slug;
            $required = (bool) $question->is_required ? 'required' : 'nullable';
            $typeRules = match ($question->type) {
                'number' => ['numeric'],
                'date' => ['date'],
                'email' => ['email', 'max:255'],
                'file' => ['file', 'max:10240'],
                'checkbox' => ['array'],
                'select', 'radio', 'rating' => [Rule::in($this->questionOptionValues($question))],
                default => ['string', 'max:10000'],
            };
            $rules[$key] = array_merge([$required], $typeRules);

            if ($question->type === 'checkbox') {
                $rules[$key . '.*'] = [Rule::in($this->questionOptionValues($question))];
            }
        }

        $optionDefinitions = [
            'field_id' => ['enabled' => $campaign->enable_field_options, 'table' => 'fields', 'key' => '__field'],
            'zone_id' => ['enabled' => $campaign->enable_zone_options, 'table' => 'zones', 'key' => '__zone'],
            'chapter_id' => ['enabled' => $campaign->enable_chapter_option, 'table' => 'chapters', 'key' => '__chapter'],
            'designation_id' => ['enabled' => $campaign->enable_designation_options, 'table' => 'stakeholder_designations', 'key' => '__designation'],
        ];
        foreach ($optionDefinitions as $input => $definition) {
            if ($definition['enabled']) {
                $existsRule = Rule::exists($definition['table'], 'id');

                if ($input === 'zone_id' && $campaign->enable_field_options && $campaign->enable_zone_options) {
                    $fieldId = data_get($request->all(), 'campaign_options.field_id');
                    $existsRule->where('field_id', filled($fieldId) ? $fieldId : 0);
                }

                if ($input === 'chapter_id' && $campaign->enable_zone_options && $campaign->enable_chapter_option) {
                    $zoneId = data_get($request->all(), 'campaign_options.zone_id');
                    $existsRule->where('zone_id', filled($zoneId) ? $zoneId : 0);
                }

                $rules['campaign_options.' . $input] = ['nullable', 'integer', $existsRule];
            }
        }

        $validated = Validator::make($request->all(), $rules)->validate();
        $emailQuestion = $questions->first(fn ($question) => str_contains(strtolower($question->label), 'email'));
        $emailQuestionSlug = $emailQuestion?->slug;
        $respondentEmail = $emailQuestionSlug
            ? strtolower(trim((string) data_get($validated, 'answers.' . $emailQuestionSlug)))
            : null;

        if ($campaign->enable_nomination_access && ! filter_var($respondentEmail, FILTER_VALIDATE_EMAIL)) {
            return back()->withErrors(['email' => 'A valid email address is required to issue nomination credentials.'])->withInput();
        }

        if ($respondentEmail && $campaign->responses()->where('respondent_email', $respondentEmail)->exists()) {
            return back()->withErrors([
                'answers.' . $emailQuestionSlug => 'This email has already submitted a response for this campaign.',
            ])->withInput();
        }

        $answers = [];
        foreach ($questions as $question) {
            $value = data_get($validated, 'answers.' . $question->slug);
            if ($question->type === 'file' && $request->hasFile('answers.' . $question->slug)) {
                $value = $request->file('answers.' . $question->slug)->store('campaign-responses');
            }
            $answers[$question->slug] = $value;
        }
        foreach ($optionDefinitions as $input => $definition) {
            if ($definition['enabled'] && $id = data_get($validated, 'campaign_options.' . $input)) {
                $answers[$definition['key']] = DB::table($definition['table'])->where('id', $id)->value('name');
            }
        }

        $stakeholderId = $this->resolveStakeholderId($questions, $answers, $validated['campaign_options'] ?? []);
        if ($campaign->enable_nomination_access && ! $campaign->allow_public_registration) {
            $eligible = Stakeholder::where('status', 'active')->whereKey($stakeholderId ?? 0);
            $this->applyAudienceScope($eligible, $campaign->audiences ?? []);
            if (! $eligible->exists()) {
                return back()->withErrors(['registration' => 'This campaign is limited to its selected stakeholder audience. Enter your registered stakeholder details.'])->withInput();
            }
        }

        try {
            $response = $campaign->responses()->create([
                'answers' => $answers,
                'respondent_email' => $respondentEmail ?: null,
                'submitted_at' => now(),
                'stakeholder_id' => $stakeholderId,
            ]);
        } catch (QueryException $exception) {
            $databaseMessage = strtolower($exception->getMessage());
            $duplicateEmailViolation = in_array($exception->getCode(), ['23000', '23505'], true)
                && (str_contains($databaseMessage, 'respondent_email')
                    || str_contains($databaseMessage, 'campaign_responses_campaign_email_unique'));
            if ($respondentEmail && $duplicateEmailViolation) {
                return back()->withErrors([
                    'answers.' . $emailQuestionSlug => 'This email has already submitted a response for this campaign.',
                ])->withInput();
            }

            throw $exception;
        }

        $nominationLinks = app(\App\Services\NominationService::class)->issue($response);
        session()->flash('nomination_links', $nominationLinks);
        if ($campaign->enable_nomination_access && empty($nominationLinks)) {
            session()->flash('nomination_notice', 'Your registration is saved, but nomination access is not available yet. Please contact the organizers for your nomination code.');
        }
        session()->forget('campaign_antispam.' . $campaign->slug);

        return redirect()->route('campaigns.public.show', $campaign->slug)
            ->with('campaign_success', 'Your response has been submitted. Thank you.');
    }

    protected function questionOptionValues(StakeholderReportQuestion $question): array
    {
        return collect($question->options ?? [])->map(function ($option) {
            return is_array($option) ? ($option['value'] ?? $option['label'] ?? null) : $option;
        })->filter(fn ($value) => $value !== null)->values()->all();
    }

    protected function resolveStakeholderId($questions, array $answers, array $campaignOptions): ?int
    {
        $identity = [];
        foreach ($questions as $question) {
            $label = strtolower(trim((string) $question->label));
            $column = match (true) {
                str_contains($label, 'email') => 'email',
                str_contains($label, 'phone') => 'phone',
                str_contains($label, 'name') => 'name',
                default => null,
            };
            $value = data_get($answers, $question->slug);
            if ($column && filled($value)) {
                $identity[$column] = trim((string) $value);
            }
        }

        if (! $identity) {
            return null;
        }

        $query = DB::table('stakeholders')->where('status', 'active')->whereNull('deleted_at');
        foreach ($identity as $column => $value) {
            $query->where($column, $value);
        }
        foreach ([
            'field_id' => 'field_id',
            'zone_id' => 'zone_id',
            'chapter_id' => 'chapter_id',
            'designation_id' => 'designation_id',
        ] as $input => $column) {
            if (! empty($campaignOptions[$input])) {
                $query->where($column, $campaignOptions[$input]);
            }
        }

        $matches = $query->limit(2)->pluck('id');

        return $matches->count() === 1 ? (int) $matches->first() : null;
    }

    public function create()
    {
        $campaign = new StakeholderCampaign();
        $questions = $this->campaignQuestions();
        $audienceOptions = $this->campaignAudienceOptions();
        $nominations = \App\Models\Nomination::orderByDesc('year')->orderBy('title')->get();

        return view('admin.stakeholder-campaigns.edit', compact('campaign', 'questions', 'audienceOptions', 'nominations'));
    }

    public function store(Request $request)
    {
        $validated = $this->validateCampaign($request);

        DB::transaction(function () use ($validated) {
            $campaign = StakeholderCampaign::create($validated['campaign']);
            $campaign->questions()->sync($this->orderedQuestionSyncData($validated['question_ids']));
            $campaign->nominations()->sync($validated['nomination_ids']);
        });

        return redirect()->route('campaigns.index')->with('message', 'Campaign created successfully.');
    }

    public function duplicate(StakeholderCampaign $campaign)
    {
        $this->authorizeCampaignManagement();
        $copy = app(\App\Services\FormDuplicationService::class)->campaign($campaign);

        return redirect()->route('campaigns.edit', $copy)->with('message', 'Campaign settings copied to a new draft. Review its dates and public slug before publishing.');
    }

    public function edit(StakeholderCampaign $campaign)
    {
        $campaign->load('questions');
        $questions = $this->campaignQuestions();
        $audienceOptions = $this->campaignAudienceOptions();
        $nominations = \App\Models\Nomination::orderByDesc('year')->orderBy('title')->get();

        return view('admin.stakeholder-campaigns.edit', compact('campaign', 'questions', 'audienceOptions', 'nominations'));
    }

    public function update(Request $request, StakeholderCampaign $campaign)
    {
        $validated = $this->validateCampaign($request, $campaign);

        DB::transaction(function () use ($campaign, $validated) {
            $campaign->update($validated['campaign']);
            $campaign->questions()->sync($this->orderedQuestionSyncData($validated['question_ids']));
            $campaign->nominations()->sync($validated['nomination_ids']);
        });

        return redirect()->route('campaigns.index')->with('message', 'Campaign updated successfully.');
    }

    public function destroy(StakeholderCampaign $campaign)
    {
        $campaign->delete();

        return redirect()->route('campaigns.index')->with('message', 'Campaign deleted successfully.');
    }

    protected function campaignQuestions()
    {
        return StakeholderReportQuestion::query()
            ->where('module_type', 'campagn')
            ->orderBy('order')
            ->orderBy('label')
            ->get();
    }

    protected function campaignAudienceOptions(): array
    {
        return ['all_stakeholders' => 'All Stakeholders', 'nec_members' => 'NEC Members'] +
            StakeholderRole::orderBy('name')->get(['name', 'slug'])->mapWithKeys(fn ($role) => [
                'role:' . $role->slug => $role->name,
            ])->all();
    }

    protected function orderedQuestionSyncData(array $questionIds): array
    {
        $syncData = [];
        foreach (array_values(array_unique($questionIds)) as $position => $questionId) {
            $syncData[$questionId] = ['position' => $position];
        }

        return $syncData;
    }

    protected function validateCampaign(Request $request, ?StakeholderCampaign $campaign = null): array
    {
        $slug = trim((string) $request->input('slug'));
        if ($slug === '') {
            $slug = Str::slug((string) $request->input('title'));
        }

        $request->merge(['slug' => $slug]);
        $audienceOptions = $this->campaignAudienceOptions();

        $slugRule = Rule::unique('stakeholder_campaigns', 'slug');
        if ($campaign) {
            $slugRule->ignore($campaign->id);
        }

        $validated = Validator::make($request->all(), [
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', $slugRule],
            'description' => ['nullable', 'string'],
            'instructions' => ['required', 'string'],
            'open_from' => ['required', 'date'],
            'open_until' => ['required', 'date', 'after:open_from'],
            'event_at' => ['required', 'date'],
            'status' => ['required', 'in:draft,active,closed'],
            'audiences' => ['required', 'array', 'min:1'],
            'audiences.*' => ['required', 'string', Rule::in(array_keys($audienceOptions))],
            'allow_public_registration' => ['sometimes', 'boolean'],
            'enable_nomination_access' => ['sometimes', 'boolean'],
            'nomination_ids' => ['nullable', 'array'],
            'nomination_ids.*' => ['integer', 'distinct', 'exists:nominations,id'],
            'enable_field_options' => ['sometimes', 'boolean'],
            'enable_zone_options' => ['sometimes', 'boolean'],
            'enable_chapter_option' => ['sometimes', 'boolean'],
            'enable_designation_options' => ['sometimes', 'boolean'],
            'question_ids' => ['required', 'array', 'min:1'],
            'question_ids.*' => [
                'integer',
                Rule::exists('stakeholder_report_questions', 'id')->where('module_type', 'campagn'),
            ],
        ])->validate();

        if ($request->boolean('enable_nomination_access')) {
            $hasEmail = \App\Models\StakeholderReportQuestion::whereIn('id', $validated['question_ids'])
                ->get()->contains(fn ($question) => str_contains(strtolower($question->label), 'email'));
            if (! $hasEmail) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'question_ids' => 'Nomination access requires an email question in this campaign.',
                ]);
            }
        }

        return [
            'campaign' => collect($validated)->only([
                'title', 'slug', 'description', 'instructions', 'open_from', 'open_until', 'event_at', 'status', 'audiences',
            ])->merge([
                'allow_public_registration' => $request->boolean('allow_public_registration'),
                'enable_nomination_access' => $request->boolean('enable_nomination_access'),
                'enable_field_options' => $request->boolean('enable_field_options'),
                'enable_zone_options' => $request->boolean('enable_zone_options'),
                'enable_chapter_option' => $request->boolean('enable_chapter_option'),
                'enable_designation_options' => $request->boolean('enable_designation_options'),
            ])->all(),
            'question_ids' => array_values(array_unique($validated['question_ids'])),
            'nomination_ids' => array_values(array_unique($validated['nomination_ids'] ?? [])),
        ];
    }
}
