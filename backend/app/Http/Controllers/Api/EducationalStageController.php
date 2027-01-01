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
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EducationalStageController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly CreateEducationalStage $createEducationalStage,
        private readonly UpdateEducationalStage $updateEducationalStage,
        private readonly DeleteEducationalStage $deleteEducationalStage,
        private readonly TranslationApiHelper $translationApi,
    ) {}

    public function index(Request $request): JsonResponse
    {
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
        $this->translationApi->presentEducationalStages($stages, $request);
        $this->translationApi->presentNestedLoaded($stages, $request);

        return $this->successResponse(EducationalStageResource::collection($stages)->resolve(), api_message('educational_stages_retrieved_successfully'));
    }

    public function store(StoreEducationalStageRequest $request): JsonResponse
    {
        $stage = $this->createEducationalStage->handle($request->validated());

        return $this->successResponse((new EducationalStageResource($stage->load('schoolTypes')))->resolve(), api_message('educational_stage_created_successfully'), 201);
    }

    public function show(Request $request, EducationalStage $educationalStage): JsonResponse
    {
        $educationalStage->load(['schoolTypes', 'semesters', 'subjects']);
        $this->translationApi->presentEducationalStages(collect([$educationalStage]), $request);
        $this->translationApi->presentNestedLoaded($educationalStage, $request);

        return $this->successResponse((new EducationalStageResource($educationalStage))->resolve(), api_message('educational_stage_retrieved_successfully'));
    }

    public function update(UpdateEducationalStageRequest $request, EducationalStage $educationalStage): JsonResponse
    {
        $stage = $this->updateEducationalStage->handle($educationalStage, $request->validated());

        return $this->successResponse((new EducationalStageResource($stage->load('schoolTypes')))->resolve(), api_message('educational_stage_updated_successfully'));
    }

    public function destroy(EducationalStage $educationalStage): JsonResponse
    {
        $this->authorize('delete', $educationalStage);

        $result = $this->deleteEducationalStage->handle($educationalStage);
        if ($result === null) {
            return $this->errorResponse(api_message('cannot_delete_educational_stage_with_associated_courses'), 422);
        }

        $message = api_message('educational_stage_named_deleted_successfully', ['name' => $result['name']]);
        if ($result['deleted_related_data'] !== []) {
            $message .= ' '.api_message('educational_stage_also_deleted', ['items' => implode(', ', $result['deleted_related_data'])]);
        }

        return $this->successResponse([
            'deleted_stage' => $result['name'],
            'deleted_related_data' => $result['deleted_related_data'],
        ], $message);
    }

    public function bySchoolType($schoolTypeId): JsonResponse
    {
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
        $this->translationApi->presentEducationalStages($stages, request());

        return $this->successResponse(EducationalStageResource::collection($stages)->resolve(), api_message('educational_stages_retrieved_successfully'));
    }
}
