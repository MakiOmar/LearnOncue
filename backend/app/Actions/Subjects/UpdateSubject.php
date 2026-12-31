<?php

namespace App\Actions\Subjects;

use App\Models\Subject;
use App\Services\TranslationWriteService;
use App\Support\NestedTranslations;
use Illuminate\Support\Facades\DB;

class UpdateSubject
{
    public function __construct(
        private readonly TranslationWriteService $translations,
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public function handle(Subject $subject, array $validated): Subject
    {
        $nested = NestedTranslations::pull($validated);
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
            $subject,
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
            $subject->update($validated);
            $this->translations->syncSubject($subject, $nested);

            if (is_array($levelIds)) {
                $subject->levels()->sync(SubjectPivots::map($levelIds, $requiredLevels, false));
            }

            if (is_array($stageIds)) {
                $subject->educationalStages()->sync(SubjectPivots::map($stageIds, $requiredStages, false));
            }

            if (is_array($schoolTypeIds)) {
                $subject->schoolTypes()->sync(SubjectPivots::map($schoolTypeIds, $requiredSchoolTypes, false));
            }

            if (is_array($pathIds)) {
                $subject->educationalPaths()->sync(SubjectPivots::map($pathIds, $requiredPaths, false));
            }

            return $subject;
        });
    }
}
