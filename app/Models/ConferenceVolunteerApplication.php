<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ConferenceVolunteerApplication extends Model
{
    public const FIELDS = [
        'name' => [
            'label' => 'Name',
            'type' => 'text',
            'required' => true,
            'max' => 120,
            'autocomplete' => 'name',
        ],
        'fellowship' => [
            'label' => 'Fellowship / Assembly',
            'type' => 'chapter',
            'required' => true,
            'max' => 160,
            'hint' => 'Search for your chapter, or choose Other to enter your assembly.',
        ],
        'phone' => [
            'label' => 'Phone number',
            'type' => 'tel',
            'required' => true,
            'max' => 30,
            'autocomplete' => 'tel',
            'rules' => ['regex:/^(?=(?:\D*\d){7,15}\D*$)\+?[0-9(). -]+$/D'],
        ],
        'email' => [
            'label' => 'Email',
            'type' => 'email',
            'required' => false,
            'max' => 255,
            'autocomplete' => 'email',
            'rules' => ['email:rfc'],
        ],
        'skills' => [
            'label' => 'Skills',
            'type' => 'checkbox',
            'required' => true,
            'hint' => 'Select at least one.',
            'options' => [
                'content_creation' => 'Content Creation',
                'content_writing' => 'Content Writing',
                'graphic_design' => 'Graphic Design',
                'photography' => 'Photography',
                'presentation' => 'Presentation',
                'videography' => 'Videography',
            ],
        ],
        'portfolio' => [
            'label' => 'Portfolio',
            'type' => 'url',
            'required' => false,
            'max' => 2048,
            'hint' => 'Share a public link to your portfolio or work samples.',
            'rules' => ['url:http,https'],
        ],
        'attendance' => [
            'label' => 'Attending the conference',
            'question' => 'Will you be coming for the conference?',
            'type' => 'radio',
            'required' => true,
            'options' => ['yes' => 'Yes', 'no' => 'No'],
        ],
    ];

    protected $fillable = ['payload'];

    protected $casts = ['payload' => 'array'];

    public static function fieldLabels(iterable $applications = []): array
    {
        $labels = array_map(fn (array $field) => $field['label'], self::FIELDS);

        foreach ($applications as $application) {
            foreach (array_keys($application->payload ?? []) as $key) {
                $labels[$key] ??= Str::headline($key);
            }
        }

        return $labels;
    }

    public function fieldValue(string $key): ?string
    {
        $value = $this->payload[$key] ?? null;
        $options = self::FIELDS[$key]['options'] ?? [];

        if (is_array($value)) {
            return implode(', ', array_map(fn ($item) => $options[$item] ?? $item, $value));
        }

        return $value === null ? null : ($options[$value] ?? (string) $value);
    }
}
