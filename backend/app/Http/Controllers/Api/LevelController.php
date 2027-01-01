<?php

namespace App\Http\Controllers\Api;

use App\Actions\Levels\CreateLevel;
use App\Actions\Levels\DeleteLevel;
use App\Actions\Levels\DeleteLevels;
use App\Actions\Levels\UpdateLevel;
use App\Http\Controllers\Controller;
use App\Http\Requests\DeleteMultipleLevelsRequest;
use App\Http\Requests\StoreLevelRequest;
use App\Http\Requests\UpdateLevelRequest;
use App\Http\Resources\LevelResource;
use App\Models\Level;
use App\Support\LocaleListing;
use App\Support\Pagination;
use App\Support\TranslationApiHelper;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LevelController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly CreateLevel $createLevel,
        private readonly UpdateLevel $updateLevel,
        private readonly DeleteLevel $deleteLevel,
        private readonly DeleteLevels $deleteLevels,
        private readonly TranslationApiHelper $translationApi,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'educational_stage_id' => 'sometimes|integer|min:1',
            'is_active' => 'sometimes|boolean',
            'level_number' => 'sometimes|integer|min:1',
        ]);

        $query = Level::with(['educationalStage']);

        if (array_key_exists('educational_stage_id', $filters)) {
            $query->where('educational_stage_id', $filters['educational_stage_id']);
        }

        if (array_key_exists('is_active', $filters)) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        if (array_key_exists('level_number', $filters)) {
            $query->where('level_number', $filters['level_number']);
        }

        LocaleListing::constrainReference($query);
        $levels = $query->ordered()->limit(Pagination::catalogCap())->get();
        $this->translationApi->presentLevels($levels, $request);
        $this->translationApi->presentNestedLoaded($levels, $request);

        return $this->successResponse(LevelResource::collection($levels)->resolve(), api_message('levels_retrieved_successfully'));
    }

    public function store(StoreLevelRequest $request): JsonResponse
    {
        $level = $this->createLevel->handle($request->validated());
        $level->load('educationalStage');

        return $this->successResponse((new LevelResource($level))->resolve(), api_message('level_created_successfully'), 201);
    }

    public function show(Request $request, Level $level): JsonResponse
    {
        $level->load('educationalStage');
        $this->translationApi->presentLevels(collect([$level]), $request);
        $this->translationApi->presentNestedLoaded($level, $request);

        return $this->successResponse((new LevelResource($level))->resolve(), api_message('level_retrieved_successfully'));
    }

    public function update(UpdateLevelRequest $request, Level $level): JsonResponse
    {
        $level = $this->updateLevel->handle($level, $request->validated());
        $level->load('educationalStage');

        return $this->successResponse((new LevelResource($level))->resolve(), api_message('level_updated_successfully'));
    }

    public function destroy(Level $level): JsonResponse
    {
        $this->authorize('delete', $level);

        if (! $this->deleteLevel->handle($level)) {
            return $this->errorResponse(api_message('cannot_delete_level_with_associated_subjects_or_courses'), 422);
        }

        return $this->successResponse(null, api_message('level_deleted_successfully'));
    }

    public function byStage($stageId): JsonResponse
    {
        $levelsQuery = Level::where('educational_stage_id', $stageId)
            ->with(['educationalStage'])
            ->ordered();
        LocaleListing::constrainReference($levelsQuery);
        $levels = $levelsQuery->limit(Pagination::catalogCap())->get();
        $this->translationApi->presentLevels($levels, request());
        $this->translationApi->presentNestedLoaded($levels, request());

        return $this->successResponse(LevelResource::collection($levels)->resolve(), api_message('levels_retrieved_successfully'));
    }

    public function byNumber($number): JsonResponse
    {
        $levelsQuery = Level::where('level_number', $number)
            ->with(['educationalStage'])
            ->ordered();
        LocaleListing::constrainReference($levelsQuery);
        $levels = $levelsQuery->limit(Pagination::catalogCap())->get();
        $this->translationApi->presentLevels($levels, request());
        $this->translationApi->presentNestedLoaded($levels, request());

        return $this->successResponse(LevelResource::collection($levels)->resolve(), api_message('levels_retrieved_successfully'));
    }

    public function deleteMultiple(DeleteMultipleLevelsRequest $request): JsonResponse
    {
        $deletedCount = $this->deleteLevels->handle($request->validated('ids'));

        if ($deletedCount === null) {
            return $this->errorResponse(api_message('cannot_delete_levels_with_associated_subjects_or_courses'), 422);
        }

        return $this->successResponse(
            ['deleted_count' => $deletedCount],
            api_message('levels_deleted_count', ['count' => $deletedCount]),
        );
    }
}
