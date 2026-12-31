<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\Subject;
use App\Services\AcademicYearService;
use App\Support\Pagination;
use App\Support\RoleHelper;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class SubjectController extends Controller
{
    use ApiResponse;

    /**
     * Display a listing of subjects.
     */
    public function index(Request $request)
    {
        $query = Subject::with(['educationalStage', 'educationalPath', 'levels', 'educationalStages', 'schoolTypes', 'educationalPaths']);

        // Filter by educational stage
        if ($request->has('educational_stage_id')) {
            $query->where('educational_stage_id', $request->educational_stage_id);
        }

        // Filter by educational path
        if ($request->has('educational_path_id')) {
            $query->where('educational_path_id', $request->educational_path_id);
        }

        // Filter by teaching language
        if ($request->has('teaching_language')) {
            $query->where('teaching_language', $request->teaching_language);
        }

        $viewer = $request->user('sanctum') ?? $request->user();
        $teacherId = RoleHelper::isTeacher($viewer) ? (int) $viewer->id : null;
        if ($teacherId && $request->boolean('mine')) {
            $taughtIds = Course::query()->where('instructor_id', $teacherId)->pluck('subject_id')
                ->merge($viewer->subjects()->pluck('subjects.id'))
                ->filter()
                ->unique()
                ->values();
            $query->whereIn('id', $taughtIds);
        }

        \App\Support\LocaleListing::constrainReference($query);
        $subjects = $query->limit(Pagination::catalogCap())->get();
        \App\Support\TranslationApiHelper::presentSubjects($subjects, $request, false);
        \App\Support\TranslationApiHelper::presentNestedLoaded($subjects, $request, false);

        if ($teacherId) {
            $year = app(AcademicYearService::class)->current();
            $courseIds = Course::query()->where('instructor_id', $teacherId)->pluck('id');
            $studentCounts = CourseEnrollment::query()
                ->whereIn('course_enrollments.course_id', $courseIds)
                ->whereIn('course_enrollments.status', ['active', 'completed'])
                ->when($year, fn ($inner) => $inner->where('course_enrollments.academic_year', $year))
                ->join('courses', 'courses.id', '=', 'course_enrollments.course_id')
                ->selectRaw('courses.subject_id, COUNT(DISTINCT course_enrollments.user_id) as students_count')
                ->groupBy('courses.subject_id')
                ->pluck('students_count', 'subject_id');
            $subjects->each(function (Subject $subject) use ($studentCounts) {
                $subject->setAttribute('students_count', (int) ($studentCounts[$subject->id] ?? 0));
            });
        }

        return $this->successResponse($subjects, api_message('subjects_retrieved_successfully'));
    }

    /**
     * Store a newly created subject.
     */
    public function store(\App\Http\Requests\StoreSubjectRequest $request)
    {
        $validated = $request->validated();

        $translations = \App\Support\NestedTranslations::pull($validated);
        $validated['name'] = \App\Support\NestedTranslations::defaultText($translations, 'name');
        $subject = Subject::create($validated);
        app(\App\Services\TranslationWriteService::class)->syncSubject($subject, $translations);

        // Attach levels if provided
        if (isset($validated['level_ids']) && is_array($validated['level_ids'])) {
            $requiredLevels = $validated['required_levels'] ?? [];
            
            $levelData = [];
            foreach ($validated['level_ids'] as $index => $levelId) {
                $levelData[$levelId] = [
                    'is_required' => in_array($levelId, $requiredLevels),
                    'sort_order' => $index,
                    'created_at' => now(),
                    'updated_at' => now()
                ];
            }
            
            $subject->levels()->attach($levelData);
        }

        // Attach educational stages if provided
        if (isset($validated['educational_stage_ids']) && is_array($validated['educational_stage_ids'])) {
            $requiredStages = $validated['required_stages'] ?? [];
            
            $stageData = [];
            foreach ($validated['educational_stage_ids'] as $index => $stageId) {
                $stageData[$stageId] = [
                    'is_required' => in_array($stageId, $requiredStages),
                    'sort_order' => $index,
                    'created_at' => now(),
                    'updated_at' => now()
                ];
            }
            
            $subject->educationalStages()->attach($stageData);
        }

        // Attach school types if provided
        if (isset($validated['school_type_ids']) && is_array($validated['school_type_ids'])) {
            $requiredSchoolTypes = $validated['required_school_types'] ?? [];
            
            $schoolTypeData = [];
            foreach ($validated['school_type_ids'] as $index => $schoolTypeId) {
                $schoolTypeData[$schoolTypeId] = [
                    'is_required' => in_array($schoolTypeId, $requiredSchoolTypes),
                    'sort_order' => $index,
                    'created_at' => now(),
                    'updated_at' => now()
                ];
            }
            
            $subject->schoolTypes()->attach($schoolTypeData);
        }

        // Attach educational paths if provided
        if (isset($validated['educational_path_ids']) && is_array($validated['educational_path_ids'])) {
            $requiredPaths = $validated['required_paths'] ?? [];
            
            $pathData = [];
            foreach ($validated['educational_path_ids'] as $index => $pathId) {
                $pathData[$pathId] = [
                    'is_required' => in_array($pathId, $requiredPaths),
                    'sort_order' => $index,
                    'created_at' => now(),
                    'updated_at' => now()
                ];
            }
            
            $subject->educationalPaths()->attach($pathData);
        }

        $subject->load(['educationalStage', 'educationalPath', 'levels', 'educationalStages', 'schoolTypes', 'educationalPaths']);
        \App\Support\TranslationApiHelper::presentSubjects(collect([$subject]), $request, false);
        \App\Support\TranslationApiHelper::presentNestedLoaded($subject, $request, false);

        return $this->successResponse(
            $subject, api_message('subject_created_successfully'),
            201
        );
    }

    /**
     * Display the specified subject.
     */
    public function show(\Illuminate\Http\Request $request, Subject $subject)
    {
        $subject->load(['educationalStage', 'educationalPath', 'levels', 'educationalStages', 'schoolTypes', 'educationalPaths']);
        \App\Support\TranslationApiHelper::presentSubjects(collect([$subject]), $request, false);
        \App\Support\TranslationApiHelper::presentNestedLoaded($subject, $request, false);

        return $this->successResponse(
            $subject, api_message('subject_retrieved_successfully')
        );
    }

    /**
     * Update the specified subject.
     */
    public function update(\App\Http\Requests\UpdateSubjectRequest $request, Subject $subject)
    {
        $validated = $request->validated();
        $translations = \App\Support\NestedTranslations::pull($validated);
        $subject->update($validated);
        app(\App\Services\TranslationWriteService::class)->syncSubject($subject, $translations);

        // Update levels if provided
        if (isset($validated['level_ids'])) {
            $requiredLevels = $validated['required_levels'] ?? [];
            
            $levelData = [];
            foreach ($validated['level_ids'] as $index => $levelId) {
                $levelData[$levelId] = [
                    'is_required' => in_array($levelId, $requiredLevels),
                    'sort_order' => $index,
                    'updated_at' => now()
                ];
            }
            
            $subject->levels()->sync($levelData);
        }

        // Update educational stages if provided
        if (isset($validated['educational_stage_ids'])) {
            $requiredStages = $validated['required_stages'] ?? [];
            
            $stageData = [];
            foreach ($validated['educational_stage_ids'] as $index => $stageId) {
                $stageData[$stageId] = [
                    'is_required' => in_array($stageId, $requiredStages),
                    'sort_order' => $index,
                    'updated_at' => now()
                ];
            }
            
            $subject->educationalStages()->sync($stageData);
        }

        // Update school types if provided
        if (isset($validated['school_type_ids'])) {
            $requiredSchoolTypes = $validated['required_school_types'] ?? [];
            
            $schoolTypeData = [];
            foreach ($validated['school_type_ids'] as $index => $schoolTypeId) {
                $schoolTypeData[$schoolTypeId] = [
                    'is_required' => in_array($schoolTypeId, $requiredSchoolTypes),
                    'sort_order' => $index,
                    'updated_at' => now()
                ];
            }
            
            $subject->schoolTypes()->sync($schoolTypeData);
        }

        // Update educational paths if provided
        if (isset($validated['educational_path_ids'])) {
            $requiredPaths = $validated['required_paths'] ?? [];
            
            $pathData = [];
            foreach ($validated['educational_path_ids'] as $index => $pathId) {
                $pathData[$pathId] = [
                    'is_required' => in_array($pathId, $requiredPaths),
                    'sort_order' => $index,
                    'updated_at' => now()
                ];
            }
            
            $subject->educationalPaths()->sync($pathData);
        }

        $subject->load(['educationalStage', 'educationalPath', 'levels', 'educationalStages', 'schoolTypes', 'educationalPaths']);
        \App\Support\TranslationApiHelper::presentSubjects(collect([$subject]), $request, false);
        \App\Support\TranslationApiHelper::presentNestedLoaded($subject, $request, false);

        return $this->successResponse(
            $subject, api_message('subject_updated_successfully')
        );
    }

    /**
     * Remove the specified subject.
     */
    public function destroy(Subject $subject)
    {
        // Check if subject has related content
        if ($subject->content()->exists() || $subject->courses()->exists()) {
            return $this->errorResponse(api_message('cannot_delete_subject_with_associated_courses_or_content'), 422);
        }

        $subject->delete();
        return $this->successResponse(null, api_message('subject_deleted_successfully'));
    }

    /**
     * Get subjects by educational stage.
     */
    public function byStage($stageId)
    {
        $subjects = Subject::where(function ($query) use ($stageId) {
            $query->where('educational_stage_id', $stageId)
                ->orWhereHas('educationalStages', fn ($stages) => $stages->where('educational_stages.id', $stageId));
        })
            ->with(['educationalStage', 'educationalPath', 'levels', 'educationalStages', 'schoolTypes', 'educationalPaths']);
        \App\Support\LocaleListing::constrainReference($subjects);
        $subjects = $subjects->limit(Pagination::catalogCap())->get();
        \App\Support\TranslationApiHelper::presentSubjects($subjects, request(), true);
        \App\Support\TranslationApiHelper::presentNestedLoaded($subjects, request(), true);

        return $this->successResponse($subjects, api_message('subjects_retrieved_successfully'));
    }

    /**
     * Get subjects by educational path.
     */
    public function byPath($pathId)
    {
        $subjects = Subject::where('educational_path_id', $pathId)
            ->with(['educationalStage', 'educationalPath']);
        \App\Support\LocaleListing::constrainReference($subjects);
        $subjects = $subjects->limit(Pagination::catalogCap())->get();
        \App\Support\TranslationApiHelper::presentSubjects($subjects, request(), true);
        \App\Support\TranslationApiHelper::presentNestedLoaded($subjects, request(), true);

        return $this->successResponse($subjects, api_message('subjects_retrieved_successfully'));
    }

    /**
     * Check if a subject with the same Arabic or English name already exists.
     */
    public function checkDuplicate(Request $request)
    {
        $validated = $request->validate(array_merge([
            'exclude_id' => 'nullable|integer|exists:subjects,id',
        ], app(\App\Services\TranslationWriteService::class)->nestedTranslationRules(['name'], 255)));

        $excludeId = $validated['exclude_id'] ?? null;
        $duplicates = [];
        foreach (($validated['translations'] ?? []) as $locale => $fields) {
            $name = trim((string) ($fields['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $query = Subject::whereHas('translations', function ($translations) use ($locale, $name) {
                $translations->where('locale', $locale)->whereRaw('LOWER(name) = ?', [strtolower($name)]);
            });
            if ($excludeId) {
                $query->where('id', '!=', $excludeId);
            }
            if ($query->exists()) {
                $duplicates[$locale] = true;
            }
        }

        return $this->successResponse([
            'exists' => !empty($duplicates),
            'duplicates' => $duplicates,
        ], api_message('duplicate_check_completed'));
    }

    /**
     * Bulk operations for subjects (admin only).
     */
    public function bulkOperations(Request $request)
    {
        $validated = $request->validate([
            'action' => 'required|in:activate,deactivate,delete',
            'subject_ids' => 'required|array|min:1|max:500',
            'subject_ids.*' => 'integer|distinct|exists:subjects,id',
        ]);

        $subjects = Subject::whereIn('id', $validated['subject_ids']);
        $count = 0;

        switch ($validated['action']) {
            case 'activate':
                $count = $subjects->update(['is_active' => true]);
                break;

            case 'deactivate':
                $count = $subjects->update(['is_active' => false]);
                break;

            case 'delete':
                if ($blocked = $this->subjectBlockedFromDelete($validated['subject_ids'])) {
                    return $this->errorResponse(
                        api_message('cannot_delete_named_subject_with_associated_courses_or_content', ['name' => $blocked->name]),
                        422
                    );
                }
                $count = Subject::whereIn('id', $validated['subject_ids'])->delete();
                break;
        }

        return $this->successResponse([
            'action' => $validated['action'],
            'affected_count' => $count,
            'subject_ids' => $validated['subject_ids'],
        ], api_message('bulk_action_completed_successfully', ['action' => $validated['action']]));
    }

    /**
     * Delete multiple subjects.
     */
    public function deleteMultiple(Request $request)
    {
        $validated = $request->validate([
            'ids' => 'required|array|min:1|max:500',
            'ids.*' => 'integer|distinct|exists:subjects,id',
        ]);

        if ($blocked = $this->subjectBlockedFromDelete($validated['ids'])) {
            return $this->errorResponse(
                api_message('cannot_delete_named_subject_with_associated_courses_or_content', ['name' => $blocked->name]),
                422
            );
        }

        $deletedCount = Subject::whereIn('id', $validated['ids'])->delete();
        
        return $this->successResponse(
            ['deleted_count' => $deletedCount], 
            api_message('subjects_deleted_count', ['count' => $deletedCount])
        );
    }

    private function subjectBlockedFromDelete(array $ids): ?Subject
    {
        return Subject::query()
            ->whereIn('id', $ids)
            ->where(function ($query) {
                $query->whereHas('content')->orWhereHas('courses');
            })
            ->first();
    }
} 