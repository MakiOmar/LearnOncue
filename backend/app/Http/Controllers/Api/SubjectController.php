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
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SubjectController extends Controller
{
    public function __construct(
        private readonly CreateSubject $createSubject,
        private readonly UpdateSubject $updateSubject,
        private readonly DeleteSubject $deleteSubject,
        private readonly DeleteSubjects $deleteSubjects,
        private readonly BulkSubjectOperations $bulkSubjectOperations,
        private readonly AcademicYearService $years,
        private readonly TranslationWriteService $translations,
    ) {}

    public function index(Request $request): JsonResponse
    {
        try {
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
            TranslationApiHelper::presentSubjects($subjects, $request, false);
            TranslationApiHelper::presentNestedLoaded($subjects, $request, false);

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

            return response()->json([
                'success' => true,
                'message' => api_message('subjects_retrieved_successfully'),
                'data' => SubjectResource::collection($subjects)->resolve(),
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => api_message('error_retrieving_subjects'),
            ], 500);
        }
    }

    public function store(StoreSubjectRequest $request): JsonResponse
    {
        try {
            $subject = $this->createSubject->handle($request->validated());
            $subject->load(['educationalStage', 'educationalPath', 'levels', 'educationalStages', 'schoolTypes', 'educationalPaths']);
            TranslationApiHelper::presentSubjects(collect([$subject]), $request, false);
            TranslationApiHelper::presentNestedLoaded($subject, $request, false);

            return response()->json([
                'success' => true,
                'message' => api_message('subject_created_successfully'),
                'data' => (new SubjectResource($subject))->resolve(),
            ], 201);
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => api_message('error_creating_subject'),
            ], 500);
        }
    }

    public function show(Request $request, Subject $subject): JsonResponse
    {
        try {
            $subject->load(['educationalStage', 'educationalPath', 'levels', 'educationalStages', 'schoolTypes', 'educationalPaths']);
            TranslationApiHelper::presentSubjects(collect([$subject]), $request, false);
            TranslationApiHelper::presentNestedLoaded($subject, $request, false);

            return response()->json([
                'success' => true,
                'message' => api_message('subject_retrieved_successfully'),
                'data' => (new SubjectResource($subject))->resolve(),
            ]);
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => api_message('error_retrieving_subject'),
            ], 500);
        }
    }

    public function update(UpdateSubjectRequest $request, Subject $subject): JsonResponse
    {
        try {
            $subject = $this->updateSubject->handle($subject, $request->validated());
            $subject->load(['educationalStage', 'educationalPath', 'levels', 'educationalStages', 'schoolTypes', 'educationalPaths']);
            TranslationApiHelper::presentSubjects(collect([$subject]), $request, false);
            TranslationApiHelper::presentNestedLoaded($subject, $request, false);

            return response()->json([
                'success' => true,
                'message' => api_message('subject_updated_successfully'),
                'data' => (new SubjectResource($subject))->resolve(),
            ]);
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => api_message('error_updating_subject'),
            ], 500);
        }
    }

    public function destroy(Subject $subject): JsonResponse
    {
        $this->authorize('delete', $subject);

        try {
            if (! $this->deleteSubject->handle($subject)) {
                return response()->json([
                    'success' => false,
                    'message' => api_message('cannot_delete_subject_with_associated_courses_or_content'),
                ], 422);
            }

            return response()->json([
                'success' => true,
                'message' => api_message('subject_deleted_successfully'),
                'data' => null,
            ]);
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => api_message('error_deleting_subject'),
            ], 500);
        }
    }

    public function byStage($stageId): JsonResponse
    {
        try {
            $subjects = Subject::where(function ($query) use ($stageId) {
                $query->where('educational_stage_id', $stageId)
                    ->orWhereHas('educationalStages', fn ($stages) => $stages->where('educational_stages.id', $stageId));
            })
                ->with(['educationalStage', 'educationalPath', 'levels', 'educationalStages', 'schoolTypes', 'educationalPaths']);
            LocaleListing::constrainReference($subjects);
            $subjects = $subjects->limit(Pagination::catalogCap())->get();
            TranslationApiHelper::presentSubjects($subjects, request(), true);
            TranslationApiHelper::presentNestedLoaded($subjects, request(), true);

            return response()->json([
                'success' => true,
                'message' => api_message('subjects_retrieved_successfully'),
                'data' => SubjectResource::collection($subjects)->resolve(),
            ]);
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => api_message('error_retrieving_subjects'),
            ], 500);
        }
    }

    public function byPath($pathId): JsonResponse
    {
        try {
            $subjects = Subject::where(function ($query) use ($pathId) {
                $query->where('path_id', $pathId)
                    ->orWhereHas('educationalPaths', fn ($paths) => $paths->where('educational_paths.id', $pathId));
            })
                ->with(['educationalStage', 'educationalPath']);
            LocaleListing::constrainReference($subjects);
            $subjects = $subjects->limit(Pagination::catalogCap())->get();
            TranslationApiHelper::presentSubjects($subjects, request(), true);
            TranslationApiHelper::presentNestedLoaded($subjects, request(), true);

            return response()->json([
                'success' => true,
                'message' => api_message('subjects_retrieved_successfully'),
                'data' => SubjectResource::collection($subjects)->resolve(),
            ]);
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => api_message('error_retrieving_subjects'),
            ], 500);
        }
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

        return response()->json([
            'success' => true,
            'message' => api_message('duplicate_check_completed'),
            'data' => [
                'exists' => ! empty($duplicates),
                'duplicates' => $duplicates,
            ],
        ]);
    }

    public function bulkOperations(BulkSubjectOperationsRequest $request): JsonResponse
    {
        try {
            $validated = $request->validated();
            $result = $this->bulkSubjectOperations->handle($validated['action'], $validated['subject_ids']);

            if ($result['blocked']) {
                return response()->json([
                    'success' => false,
                    'message' => api_message('cannot_delete_named_subject_with_associated_courses_or_content', ['name' => $result['blocked']->name]),
                ], 422);
            }

            return response()->json([
                'success' => true,
                'message' => api_message('bulk_action_completed_successfully', ['action' => $validated['action']]),
                'data' => [
                    'action' => $validated['action'],
                    'affected_count' => $result['affected_count'],
                    'subject_ids' => $validated['subject_ids'],
                ],
            ]);
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => api_message('error_updating_subjects'),
            ], 500);
        }
    }

    public function deleteMultiple(DeleteMultipleSubjectsRequest $request): JsonResponse
    {
        try {
            $result = $this->deleteSubjects->handle($request->validated('ids'));

            if ($result['blocked']) {
                return response()->json([
                    'success' => false,
                    'message' => api_message('cannot_delete_named_subject_with_associated_courses_or_content', ['name' => $result['blocked']->name]),
                ], 422);
            }

            return response()->json([
                'success' => true,
                'message' => api_message('subjects_deleted_count', ['count' => $result['deleted_count']]),
                'data' => ['deleted_count' => $result['deleted_count']],
            ]);
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => api_message('error_deleting_subjects'),
            ], 500);
        }
    }
}
