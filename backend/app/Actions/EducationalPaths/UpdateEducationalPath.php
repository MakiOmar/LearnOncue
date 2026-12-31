<?php

namespace App\Actions\EducationalPaths;

use App\Models\EducationalPath;
use App\Services\TranslationWriteService;
use App\Support\NestedTranslations;
use Illuminate\Support\Facades\DB;

class UpdateEducationalPath
{
    public function __construct(
        private readonly TranslationWriteService $translations,
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public function handle(EducationalPath $path, array $validated): EducationalPath
    {
        $nested = NestedTranslations::pull($validated);
        [$validated, $schoolTypeIds, $requiredSchoolTypes, $levelIds, $requiredLevels] = EducationalPathPivots::pull($validated);

        return DB::transaction(function () use ($path, $validated, $nested, $schoolTypeIds, $requiredSchoolTypes, $levelIds, $requiredLevels) {
            $path->update($validated);
            $this->translations->syncEducationalPath($path, $nested);

            if (is_array($schoolTypeIds)) {
                $path->schoolTypes()->sync(
                    EducationalPathPivots::map($schoolTypeIds, $requiredSchoolTypes, false)
                );
            }

            if (is_array($levelIds)) {
                $path->levels()->sync(
                    EducationalPathPivots::map($levelIds, $requiredLevels, false)
                );
            }

            return $path;
        });
    }
}
