<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NominationCredential extends Model
{
    protected $guarded = [];

    protected $hidden = ['secret', 'secret_hash'];

    protected $casts = ['secret' => 'encrypted', 'last_submitted_at' => 'datetime'];

    public function getParticipantLabelAttribute(): string
    {
        return $this->participant_name ?: $this->email;
    }

    public function nomination()
    {
        return $this->belongsTo(Nomination::class);
    }

    public function choices()
    {
        return $this->hasMany(NominationChoice::class, 'credential_id');
    }
}
