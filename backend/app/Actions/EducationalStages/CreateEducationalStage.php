<?php

namespace App\Actions\EducationalStages;

use App\Models\EducationalStage;
use App\Models\SchoolType;
use App\Services\TranslationWriteService;
use App\Support\NestedTranslations;
use Illuminate\Support\Facades\DB;

class CreateEducationalStage
{
    public function __construct(
        private readonly TranslationWriteService $translations,
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public function handle(array $validated): EducationalStage
    {
        $nested = NestedTranslations::pull($validated);
        $validated['sort_order'] = $validated['order'];
        $validated['name'] = NestedTranslations::defaultText($nested, 'name');
        if (array_key_exists('image_url', $validated) && $validated['image_url'] === '') {
            $validated['image_url'] = null;
        }
        [$validated, $schoolTypeIds, $requiredSchoolTypes] = EducationalStagePivots::pull($validated);

        return DB::transaction(function () use ($validated, $nested, $schoolTypeIds, $requiredSchoolTypes) {
            $stage = EducationalStage::create($validated);
            $this->translations->syncEducationalStage($stage, $nested);

            if (is_array($schoolTypeIds)) {
                $stage->schoolTypes()->attach(
                    EducationalStagePivots::map($schoolTypeIds, $requiredSchoolTypes, true)
                );
            } else {
                $allSchoolTypes = SchoolType::all();
                $schoolTypeData = [];
                foreach ($allSchoolTypes as $index => $schoolType) {
                    $schoolTypeData[$schoolType->id] = [
                        'is_required' => false,
                        'sort_order' => $index,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
                $stage->schoolTypes()->attach($schoolTypeData);
            }

            return $stage;
        });
    }
}
