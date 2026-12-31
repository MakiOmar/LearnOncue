<?php

namespace App\Actions\Subjects;

use App\Models\Subject;
use App\Services\TranslationWriteService;
use App\Support\NestedTranslations;
use Illuminate\Support\Facades\DB;

class CreateSubject
{
    public function __construct(
        private readonly TranslationWriteService $translations,
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public function handle(array $validated): Subject
    {
        $nested = NestedTranslations::pull($validated);
        $validated['name'] = NestedTranslations::defaultText($nested, 'name');
        [
            $validated,
            $levelIds,
            $requiredLevels,
            $stageIds,
            $requiredStages,
            $schoolTypeIds,
            $requiredSchoolTypes,
            $pathIds,
            $requiredPaths,
        ] = SubjectPivots::pull($validated);

        return DB::transaction(function () use (
            $validated,
            $nested,
            $levelIds,
            $requiredLevels,
            $stageIds,
            $requiredStages,
            $schoolTypeIds,
            $requiredSchoolTypes,
            $pathIds,
            $requiredPaths,
        ) {
            $subject = Subject::create($validated);
            $this->translations->syncSubject($subject, $nested);

            if (is_array($levelIds)) {
                $subject->levels()->attach(SubjectPivots::map($levelIds, $requiredLevels, true));
            }

            if (is_array($stageIds)) {
                $subject->educationalStages()->attach(SubjectPivots::map($stageIds, $requiredStages, true));
            }

            if (is_array($schoolTypeIds)) {
                $subject->schoolTypes()->attach(SubjectPivots::map($schoolTypeIds, $requiredSchoolTypes, true));
            }

            if (is_array($pathIds)) {
                $subject->educationalPaths()->attach(SubjectPivots::map($pathIds, $requiredPaths, true));
            }

            return $subject;
        });
    }
}
