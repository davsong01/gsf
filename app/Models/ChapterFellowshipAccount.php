<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChapterFellowshipAccount extends Model
{
    protected $fillable = [
        'bank_name',
        'account_name',
        'account_number',
        'sort_order',
    ];

    public function chapter()
    {
        return $this->belongsTo(Chapter::class);
    }
}
