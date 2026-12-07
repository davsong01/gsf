<?php

namespace App\Http\Controllers;

use App\Models\Field;
use App\Models\Stakeholder;
use App\Models\StakeholderAppraisal;
use App\Models\StakeholderAppraisalEdition;
use App\Models\Zone;
use App\Services\AppraisalService;
use App\Services\ExcelService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Pdf;

class AdminStakeholderAppraisalController extends Controller
{
    public function __construct(protected AppraisalService $appraisalService)
    {
    }

    public function index()
    {
        if ((auth()->user()?->role ?? null) != 1) {
            abort(403);
        }

        return view('admin.stakeholder_appraisals.editions', [
            'editions' => StakeholderAppraisalEdition::withCount('appraisals')->orderByDesc('year')->orderByDesc('id')->get(),
        ]);
    }

    public function appraisals(Request $request, StakeholderAppraisalEdition $edition)
    {
        if ((auth()->user()?->role ?? null) != 1) {
            abort(403);
        }

        $query = Stakeholder::query()
            ->with(['role', 'designation', 'appraisals' => fn ($q) => $q->where('edition_id', $edition->id)->with('evaluator')])
            ->whereHas('role', function ($query) {
                $query->where('slug', '!=', 'chapter-representative');
            })
            ->when($request->filled('search'), function ($builder) use ($request) {
                $search = trim($request->input('search'));

                $builder->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('field_id'), function ($builder) use ($request) {
                $builder->where('field_id', $request->input('field_id'));
            })
            ->when($request->filled('zone_id'), function ($builder) use ($request) {
                $builder->where('zone_id', $request->input('zone_id'));
            })
            ->when($request->filled('self_status'), function ($builder) use ($request) {
                $builder->whereHas('appraisals', function ($appraisalQuery) use ($request, $edition) {
                    $appraisalQuery->where('edition_id', $edition->id);
                    $appraisalQuery->where('self_status', $request->input('self_status'));
                });
            })
            ->when($request->filled('evaluation_status'), function ($builder) use ($request) {
                $builder->whereHas('appraisals', function ($appraisalQuery) use ($request, $edition) {
                    $appraisalQuery->where('edition_id', $edition->id);
                    $appraisalQuery->where('evaluation_status', $request->input('evaluation_status'));
                });
            })
            ->orderByRaw("CASE WHEN EXISTS (
                SELECT 1
                FROM stakeholder_appraisals sa
                WHERE sa.appraisee_id = stakeholders.id
                AND sa.edition_id = {$edition->id}
                AND sa.self_status = 'published'
            ) THEN 0 ELSE 1 END")
            ->orderBy('name');

        $stakeholders = (clone $query)
            ->paginate(100)
            ->withQueryString();
        $stakeholders->getCollection()->each(fn ($stakeholder) => $stakeholder->setRelation('appraisal', $stakeholder->appraisals->first()));

        $filteredTotal = (clone $query)->count();
        $appraisedCount = (clone $query)
            ->whereHas('appraisals', function ($appraisalQuery) use ($edition) {
                $appraisalQuery->where('edition_id', $edition->id)->where('self_status', 'published');
            })
            ->count();

        $evaluatedCount = (clone $query)
            ->whereHas('appraisals', function ($appraisalQuery) use ($edition) {
                $appraisalQuery->where('edition_id', $edition->id)->where('evaluation_status', 'published');
            })
            ->count();

        return view('admin.stakeholder_appraisals.index', [
            'stakeholders' => $stakeholders,
            'appraisalService' => $this->appraisalService,
            'appraisedCount' => $appraisedCount,
            'evaluatedCount' => $evaluatedCount,
            'filteredTotal' => $filteredTotal,
            'fields' => Field::orderBy('name')->get(),
            'zones' => Zone::orderBy('name')->get(),
            'edition' => $edition,
        ]);
    }

    public function createEdition(Request $request)
    {
        $this->authorizeAdmin();
        $data = $request->validate([
            'name' => 'required|string|max:100|unique:stakeholder_appraisal_editions,name',
            'year' => 'required|integer|min:2000|max:2200',
            'opens_at' => 'required|date', 'closes_at' => 'required|date|after:opens_at',
        ]);
        $edition = DB::transaction(function () use ($data) {
            StakeholderAppraisalEdition::whereNull('closes_at')->where('status', '!=', 'archived')->update([
                'closes_at' => $data['opens_at'],
                'closed_at' => $data['opens_at'],
                'updated_at' => now(),
            ]);
            return StakeholderAppraisalEdition::create([...$data, 'status' => 'open', 'opened_at' => $data['opens_at'], 'closed_at' => $data['closes_at']]);
        });
        Stakeholder::query()->whereHas('role', fn ($q) => $q->where('slug', '!=', 'chapter-representative'))
            ->select('id')->chunkById(500, function ($stakeholders) use ($edition) {
                $now = now();
                DB::table('stakeholder_appraisals')->insertOrIgnore($stakeholders->map(fn ($stakeholder) => [
                    'edition_id' => $edition->id,
                    'appraisee_id' => $stakeholder->id,
                    'self_status' => 'draft',
                    'evaluation_status' => 'draft',
                    'created_at' => $now,
                    'updated_at' => $now,
                ])->all());
            });
        return redirect()->route('stakeholderappraisals.index')->with('message', 'Appraisal edition created.');
    }

    public function updateEdition(Request $request, StakeholderAppraisalEdition $edition)
    {
        $this->authorizeAdmin();
        $data = $request->validate([
            'name' => 'required|string|max:100|unique:stakeholder_appraisal_editions,name,' . $edition->id,
            'year' => 'required|integer|min:2000|max:2200',
            'opens_at' => 'required|date', 'closes_at' => 'required|date|after:opens_at',
        ]);
        $edition->update([...$data, 'opened_at' => $data['opens_at'], 'closed_at' => $data['closes_at']]);
        return back()->with('message', 'Edition schedule updated.');
    }

    public function archiveEdition(StakeholderAppraisalEdition $edition)
    {
        $this->authorizeAdmin();
        abort_if($edition->isOpenNow(), 422, 'An edition cannot be archived while it is open.');
        $edition->update(['status' => 'archived', 'archived_at' => now()]);
        return back()->with('message', $edition->name . ' archived.');
    }

    private function authorizeAdmin(): void
    {
        abort_unless((auth()->user()?->role ?? null) == 1, 403);
    }

    public function pdf(Stakeholder $stakeholder)
    {
        if ((auth()->user()?->role ?? null) != 1) {
            abort(403);
        }

        $data = $this->appraisalService->appraisalPdfData($stakeholder, null, true);

        $pdf = Pdf::loadView('stakeholder.appraisal.pdf', [
            ...$data,
            'isAdmin' => true,
        ])->setPaper('a4', 'portrait');

        return $pdf->stream('appraisal-' . str()->slug($stakeholder->name) . '.pdf');
    }

    public function export(Request $request)
    {
        if ((auth()->user()?->role ?? null) != 1) {
            abort(403);
        }

        $stakeholders = $this->filteredQuery($request)
            ->with(['role', 'designation', 'field', 'zone', 'chapter', 'appraisal.evaluator', 'appraisal.answers'])
            ->get()
            ->sortBy(function (Stakeholder $stakeholder) {
                $appraisal = $stakeholder->appraisal;
                $isAppraised = ($appraisal?->self_status ?? 'draft') === 'published' ? 0 : 1;
                $isEvaluated = ($appraisal?->evaluation_status ?? 'draft') === 'published' ? 0 : 1;

                return sprintf('%d|%d|%s', $isAppraised, $isEvaluated, mb_strtolower($stakeholder->name ?? ''));
            })
            ->values();

        $sheets = $this->appraisalService->appraisalExportSheets($stakeholders);
        $fileName = 'stakeholder-appraisals-' . now()->format('Y-m-d_His') . '.xlsx';

        return ExcelService::downloadMultipleSheetsWithHeaders($sheets, $fileName);
    }

    public function statistics(Request $request)
    {
        if ((auth()->user()?->role ?? null) != 1) {
            abort(403);
        }
        if (! $request->filled('edition_id')) return redirect()->route('stakeholderappraisals.index');

        $stakeholders = $this->reportingStakeholders($request);
        $edition = $request->filled('edition_id') ? StakeholderAppraisalEdition::findOrFail($request->integer('edition_id')) : null;

        return view('admin.stakeholder_appraisals.statistics', [
            ...$this->appraisalStatistics($stakeholders),
            'fields' => Field::orderBy('name')->get(),
            'zones' => Zone::orderBy('name')->get(),
            'edition' => $edition,
        ]);
    }

    public function statisticsExport(Request $request)
    {
        if ((auth()->user()?->role ?? null) != 1) {
            abort(403);
        }
        if (! $request->filled('edition_id')) return redirect()->route('stakeholderappraisals.index');

        $stakeholders = $this->reportingStakeholders($request);
        $statistics = $this->appraisalStatistics($stakeholders);
        $edition = StakeholderAppraisalEdition::findOrFail($request->integer('edition_id'));

        $summaryRows = collect($statistics['summary'])->map(function ($value, $label) {
            return ['Metric' => str($label)->replace('_', ' ')->title(), 'Value' => $value];
        })->values()->all();
        $breakdownHeaders = [
            'Group', 'Stakeholders', 'Not Submitted Count', 'Not Submitted People',
            'Submitted Not Evaluated Count', 'Submitted Not Evaluated People',
            'Evaluated Count', 'Evaluated People',
        ];
        $exportBreakdown = function (array $rows): array {
            return collect($rows)->map(fn ($row) => [
                'Group' => $row['Group'],
                'Stakeholders' => $row['Stakeholders'],
                'Not Submitted Count' => $row['not_submitted_count'],
                'Not Submitted People' => implode(', ', $row['not_submitted_people']),
                'Submitted Not Evaluated Count' => $row['submitted_not_evaluated_count'],
                'Submitted Not Evaluated People' => implode(', ', $row['submitted_not_evaluated_people']),
                'Evaluated Count' => $row['evaluated_count'],
                'Evaluated People' => implode(', ', $row['evaluated_people']),
            ])->all();
        };

        $fileName = 'appraisal-statistics-' . str($edition->name)->slug() . '-' . now()->format('Y-m-d_His') . '.xlsx';

        return ExcelService::downloadMultipleSheetsWithHeaders([
            'Summary' => ['headers' => ['Metric', 'Value'], 'rows' => $summaryRows],
            'Officials' => ['headers' => $breakdownHeaders, 'rows' => $exportBreakdown($statistics['necOfficials'])],
            'By Field' => ['headers' => $breakdownHeaders, 'rows' => $exportBreakdown($statistics['byField'])],
            'By Zone' => ['headers' => $breakdownHeaders, 'rows' => $exportBreakdown($statistics['byZone'])],
        ], $fileName);
    }

    public function statisticsPdf(Request $request)
    {
        if ((auth()->user()?->role ?? null) != 1) {
            abort(403);
        }
        if (! $request->filled('edition_id')) return redirect()->route('stakeholderappraisals.index');

        $stakeholders = $this->reportingStakeholders($request);
        $edition = StakeholderAppraisalEdition::findOrFail($request->integer('edition_id'));

        $pdf = Pdf::loadView('admin.stakeholder_appraisals.statistics_pdf', [
            ...$this->appraisalStatistics($stakeholders),
            'edition' => $edition,
            'fields' => Field::orderBy('name')->get(),
            'zones' => Zone::orderBy('name')->get(),
            'filters' => $request->query(),
        ])->setPaper('a4', 'landscape');

        return $pdf->download('appraisal-statistics-' . str($edition->name)->slug() . '-' . now()->format('Y-m-d_His') . '.pdf');
    }

    public function statisticsChartsPdf(Request $request)
    {
        $this->authorizeAdmin();
        if (! $request->filled('edition_id')) return redirect()->route('stakeholderappraisals.index');

        $stakeholders = $this->reportingStakeholders($request);
        $edition = StakeholderAppraisalEdition::findOrFail($request->integer('edition_id'));
        $pdf = Pdf::loadView('admin.stakeholder_appraisals.statistics_charts_pdf', [
            ...$this->appraisalStatistics($stakeholders),
            'edition' => $edition,
        ])->setPaper('a4', 'landscape');

        return $pdf->download('appraisal-charts-' . str($edition->name)->slug() . '-' . now()->format('Y-m-d_His') . '.pdf');
    }

    protected function appraisalStatistics($stakeholders): array
    {
        $total = $stakeholders->count();
        $status = function ($stakeholder): string {
            if ($stakeholder->appraisal?->evaluation_status === 'published') {
                return 'evaluated';
            }

            return $stakeholder->appraisal?->self_status === 'published'
                ? 'submitted_not_evaluated'
                : 'not_submitted';
        };
        $countStatus = fn (string $wanted) => $stakeholders->filter(fn ($stakeholder) => $status($stakeholder) === $wanted)->count();
        $notSubmitted = $countStatus('not_submitted');
        $submittedNotEvaluated = $countStatus('submitted_not_evaluated');
        $evaluated = $countStatus('evaluated');

        $breakdown = function ($items, callable $label): array {
            return $items->groupBy($label)->map(function ($group, $name) {
                $total = $group->count();
                $peopleByStatus = ['not_submitted' => [], 'submitted_not_evaluated' => [], 'evaluated' => []];

                foreach ($group as $stakeholder) {
                    $personStatus = $stakeholder->appraisal?->evaluation_status === 'published'
                        ? 'evaluated'
                        : ($stakeholder->appraisal?->self_status === 'published' ? 'submitted_not_evaluated' : 'not_submitted');
                    $designation = $stakeholder->designation?->name ?: ($stakeholder->role?->name ?: 'No designation assigned');
                    $peopleByStatus[$personStatus][] = trim(($stakeholder->name ?: 'Unnamed stakeholder') . ' - ' . $designation);
                }

                return [
                    'Group' => $name ?: 'NEC Officials',
                    'Stakeholders' => $total,
                    'evaluation_rate_percent' => $total ? round(count($peopleByStatus['evaluated']) / $total * 100, 1) : 0,
                    'not_submitted_count' => count($peopleByStatus['not_submitted']),
                    'not_submitted_people' => $peopleByStatus['not_submitted'],
                    'submitted_not_evaluated_count' => count($peopleByStatus['submitted_not_evaluated']),
                    'submitted_not_evaluated_people' => $peopleByStatus['submitted_not_evaluated'],
                    'evaluated_count' => count($peopleByStatus['evaluated']),
                    'evaluated_people' => $peopleByStatus['evaluated'],
                ];
            })->sortByDesc('Stakeholders')->values()->all();
        };

        $necOfficials = $stakeholders->filter(fn ($stakeholder) => $this->isNecOfficial($stakeholder))->values();
        $regionalStakeholders = $stakeholders->reject(fn ($stakeholder) => $this->isNecOfficial($stakeholder))->values();

        return [
            'summary' => [
                'total_stakeholders' => $total,
                'not_submitted' => $notSubmitted,
                'submitted_not_evaluated' => $submittedNotEvaluated,
                'evaluated' => $evaluated,
                'not_submitted_percent' => $total ? number_format($notSubmitted / $total * 100, 1) : '0.0',
                'submitted_not_evaluated_percent' => $total ? number_format($submittedNotEvaluated / $total * 100, 1) : '0.0',
                'evaluated_percent' => $total ? number_format($evaluated / $total * 100, 1) : '0.0',
                'submitted_total' => $submittedNotEvaluated + $evaluated,
                'submission_rate_percent' => $total ? number_format(($submittedNotEvaluated + $evaluated) / $total * 100, 1) : '0.0',
                'evaluation_rate_percent' => $total ? number_format($evaluated / $total * 100, 1) : '0.0',
            ],
            'necOfficials' => $breakdown($necOfficials, fn () => 'NEC Officials'),
            'byField' => $breakdown($regionalStakeholders, fn ($stakeholder) => $this->appraisalGroupLabel($stakeholder, 'field')),
            'byZone' => $breakdown($regionalStakeholders, fn ($stakeholder) => $this->appraisalGroupLabel($stakeholder, 'zone')),
        ];
    }

    protected function appraisalGroupLabel(Stakeholder $stakeholder, string $group): string
    {
        return $group === 'field'
            ? ($stakeholder->field?->name ?: 'Unassigned')
            : ($stakeholder->zone?->name ?: 'Unassigned');
    }

    protected function isNecOfficial(Stakeholder $stakeholder): bool
    {
        $roleSlug = strtolower(str_replace('_', '-', (string) $stakeholder->role?->slug));
        $designationSlug = strtolower(str_replace('_', '-', (string) $stakeholder->designation?->slug));
        $designationName = mb_strtolower((string) ($stakeholder->designation?->name ?? ''));
        $hasNoFieldOrZone = ! $stakeholder->field_id && ! $stakeholder->zone_id;

        return $hasNoFieldOrZone
            || in_array($roleSlug, [
                'nec-member', 'nec', 'ncp', 'secretariat', 'portfolio',
                'national-secretariat', 'nation-secretariat', 'financial-secretary',
            ], true)
            || in_array($designationSlug, ['national-secretariat', 'nation-secretariat', 'financial-secretary'], true)
            || str_contains($designationName, 'national campus pastor')
            || str_contains($designationName, 'national secretariat')
            || str_contains($designationName, 'financial secretary')
            || str_contains($designationName, 'national officer')
            || $designationName === 'national president';
    }

    public function editSelf(Stakeholder $stakeholder)
    {
        if ((auth()->user()?->role ?? null) != 1) {
            abort(403);
        }

        return $this->editEvaluation($stakeholder);
    }

    public function updateSelf(Request $request, Stakeholder $stakeholder)
    {
        if ((auth()->user()?->role ?? null) != 1) {
            abort(403);
        }

        $validated = $request->validate([
            'status' => 'required|in:draft,published',
            'answers' => 'nullable|array',
        ]);

        $appraisal = $this->appraisalService->selfAppraisalFor($stakeholder);

        $validated['answers'] = $this->appraisalService->prepareSubmissionAnswers(
            $stakeholder,
            $request,
            'my',
            $validated['status'],
            $appraisal
        );

        $this->appraisalService->saveSelfAppraisal($stakeholder, $validated, $validated['status']);

        return redirect()
            ->route('stakeholderappraisals.self.edit', $stakeholder)
            ->with('message', 'Self appraisal updated successfully.');
    }

    public function silentSaveSelf(Request $request, Stakeholder $stakeholder)
    {
        if ((auth()->user()?->role ?? null) != 1) {
            abort(403);
        }

        $request->validate(['answers' => 'nullable|array']);
        $appraisal = $this->appraisalService->selfAppraisalFor($stakeholder);
        $answers = $this->appraisalService->prepareSubmissionAnswers(
            $stakeholder,
            $request,
            'my',
            'draft',
            $appraisal
        );

        $this->appraisalService->saveSelfAnswersSilently($appraisal, $answers);

        return redirect()
            ->route('stakeholderappraisals.evaluation.edit', $stakeholder)
            ->with('message', 'Self appraisal changes saved silently.');
    }

    public function editEvaluation(Stakeholder $stakeholder)
    {
        if ((auth()->user()?->role ?? null) != 1) {
            abort(403);
        }

        $appraisal = $this->appraisalService->selfAppraisalFor($stakeholder);
        $evaluator = $appraisal?->evaluator ?: $stakeholder;
        $audience = $appraisal
            ? $this->appraisalService->evaluatorAudience($evaluator, $stakeholder)
            : AppraisalService::AUDIENCE_EVALUATE;
        $formPrefix = $this->appraisalService->appraisalFormPrefix($stakeholder);

        return view('admin.stakeholder_appraisals.view', [
            'user' => $stakeholder,
            'target' => $stakeholder,
            'isAdmin' => true,
            'access' => $this->appraisalService->dashboardAccess($evaluator),
            'summary' => $this->appraisalService->summary($stakeholder),
            'selfSections' => $this->appraisalService->structureForMode($stakeholder, 'my', true, $formPrefix),
            'evaluationSections' => $this->appraisalService->structureForMode($evaluator, 'evaluations', true, $formPrefix, $stakeholder),
            'appraisal' => $appraisal,
            'selfAnswers' => $this->appraisalService->loadSelfAnswers($appraisal),
            'evaluationAnswers' => $this->appraisalService->loadAnswersForAudience($appraisal, $audience),
            'audience' => $audience,
            'evaluationAuthorityLabel' => $this->appraisalService->evaluationAuthorityLabel($stakeholder),
            'instructionProfile' => appraisalInstructionProfile($this->appraisalService->appraisalFormPrefix($stakeholder)),
            'evaluationPrefillData' => $this->appraisalService->evaluationPrefillData($evaluator, $stakeholder),
            'pageTitle' => 'View Appraisal: ' . $stakeholder->name,
            'backUrl' => route('stakeholderappraisals.index'),
            'formModeLabel' => 'Admin Review',
            'selfEditable' => true,
            'selfFormAction' => route('stakeholderappraisals.self.update', $stakeholder),
            'canSubmitSelf' => true,
            'evaluationEditable' => true,
            'formAction' => route('stakeholderappraisals.evaluation.update', $stakeholder),
            'canSubmitEvaluation' => true,
        ]);
    }

    public function updateEvaluation(Request $request, Stakeholder $stakeholder)
    {
        if ((auth()->user()?->role ?? null) != 1) {
            abort(403);
        }

        $validated = $request->validate([
            'status' => 'required|in:draft,published',
            'answers' => 'nullable|array',
        ]);

        $appraisal = $this->appraisalService->selfAppraisalFor($stakeholder);

        $evaluator = $appraisal->evaluator ?: $stakeholder;

        $validated['answers'] = $this->appraisalService->prepareSubmissionAnswers(
            $evaluator,
            $request,
            'evaluations',
            $validated['status'],
            $appraisal,
            $stakeholder
        );

        $this->appraisalService->saveEvaluation($evaluator, $stakeholder, $validated, $validated['status']);

        return redirect()
            ->route('stakeholderappraisals.evaluation.edit', $stakeholder)
            ->with('message', 'Evaluation updated successfully.');
    }

    public function silentSaveEvaluation(Request $request, Stakeholder $stakeholder)
    {
        if ((auth()->user()?->role ?? null) != 1) {
            abort(403);
        }

        $request->validate(['answers' => 'nullable|array']);
        $appraisal = $this->appraisalService->selfAppraisalFor($stakeholder);
        $evaluator = $appraisal->evaluator ?: $stakeholder;
        $answers = $this->appraisalService->prepareSubmissionAnswers(
            $evaluator,
            $request,
            'evaluations',
            'draft',
            $appraisal,
            $stakeholder
        );

        $this->appraisalService->saveEvaluationAnswersSilently($appraisal, $evaluator, $stakeholder, $answers);

        return redirect()
            ->route('stakeholderappraisals.evaluation.edit', $stakeholder)
            ->with('message', 'Evaluation changes saved silently.');
    }

    public function unlockSelf(Stakeholder $stakeholder)
    {
        if ((auth()->user()?->role ?? null) != 1) {
            abort(403);
        }

        $appraisal = $stakeholder->appraisal;

        if (! $appraisal || $appraisal->self_status !== 'published') {
            return back()->with('message', 'Self appraisal is already open.');
        }

        $this->appraisalService->unlockSelfAppraisal($appraisal);

        return back()->with([
            'message' => 'Self appraisal reopened successfully.',
            'appraisal_status_label' => 'Reopened',
            'appraisal_status_scope' => 'self',
            'appraisal_status_stakeholder_id' => $stakeholder->id,
        ]);
    }

    public function unlockEvaluation(Stakeholder $stakeholder)
    {
        if ((auth()->user()?->role ?? null) != 1) {
            abort(403);
        }

        $appraisal = $stakeholder->appraisal;

        if (! $appraisal || $appraisal->evaluation_status !== 'published') {
            return back()->with('message', 'Evaluation is already open.');
        }

        $this->appraisalService->unlockEvaluation($appraisal);

        return back()->with([
            'message' => 'Evaluation reopened successfully.',
            'appraisal_status_label' => 'Reopened',
            'appraisal_status_scope' => 'evaluation',
            'appraisal_status_stakeholder_id' => $stakeholder->id,
        ]);
    }

    public function remind(Stakeholder $stakeholder)
    {
        if ((auth()->user()?->role ?? null) != 1) {
            abort(403);
        }

        $queued = $this->appraisalService->queueAppraisalReminderEmails($stakeholder);

        if ($queued === 0) {
            return back()->with('message', 'No pending appraisal reminders for this stakeholder.');
        }

        return back()->with('message', "{$queued} reminder email(s) queued successfully.");
    }

    public function bulkRemind(Request $request)
    {
        if ((auth()->user()?->role ?? null) != 1) {
            abort(403);
        }

        $validated = $request->validate([
            'action' => 'required|in:remind,change_self_status,change_evaluation_status',
            'stakeholders' => 'required|array|min:1',
            'stakeholders.*' => 'integer|exists:stakeholders,id',
            'status' => 'required_if:action,change_self_status,change_evaluation_status|in:draft,published',
        ]);

        if ($validated['action'] !== 'remind') {
            $status = $validated['status'];
            $statusColumn = $validated['action'] === 'change_self_status'
                ? 'self_status'
                : 'evaluation_status';
            $publishedAtColumn = $validated['action'] === 'change_self_status'
                ? 'self_published_at'
                : 'evaluation_published_at';

            DB::transaction(function () use ($validated, $status, $statusColumn, $publishedAtColumn) {
                foreach ($validated['stakeholders'] as $stakeholderId) {
                    $appraisal = StakeholderAppraisal::firstOrCreate(
                        ['appraisee_id' => $stakeholderId],
                        ['self_status' => 'draft', 'evaluation_status' => 'draft']
                    );

                    // This is intentionally a direct status update: bulk status changes send no notifications.
                    $appraisal->update([
                        $statusColumn => $status,
                        $publishedAtColumn => $status === 'published' ? now() : null,
                    ]);
                }
            });

            $label = $statusColumn === 'self_status' ? 'Fill status' : 'Evaluation status';

            return back()->with('message', "{$label} updated to {$status} for " . count($validated['stakeholders']) . ' stakeholder(s).');
        }

        $stakeholders = Stakeholder::query()
            ->with(['appraisal.evaluator', 'role', 'designation', 'field', 'zone', 'chapter'])
            ->whereIn('id', $validated['stakeholders'])
            ->get();

        $queued = 0;

        foreach ($stakeholders as $stakeholder) {
            $queued += $this->appraisalService->queueAppraisalReminderEmails($stakeholder, $stakeholder->appraisal);
        }

        return back()->with('message', "{$queued} reminder email(s) queued successfully.");
    }

    protected function reportingStakeholders(Request $request)
    {
        $editionId = $request->filled('edition_id') ? $request->integer('edition_id') : null;
        $query = $this->filteredQuery($request, $editionId)
            ->with(['field', 'zone', 'chapter']);

        if ($editionId) {
            $query->with(['appraisals' => fn ($appraisals) => $appraisals->where('edition_id', $editionId)->with(['evaluator', 'answers'])]);
        } else {
            $query->with(['appraisal.evaluator', 'appraisal.answers']);
        }

        $stakeholders = $query->get();
        if ($editionId) {
            $stakeholders->each(fn ($stakeholder) => $stakeholder->setRelation('appraisal', $stakeholder->appraisals->first()));
        }

        return $stakeholders;
    }

    protected function filteredQuery(Request $request, ?int $editionId = null)
    {
        $relation = $editionId ? 'appraisals' : 'appraisal';
        $query = Stakeholder::query()
            ->with(['role', 'designation'])
            ->whereHas('role', function ($query) {
                $query->where('slug', '!=', 'chapter-representative');
            });

        if ($editionId) {
            $query->with([$relation => fn ($appraisals) => $appraisals->where('edition_id', $editionId)->with('evaluator')]);
        } else {
            $query->with(['appraisal.evaluator']);
        }

        return $query
            ->when($request->filled('search'), function ($builder) use ($request) {
                $search = trim($request->input('search'));

                $builder->where(function ($query) use ($search) {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->when($request->filled('field_id'), function ($builder) use ($request) {
                $builder->where('field_id', $request->input('field_id'));
            })
            ->when($request->filled('zone_id'), function ($builder) use ($request) {
                $builder->where('zone_id', $request->input('zone_id'));
            })
            ->when($request->filled('self_status'), function ($builder) use ($request, $relation, $editionId) {
                $builder->whereHas($relation, function ($appraisalQuery) use ($request, $editionId) {
                    if ($editionId) $appraisalQuery->where('edition_id', $editionId);
                    $appraisalQuery->where('self_status', $request->input('self_status'));
                });
            })
            ->when($request->filled('evaluation_status'), function ($builder) use ($request, $relation, $editionId) {
                $builder->whereHas($relation, function ($appraisalQuery) use ($request, $editionId) {
                    if ($editionId) $appraisalQuery->where('edition_id', $editionId);
                    $appraisalQuery->where('evaluation_status', $request->input('evaluation_status'));
                });
            })
            ->orderByRaw("CASE WHEN EXISTS (
                SELECT 1
                FROM stakeholder_appraisals sa
                WHERE sa.appraisee_id = stakeholders.id
                " . ($editionId ? "AND sa.edition_id = {$editionId}" : "") . "
                AND sa.self_status = 'published'
            ) THEN 0 ELSE 1 END")
            ->orderBy('name');
    }
}
