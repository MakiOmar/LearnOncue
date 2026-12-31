<?php

namespace App\Actions\EducationalPaths;

use App\Models\EducationalPath;
use App\Services\TranslationWriteService;
use App\Support\NestedTranslations;
use Illuminate\Support\Facades\DB;

class CreateEducationalPath
{
    public function __construct(
        private readonly TranslationWriteService $translations,
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public function handle(array $validated): EducationalPath
    {
        $nested = NestedTranslations::pull($validated);
        $validated['name'] = NestedTranslations::defaultText($nested, 'name');
        [$validated, $schoolTypeIds, $requiredSchoolTypes, $levelIds, $requiredLevels] = EducationalPathPivots::pull($validated);

        return DB::transaction(function () use ($validated, $nested, $schoolTypeIds, $requiredSchoolTypes, $levelIds, $requiredLevels) {
            $path = EducationalPath::create($validated);
            $this->translations->syncEducationalPath($path, $nested);

            if (is_array($schoolTypeIds)) {
                $path->schoolTypes()->attach(
                    EducationalPathPivots::map($schoolTypeIds, $requiredSchoolTypes, true)
                );
            }

            if (is_array($levelIds)) {
                $path->levels()->attach(
                    EducationalPathPivots::map($levelIds, $requiredLevels, true)
                );
            }

            return $path;
        });
    }
}
