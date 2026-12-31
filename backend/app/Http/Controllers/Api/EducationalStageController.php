<?php

namespace App\Http\Controllers\Api;

use App\Actions\EducationalStages\CreateEducationalStage;
use App\Actions\EducationalStages\DeleteEducationalStage;
use App\Actions\EducationalStages\UpdateEducationalStage;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEducationalStageRequest;
use App\Http\Requests\UpdateEducationalStageRequest;
use App\Http\Resources\EducationalStageResource;
use App\Models\EducationalStage;
use App\Models\Subject;
use App\Support\LocaleListing;
use App\Support\Pagination;
use App\Support\TranslationApiHelper;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EducationalStageController extends Controller
{
    public function __construct(
        private readonly CreateEducationalStage $createEducationalStage,
        private readonly UpdateEducationalStage $updateEducationalStage,
        private readonly DeleteEducationalStage $deleteEducationalStage,
    ) {}

    public function index(Request $request): JsonResponse
    {
        try {
            $stageQuery = EducationalStage::query();
            LocaleListing::constrainReference($stageQuery);
            $stages = $stageQuery->with(['schoolTypes', 'semesters', 'subjects'])
                ->addSelect(['subjects_count' => Subject::countForStageSubquery()])
                ->withCount(['userEducationalStages as students_count' => function ($query) {
                    $query->whereHas('user', function ($q) {
                        $q->whereIn('role', ['student', 'school_student']);
                    });
                }])
                ->limit(Pagination::catalogCap())
                ->get();
            TranslationApiHelper::presentEducationalStages($stages, $request);
            TranslationApiHelper::presentNestedLoaded($stages, $request);

            return response()->json([
                'success' => true,
                'message' => api_message('educational_stages_retrieved_successfully'),
                'data' => EducationalStageResource::collection($stages)->resolve(),
            ]);
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => api_message('error_retrieving_educational_stages'),
            ], 500);
        }
    }

    public function store(StoreEducationalStageRequest $request): JsonResponse
    {
        try {
            $stage = $this->createEducationalStage->handle($request->validated());

            return response()->json([
                'success' => true,
                'message' => api_message('educational_stage_created_successfully'),
                'data' => (new EducationalStageResource($stage->load('schoolTypes')))->resolve(),
            ], 201);
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => api_message('error_creating_educational_stage'),
            ], 500);
        }
    }

    public function show(Request $request, EducationalStage $educationalStage): JsonResponse
    {
        try {
            $educationalStage->load(['schoolTypes', 'semesters', 'subjects']);
            TranslationApiHelper::presentEducationalStages(collect([$educationalStage]), $request);
            TranslationApiHelper::presentNestedLoaded($educationalStage, $request);

            return response()->json([
                'success' => true,
                'message' => api_message('educational_stage_retrieved_successfully'),
                'data' => (new EducationalStageResource($educationalStage))->resolve(),
            ]);
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => api_message('error_retrieving_educational_stage'),
            ], 500);
        }
    }

    public function update(UpdateEducationalStageRequest $request, EducationalStage $educationalStage): JsonResponse
    {
        try {
            $stage = $this->updateEducationalStage->handle($educationalStage, $request->validated());

            return response()->json([
                'success' => true,
                'message' => api_message('educational_stage_updated_successfully'),
                'data' => (new EducationalStageResource($stage->load('schoolTypes')))->resolve(),
            ]);
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => api_message('error_updating_educational_stage'),
            ], 500);
        }
    }

    public function destroy(EducationalStage $educationalStage): JsonResponse
    {
        $this->authorize('delete', $educationalStage);

        try {
            $result = $this->deleteEducationalStage->handle($educationalStage);

            $message = api_message('educational_stage_named_deleted_successfully', ['name' => $result['name']]);
            if ($result['deleted_related_data'] !== []) {
                $message .= ' '.api_message('educational_stage_also_deleted', ['items' => implode(', ', $result['deleted_related_data'])]);
            }

            return response()->json([
                'success' => true,
                'message' => $message,
                'data' => [
                    'deleted_stage' => $result['name'],
                    'deleted_related_data' => $result['deleted_related_data'],
                ],
            ]);
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => api_message('failed_to_delete_educational_stage'),
            ], 500);
        }
    }

    public function bySchoolType($schoolTypeId): JsonResponse
    {
        try {
            $stageQuery = EducationalStage::whereHas('schoolTypes', function ($query) use ($schoolTypeId) {
                $query->where('school_types.id', $schoolTypeId);
            })
                ->with(['schoolTypes', 'semesters', 'subjects'])
                ->addSelect(['subjects_count' => Subject::countForStageSubquery()])
                ->withCount(['userEducationalStages as students_count' => function ($query) {
                    $query->whereHas('user', function ($q) {
                        $q->whereIn('role', ['student', 'school_student']);
                    });
                }])
                ->orderBy('sort_order');
            LocaleListing::constrainReference($stageQuery);
            $stages = $stageQuery->limit(Pagination::catalogCap())->get();
            TranslationApiHelper::presentEducationalStages($stages, request());

            return response()->json([
                'success' => true,
                'message' => api_message('educational_stages_retrieved_successfully'),
                'data' => EducationalStageResource::collection($stages)->resolve(),
            ]);
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => api_message('error_retrieving_educational_stages'),
            ], 500);
        }
    }
}
