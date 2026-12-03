<?php

namespace App\Services;

use App\Models\Stakeholder;
use Illuminate\Support\Collection;

class StakeholderDirectoryService
{
    public function leaders(?array $roleIds = null): Collection
    {
        return Stakeholder::with(['designation', 'role', 'field', 'zone', 'user'])
            ->where('status', 'active')
            ->whereDoesntHave('role', fn ($query) => $query->where('slug', 'chapter-representative'))
            ->when($roleIds !== null, fn ($query) => $query->whereIn('role_id', $roleIds))
            ->get()->sortBy(fn (Stakeholder $person) => $this->sortKey($person))->values();
    }

    public function sortKey(Stakeholder $person): string
    {
        return sprintf('%05d-%02d-%s', $person->designation?->order ?? 99999, $person->role_id, mb_strtolower($person->name));
    }

    public function officeTitle(Stakeholder $person): string
    {
        $fallbacks = [1 => 'National Secretariat', 2 => 'National Campus Pastor', 3 => 'Field Pastor', 4 => 'Zonal Pastor', 6 => 'National Portfolio Officer', 7 => 'NEC Member', 8 => 'National President'];
        $title = $person->designation?->name ?: ($fallbacks[$person->role_id] ?? $person->role?->name ?? 'National Executive Committee');
        $scope = $person->zone?->name ?: $person->field?->name;
        if ($scope && ! str_contains(mb_strtolower($title), mb_strtolower($scope))) {
            $title .= ' — '.$scope;
        }
        return $title;
    }
}
