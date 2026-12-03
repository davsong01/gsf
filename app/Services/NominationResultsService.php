<?php

namespace App\Services;

use App\Models\Nomination;
use App\Models\Stakeholder;

class NominationResultsService
{
    public function summaryRows(Nomination $nomination): array
    {
        return $this->data($nomination)['officeResults']->map(function ($result) {
            $leaders = $result['candidates']->where('rank', 1);

            return [
                'Office' => $result['office']->title,
                'Total nominations' => $result['total'],
                'Most nominated' => $leaders->isEmpty() ? 'No nominations' : $leaders->pluck('name')->join('; '),
                'Nominations per leading nominee' => $leaders->first()['count'] ?? 0,
            ];
        })->all();
    }

    public function data(Nomination $nomination): array
    {
        $offices = $nomination->offices()->get();
        $credentials = $nomination->credentials()->with('choices.office')->orderByDesc('last_submitted_at')->get();
        $choices = $credentials->flatMap->choices;
        $people = Stakeholder::withTrashed()->with('user')->whereIn('id', $choices->pluck('candidate_id'))->get()->keyBy('id');
        $participants = $credentials->keyBy('id');
        $officeResults = $offices->map(function ($office) use ($choices, $people, $participants) {
            $selections = $choices->where('office_id', $office->id);
            $rows = $selections->groupBy('candidate_id')->map(function ($items, $candidateId) use ($people, $participants, $selections) {
                $person = $people->get($candidateId);

                return [
                    'name' => $items->first()->candidate_name,
                    'photo' => $person?->avatar ?: $person?->user?->avatar,
                    'count' => $items->count(),
                    'percent' => $selections->count() ? round($items->count() / $selections->count() * 100, 1) : 0,
                    'nominators' => $items->map(fn ($choice) => $participants->get($choice->credential_id))->filter()->values(),
                ];
            })->sort(fn ($a, $b) => ($b['count'] <=> $a['count']) ?: strcasecmp($a['name'], $b['name']))->values();
            $rank = 0;
            $previous = null;
            $rows = $rows->map(function ($row, $index) use (&$rank, &$previous) {
                if ($previous !== $row['count']) {
                    $rank = $index + 1;
                }
                $previous = $row['count'];

                return [...$row, 'rank' => $rank];
            });

            return ['office' => $office, 'total' => $selections->count(), 'candidates' => $rows];
        });

        return compact('credentials', 'officeResults') + [
            'summary' => [
                'access_records' => $credentials->count(),
                'submitted' => $credentials->whereNotNull('last_submitted_at')->count(),
                'not_submitted' => $credentials->whereNull('last_submitted_at')->count(),
                'nominations' => $choices->count(),
                'offices' => $offices->where('enabled', true)->count(),
            ],
        ];
    }
}
