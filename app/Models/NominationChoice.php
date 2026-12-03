<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NominationChoice extends Model
{
    protected $guarded = [];

    public function office()
    {
        return $this->belongsTo(NominationOffice::class, 'office_id');
    }
}
