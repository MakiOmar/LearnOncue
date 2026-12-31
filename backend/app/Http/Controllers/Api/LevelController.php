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
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LevelController extends Controller
{
    public function __construct(
        private readonly CreateLevel $createLevel,
        private readonly UpdateLevel $updateLevel,
        private readonly DeleteLevel $deleteLevel,
        private readonly DeleteLevels $deleteLevels,
    ) {}

    public function index(Request $request): JsonResponse
    {
        try {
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
            TranslationApiHelper::presentLevels($levels, $request);
            TranslationApiHelper::presentNestedLoaded($levels, $request);

            return response()->json([
                'success' => true,
                'message' => api_message('levels_retrieved_successfully'),
                'data' => LevelResource::collection($levels)->resolve(),
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => api_message('error_retrieving_levels'),
            ], 500);
        }
    }

    public function store(StoreLevelRequest $request): JsonResponse
    {
        try {
            $level = $this->createLevel->handle($request->validated());
            $level->load('educationalStage');

            return response()->json([
                'success' => true,
                'message' => api_message('level_created_successfully'),
                'data' => (new LevelResource($level))->resolve(),
            ], 201);
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => api_message('error_creating_level'),
            ], 500);
        }
    }

    public function show(Request $request, Level $level): JsonResponse
    {
        try {
            $level->load('educationalStage');
            TranslationApiHelper::presentLevels(collect([$level]), $request);
            TranslationApiHelper::presentNestedLoaded($level, $request);

            return response()->json([
                'success' => true,
                'message' => api_message('level_retrieved_successfully'),
                'data' => (new LevelResource($level))->resolve(),
            ]);
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => api_message('error_retrieving_level'),
            ], 500);
        }
    }

    public function update(UpdateLevelRequest $request, Level $level): JsonResponse
    {
        try {
            $level = $this->updateLevel->handle($level, $request->validated());
            $level->load('educationalStage');

            return response()->json([
                'success' => true,
                'message' => api_message('level_updated_successfully'),
                'data' => (new LevelResource($level))->resolve(),
            ]);
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => api_message('error_updating_level'),
            ], 500);
        }
    }

    public function destroy(Level $level): JsonResponse
    {
        $this->authorize('delete', $level);

        try {
            if (! $this->deleteLevel->handle($level)) {
                return response()->json([
                    'success' => false,
                    'message' => api_message('cannot_delete_level_with_associated_subjects_or_courses'),
                ], 422);
            }

            return response()->json([
                'success' => true,
                'message' => api_message('level_deleted_successfully'),
                'data' => null,
            ]);
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => api_message('error_deleting_level'),
            ], 500);
        }
    }

    public function byStage($stageId): JsonResponse
    {
        try {
            $levelsQuery = Level::where('educational_stage_id', $stageId)
                ->with(['educationalStage'])
                ->ordered();
            LocaleListing::constrainReference($levelsQuery);
            $levels = $levelsQuery->limit(Pagination::catalogCap())->get();
            TranslationApiHelper::presentLevels($levels, request());
            TranslationApiHelper::presentNestedLoaded($levels, request());

            return response()->json([
                'success' => true,
                'message' => api_message('levels_retrieved_successfully'),
                'data' => LevelResource::collection($levels)->resolve(),
            ]);
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => api_message('error_retrieving_levels'),
            ], 500);
        }
    }

    public function byNumber($number): JsonResponse
    {
        try {
            $levelsQuery = Level::where('level_number', $number)
                ->with(['educationalStage'])
                ->ordered();
            LocaleListing::constrainReference($levelsQuery);
            $levels = $levelsQuery->limit(Pagination::catalogCap())->get();
            TranslationApiHelper::presentLevels($levels, request());
            TranslationApiHelper::presentNestedLoaded($levels, request());

            return response()->json([
                'success' => true,
                'message' => api_message('levels_retrieved_successfully'),
                'data' => LevelResource::collection($levels)->resolve(),
            ]);
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => api_message('error_retrieving_levels'),
            ], 500);
        }
    }

    public function deleteMultiple(DeleteMultipleLevelsRequest $request): JsonResponse
    {
        try {
            $deletedCount = $this->deleteLevels->handle($request->validated('ids'));

            if ($deletedCount === null) {
                return response()->json([
                    'success' => false,
                    'message' => api_message('cannot_delete_levels_with_associated_subjects_or_courses'),
                ], 422);
            }

            return response()->json([
                'success' => true,
                'message' => api_message('levels_deleted_count', ['count' => $deletedCount]),
                'data' => ['deleted_count' => $deletedCount],
            ]);
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => api_message('error_deleting_levels'),
            ], 500);
        }
    }
}
