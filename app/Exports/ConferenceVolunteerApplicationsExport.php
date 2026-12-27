<?php

namespace App\Exports;

use App\Models\ConferenceVolunteerApplication;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;

class ConferenceVolunteerApplicationsExport extends StringValueBinder implements FromQuery, WithCustomValueBinder, WithHeadings, WithMapping
{
    private int $lastApplicationId;

    private array $fields;

    public function __construct()
    {
        $this->lastApplicationId = (int) ConferenceVolunteerApplication::max('id');
        $this->fields = ConferenceVolunteerApplication::fieldLabels(
            $this->applications()->select('id', 'payload')->lazyById()
        );
    }

    public function query(): Builder
    {
        return $this->applications()->latest('id');
    }

    public function headings(): array
    {
        return [
            'Application ID',
            ...array_values($this->fields),
            'Submitted at',
        ];
    }

    public function map($application): array
    {
        return [
            $application->id,
            ...array_map($application->fieldValue(...), array_keys($this->fields)),
            $application->created_at->toDateTimeString(),
        ];
    }

    private function applications(): Builder
    {
        return ConferenceVolunteerApplication::where('id', '<=', $this->lastApplicationId);
    }
}
