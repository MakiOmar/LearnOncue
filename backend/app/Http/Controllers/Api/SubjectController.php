<?php

namespace App\Http\Controllers\Api;

use App\Actions\Subjects\BulkSubjectOperations;
use App\Actions\Subjects\CreateSubject;
use App\Actions\Subjects\DeleteSubject;
use App\Actions\Subjects\DeleteSubjects;
use App\Actions\Subjects\UpdateSubject;
use App\Http\Controllers\Controller;
use App\Http\Requests\BulkSubjectOperationsRequest;
use App\Http\Requests\DeleteMultipleSubjectsRequest;
use App\Http\Requests\StoreSubjectRequest;
use App\Http\Requests\UpdateSubjectRequest;
use App\Http\Resources\SubjectResource;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\Subject;
use App\Services\AcademicYearService;
use App\Services\TranslationWriteService;
use App\Support\LocaleListing;
use App\Support\Pagination;
use App\Support\RoleHelper;
use App\Support\TranslationApiHelper;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SubjectController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly CreateSubject $createSubject,
        private readonly UpdateSubject $updateSubject,
        private readonly DeleteSubject $deleteSubject,
        private readonly DeleteSubjects $deleteSubjects,
        private readonly BulkSubjectOperations $bulkSubjectOperations,
        private readonly AcademicYearService $years,
        private readonly TranslationWriteService $translations,
        private readonly TranslationApiHelper $translationApi,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'educational_stage_id' => 'sometimes|integer|min:1',
            'educational_path_id' => 'sometimes|integer|min:1',
            'teaching_language' => 'sometimes|nullable|string|max:255',
            'mine' => 'sometimes|boolean',
        ]);

        $query = Subject::with(['educationalStage', 'educationalPath', 'levels', 'educationalStages', 'schoolTypes', 'educationalPaths']);

        if (array_key_exists('educational_stage_id', $filters)) {
            $query->where('educational_stage_id', $filters['educational_stage_id']);
        }

        if (array_key_exists('educational_path_id', $filters)) {
            $pathId = $filters['educational_path_id'];
            $query->where(function ($inner) use ($pathId) {
                $inner->where('path_id', $pathId)
                    ->orWhereHas('educationalPaths', fn ($paths) => $paths->where('educational_paths.id', $pathId));
            });
        }

        if (array_key_exists('teaching_language', $filters) && $filters['teaching_language'] !== null) {
            $query->whereHas('schoolTypes', function ($schoolTypes) use ($filters) {
                $schoolTypes->where('teaching_language', $filters['teaching_language']);
            });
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

        LocaleListing::constrainReference($query);
        $subjects = $query->limit(Pagination::catalogCap())->get();
        $this->translationApi->presentSubjects($subjects, $request, false);
        $this->translationApi->presentNestedLoaded($subjects, $request, false);

        if ($teacherId) {
            $year = $this->years->current();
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

        return $this->successResponse(SubjectResource::collection($subjects)->resolve(), api_message('subjects_retrieved_successfully'));
    }

    public function store(StoreSubjectRequest $request): JsonResponse
    {
        $subject = $this->createSubject->handle($request->validated());
        $subject->load(['educationalStage', 'educationalPath', 'levels', 'educationalStages', 'schoolTypes', 'educationalPaths']);
        $this->translationApi->presentSubjects(collect([$subject]), $request, false);
        $this->translationApi->presentNestedLoaded($subject, $request, false);

        return $this->successResponse((new SubjectResource($subject))->resolve(), api_message('subject_created_successfully'), 201);
    }

    public function show(Request $request, Subject $subject): JsonResponse
    {
        $subject->load(['educationalStage', 'educationalPath', 'levels', 'educationalStages', 'schoolTypes', 'educationalPaths']);
        $this->translationApi->presentSubjects(collect([$subject]), $request, false);
        $this->translationApi->presentNestedLoaded($subject, $request, false);

        return $this->successResponse((new SubjectResource($subject))->resolve(), api_message('subject_retrieved_successfully'));
    }

    public function update(UpdateSubjectRequest $request, Subject $subject): JsonResponse
    {
        $subject = $this->updateSubject->handle($subject, $request->validated());
        $subject->load(['educationalStage', 'educationalPath', 'levels', 'educationalStages', 'schoolTypes', 'educationalPaths']);
        $this->translationApi->presentSubjects(collect([$subject]), $request, false);
        $this->translationApi->presentNestedLoaded($subject, $request, false);

        return $this->successResponse((new SubjectResource($subject))->resolve(), api_message('subject_updated_successfully'));
    }

    public function destroy(Subject $subject): JsonResponse
    {
        $this->authorize('delete', $subject);

        if (! $this->deleteSubject->handle($subject)) {
            return $this->errorResponse(api_message('cannot_delete_subject_with_associated_courses_or_content'), 422);
        }

        return $this->successResponse(null, api_message('subject_deleted_successfully'));
    }

    public function byStage($stageId): JsonResponse
    {
        $subjects = Subject::where(function ($query) use ($stageId) {
            $query->where('educational_stage_id', $stageId)
                ->orWhereHas('educationalStages', fn ($stages) => $stages->where('educational_stages.id', $stageId));
        })
            ->with(['educationalStage', 'educationalPath', 'levels', 'educationalStages', 'schoolTypes', 'educationalPaths']);
        LocaleListing::constrainReference($subjects);
        $subjects = $subjects->limit(Pagination::catalogCap())->get();
        $this->translationApi->presentSubjects($subjects, request(), true);
        $this->translationApi->presentNestedLoaded($subjects, request(), true);

        return $this->successResponse(SubjectResource::collection($subjects)->resolve(), api_message('subjects_retrieved_successfully'));
    }

    public function byPath($pathId): JsonResponse
    {
        $subjects = Subject::where(function ($query) use ($pathId) {
            $query->where('path_id', $pathId)
                ->orWhereHas('educationalPaths', fn ($paths) => $paths->where('educational_paths.id', $pathId));
        })
            ->with(['educationalStage', 'educationalPath']);
        LocaleListing::constrainReference($subjects);
        $subjects = $subjects->limit(Pagination::catalogCap())->get();
        $this->translationApi->presentSubjects($subjects, request(), true);
        $this->translationApi->presentNestedLoaded($subjects, request(), true);

        return $this->successResponse(SubjectResource::collection($subjects)->resolve(), api_message('subjects_retrieved_successfully'));
    }

    public function checkDuplicate(Request $request): JsonResponse
    {
        $validated = $request->validate(array_merge([
            'exclude_id' => 'nullable|integer|exists:subjects,id',
        ], $this->translations->nestedTranslationRules(['name'], 255)));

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
            'exists' => ! empty($duplicates),
            'duplicates' => $duplicates,
        ], api_message('duplicate_check_completed'));
    }

    public function bulkOperations(BulkSubjectOperationsRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $result = $this->bulkSubjectOperations->handle($validated['action'], $validated['subject_ids']);

        if ($result['blocked']) {
            return $this->errorResponse(api_message('cannot_delete_named_subject_with_associated_courses_or_content', ['name' => $result['blocked']->name]), 422);
        }

        return $this->successResponse([
            'action' => $validated['action'],
            'affected_count' => $result['affected_count'],
            'subject_ids' => $validated['subject_ids'],
        ], api_message('bulk_action_completed_successfully', ['action' => $validated['action']]));
    }

    public function deleteMultiple(DeleteMultipleSubjectsRequest $request): JsonResponse
    {
        $result = $this->deleteSubjects->handle($request->validated('ids'));

        if ($result['blocked']) {
            return $this->errorResponse(api_message('cannot_delete_named_subject_with_associated_courses_or_content', ['name' => $result['blocked']->name]), 422);
        }

        return $this->successResponse(
            ['deleted_count' => $result['deleted_count']],
            api_message('subjects_deleted_count', ['count' => $result['deleted_count']]),
        );
    }
}
