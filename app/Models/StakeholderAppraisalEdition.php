<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StakeholderAppraisalEdition extends Model
{
    protected $guarded = [];

    protected $casts = [
        'opened_at' => 'datetime', 'closed_at' => 'datetime', 'archived_at' => 'datetime',
        'opens_at' => 'datetime', 'closes_at' => 'datetime',
    ];

    public function appraisals()
    {
        return $this->hasMany(StakeholderAppraisal::class, 'edition_id');
    }

    public static function current(): ?self
    {
        return static::where('year', now()->year)
            ->where('status', '!=', 'archived')
            ->whereNotNull('opens_at')->where('opens_at', '<=', now())
            ->whereNotNull('closes_at')->where('closes_at', '>', now())
            ->latest('id')->first();
    }

    public function isOpenNow(): bool
    {
        return (int) $this->year === (int) now()->year
            && $this->status !== 'archived'
            && $this->opens_at && $this->opens_at->lte(now())
            && $this->closes_at && $this->closes_at->gt(now());
    }

    public function getScheduleStatusAttribute(): string
    {
        if ($this->status === 'archived') return 'Archived';
        if (! $this->opens_at || ! $this->closes_at) return 'Unscheduled';
        if ($this->opens_at && $this->opens_at->isFuture()) return 'Scheduled';
        if ($this->closes_at && $this->closes_at->lte(now())) return 'Closed';
        return 'Open';
    }
}
