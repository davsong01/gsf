<?php

namespace App\Services;

use App\Models\Nomination;
use App\Models\StakeholderCampaign;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FormDuplicationService
{
    public function campaign(StakeholderCampaign $source): StakeholderCampaign
    {
        return DB::transaction(function () use ($source) {
            $copy = $source->replicate();
            $copy->setRelations([]);
            $copy->title = Str::limit($source->title, 245, '').' (copy)';
            $copy->slug = Str::limit($source->slug, 210, '').'-copy-'.Str::uuid();
            $copy->status = 'draft';
            $copy->save();
            $questions = $source->questions()->get()->mapWithKeys(fn ($question) => [
                $question->id => ['position' => $question->pivot->position],
            ])->all();
            $copy->questions()->sync($questions);
            $copy->nominations()->sync($source->nominations()->pluck('nominations.id')->all());

            return $copy;
        });
    }

    public function nomination(Nomination $source): Nomination
    {
        return DB::transaction(function () use ($source) {
            $copy = $source->replicate();
            $copy->setRelations([]);
            $copy->title = Str::limit($source->title, 245, '').' (copy)';
            $copy->slug = Str::limit($source->slug, 155, '').'-copy-'.Str::uuid();
            $copy->status = 'draft';
            $copy->save();
            $copy->campaigns()->sync($source->campaigns()->pluck('stakeholder_campaigns.id')->all());
            foreach ($source->offices()->get() as $office) {
                $newOffice = $office->replicate();
                $newOffice->setRelations([]);
                $newOffice->nomination_id = $copy->id;
                $newOffice->save();
            }

            return $copy;
        });
    }
}
