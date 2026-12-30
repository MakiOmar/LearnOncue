<?php

namespace App\Services;

use App\Models\HomepageSection;
use App\Support\Homepage\SectionTypeRegistry;
use Illuminate\Validation\ValidationException;

class HomepageSectionService
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): HomepageSection
    {
        $type = (string) ($attributes['type'] ?? '');

        if (! SectionTypeRegistry::has($type)) {
            throw ValidationException::withMessages([
                'type' => ['Unknown homepage section type.'],
            ]);
        }

        if (SectionTypeRegistry::isSingleton($type)
            && HomepageSection::query()->where('type', $type)->exists()) {
            throw ValidationException::withMessages([
                'type' => ['Only one section of this type is allowed.'],
            ]);
        }

        return HomepageSection::create($attributes);
    }
}