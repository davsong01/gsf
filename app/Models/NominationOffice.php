<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NominationOffice extends Model
{
    protected $guarded = [];

    protected $casts = ['candidate_ids' => 'array'];

    public function nomination()
    {
        return $this->belongsTo(Nomination::class);
    }
}
