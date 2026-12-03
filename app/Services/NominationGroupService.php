<?php

namespace App\Services;

use App\Models\Nomination;
use App\Models\Stakeholder;
use Illuminate\Validation\ValidationException;

class NominationGroupService
{
    public function sync(Nomination $nomination): void
    {
        $directory = app(StakeholderDirectoryService::class);
        $occupants = $directory->leaders($nomination->office_role_ids);
        $candidateIds = $occupants->pluck('id')->map(fn ($id) => (int) $id)->all();

        if ($occupants->isEmpty()) {
            throw ValidationException::withMessages(['office_role_ids' => 'The selected office groups have no stakeholders.']);
        }
        if (empty($candidateIds)) {
            throw ValidationException::withMessages(['nominee_role_ids' => 'The selected nominee groups have no stakeholders.']);
        }

        $activeIds = [];
        foreach ($occupants as $occupant) {
            $title = $directory->officeTitle($occupant);
            // Reuse the existing office so saved choices keep their office ID.
            $office = $nomination->offices()->where('incumbent_id', $occupant->id)->first()
                ?? $nomination->offices()->make();
            $office->fill([
                'title' => $title ?: 'Stakeholder office',
                'incumbent_id' => $occupant->id,
                'incumbent_name' => $occupant->name,
                'incumbent_photo' => $occupant->avatar ?: $occupant->user?->avatar,
                'candidate_ids' => $candidateIds,
                'enabled' => true,
            ])->save();
            $activeIds[] = $office->id;
        }
        // Retain historical choices when an office group is removed.
        $nomination->offices()->whereNotIn('id', $activeIds)->update(['enabled' => false]);
    }
}
