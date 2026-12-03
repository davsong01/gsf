<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Nomination extends Model
{
    protected $guarded = [];

    protected $casts = ['office_role_ids' => 'array', 'nominee_role_ids' => 'array', 'opens_at' => 'datetime', 'closes_at' => 'datetime'];

    public function campaigns()
    {
        return $this->belongsToMany(StakeholderCampaign::class, 'nomination_campaign', 'nomination_id', 'campaign_id');
    }

    public function offices()
    {
        return $this->hasMany(NominationOffice::class);
    }

    public function credentials()
    {
        return $this->hasMany(NominationCredential::class);
    }

    public function requiresCredentials(): bool
    {
        return $this->campaigns()->where('enable_nomination_access', true)->exists();
    }

    public function isOpen(): bool
    {
        return $this->status === 'published' && now()->gte($this->opens_at) && now()->lt($this->closes_at);
    }
}
