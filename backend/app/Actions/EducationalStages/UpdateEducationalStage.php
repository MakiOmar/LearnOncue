<?php

namespace App\Actions\EducationalStages;

use App\Models\EducationalStage;
use App\Services\TranslationWriteService;
use App\Support\NestedTranslations;
use Illuminate\Support\Facades\DB;

class UpdateEducationalStage
{
    public function __construct(
        private readonly TranslationWriteService $translations,
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public function handle(EducationalStage $stage, array $validated): EducationalStage
    {
        $nested = NestedTranslations::pull($validated);

        if (isset($validated['order'])) {
            $validated['sort_order'] = $validated['order'];
        }
        if (array_key_exists('image_url', $validated) && $validated['image_url'] === '') {
            $validated['image_url'] = null;
        }
        [$validated, $schoolTypeIds, $requiredSchoolTypes] = EducationalStagePivots::pull($validated);

        return DB::transaction(function () use ($stage, $validated, $nested, $schoolTypeIds, $requiredSchoolTypes) {
            $stage->update($validated);
            $this->translations->syncEducationalStage($stage, $nested);

            if (is_array($schoolTypeIds)) {
                $stage->schoolTypes()->sync(
                    EducationalStagePivots::map($schoolTypeIds, $requiredSchoolTypes, false)
                );
            }

            return $stage;
        });
    }
}
