<?php

namespace App\Http\Controllers\Api;

use App\Actions\EducationalPaths\CreateEducationalPath;
use App\Actions\EducationalPaths\DeleteEducationalPath;
use App\Actions\EducationalPaths\UpdateEducationalPath;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEducationalPathRequest;
use App\Http\Requests\UpdateEducationalPathRequest;
use App\Http\Resources\EducationalPathResource;
use App\Models\EducationalPath;
use App\Support\LocaleListing;
use App\Support\Pagination;
use App\Support\TranslationApiHelper;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EducationalPathController extends Controller
{
    public function __construct(
        private readonly CreateEducationalPath $createEducationalPath,
        private readonly UpdateEducationalPath $updateEducationalPath,
        private readonly DeleteEducationalPath $deleteEducationalPath,
    ) {}

    public function index(Request $request): JsonResponse
    {
        try {
            $filters = $request->validate([
                'educational_stage_id' => 'sometimes|integer|min:1',
                'path_type' => 'sometimes|nullable|string|max:50',
            ]);

            $query = EducationalPath::with(['educationalStage', 'levels', 'schoolTypes']);

            if (array_key_exists('educational_stage_id', $filters)) {
                $query->where('educational_stage_id', $filters['educational_stage_id']);
            }

            if (array_key_exists('path_type', $filters)) {
                $query->where('path_type', $filters['path_type']);
            }

            LocaleListing::constrainReference($query);
            $paths = $query->limit(Pagination::catalogCap())->get();
            TranslationApiHelper::presentEducationalPaths($paths, $request);
            TranslationApiHelper::presentNestedLoaded($paths, $request);

            return response()->json([
                'success' => true,
                'message' => api_message('educational_paths_retrieved_successfully'),
                'data' => EducationalPathResource::collection($paths)->resolve(),
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => api_message('error_retrieving_educational_paths'),
            ], 500);
        }
    }

    public function store(StoreEducationalPathRequest $request): JsonResponse
    {
        try {
            $path = $this->createEducationalPath->handle($request->validated());
            $path->load(['educationalStage', 'schoolTypes', 'levels']);

            return response()->json([
                'success' => true,
                'message' => api_message('educational_path_created_successfully'),
                'data' => (new EducationalPathResource($path))->resolve(),
            ], 201);
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => api_message('error_creating_educational_path'),
            ], 500);
        }
    }

    public function show(Request $request, EducationalPath $educationalPath): JsonResponse
    {
        try {
            $educationalPath->load(['educationalStage', 'schoolTypes']);
            TranslationApiHelper::presentEducationalPaths(collect([$educationalPath]), $request);
            TranslationApiHelper::presentNestedLoaded($educationalPath, $request);

            return response()->json([
                'success' => true,
                'message' => api_message('educational_path_retrieved_successfully'),
                'data' => (new EducationalPathResource($educationalPath))->resolve(),
            ]);
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => api_message('error_retrieving_educational_path'),
            ], 500);
        }
    }

    public function update(UpdateEducationalPathRequest $request, EducationalPath $educationalPath): JsonResponse
    {
        try {
            $path = $this->updateEducationalPath->handle($educationalPath, $request->validated());
            $path->load(['educationalStage', 'schoolTypes', 'levels']);

            return response()->json([
                'success' => true,
                'message' => api_message('educational_path_updated_successfully'),
                'data' => (new EducationalPathResource($path))->resolve(),
            ]);
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => api_message('error_updating_educational_path'),
            ], 500);
        }
    }

    public function destroy(EducationalPath $educationalPath): JsonResponse
    {
        $this->authorize('delete', $educationalPath);

        try {
            if (! $this->deleteEducationalPath->handle($educationalPath)) {
                return response()->json([
                    'success' => false,
                    'message' => api_message('cannot_delete_educational_path_with_associated_content'),
                ], 422);
            }

            return response()->json([
                'success' => true,
                'message' => api_message('educational_path_deleted_successfully'),
                'data' => null,
            ]);
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => api_message('error_deleting_educational_path'),
            ], 500);
        }
    }

    public function byStage($stageId): JsonResponse
    {
        try {
            $pathsQuery = EducationalPath::where('educational_stage_id', $stageId)
                ->with(['educationalStage', 'schoolTypes', 'levels']);
            LocaleListing::constrainReference($pathsQuery);
            $paths = $pathsQuery->limit(Pagination::catalogCap())->get();
            TranslationApiHelper::presentEducationalPaths($paths, request());
            TranslationApiHelper::presentNestedLoaded($paths, request());

            return response()->json([
                'success' => true,
                'message' => api_message('educational_paths_retrieved_successfully'),
                'data' => EducationalPathResource::collection($paths)->resolve(),
            ]);
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => api_message('error_retrieving_educational_paths'),
            ], 500);
        }
    }

    public function byLevel($levelId): JsonResponse
    {
        try {
            $pathsQuery = EducationalPath::whereHas('levels', function ($query) use ($levelId) {
                $query->where('levels.id', $levelId);
            })
                ->with(['educationalStage', 'schoolTypes', 'levels']);
            LocaleListing::constrainReference($pathsQuery);
            $paths = $pathsQuery->limit(Pagination::catalogCap())->get();
            TranslationApiHelper::presentEducationalPaths($paths, request());
            TranslationApiHelper::presentNestedLoaded($paths, request());

            return response()->json([
                'success' => true,
                'message' => api_message('educational_paths_retrieved_successfully'),
                'data' => EducationalPathResource::collection($paths)->resolve(),
            ]);
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => api_message('error_retrieving_educational_paths'),
            ], 500);
        }
    }
}
