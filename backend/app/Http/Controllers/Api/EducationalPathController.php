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
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EducationalPathController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly CreateEducationalPath $createEducationalPath,
        private readonly UpdateEducationalPath $updateEducationalPath,
        private readonly DeleteEducationalPath $deleteEducationalPath,
        private readonly TranslationApiHelper $translationApi,
    ) {}

    public function index(Request $request): JsonResponse
    {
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
        $this->translationApi->presentEducationalPaths($paths, $request);
        $this->translationApi->presentNestedLoaded($paths, $request);

        return $this->successResponse(EducationalPathResource::collection($paths)->resolve(), api_message('educational_paths_retrieved_successfully'));
    }

    public function store(StoreEducationalPathRequest $request): JsonResponse
    {
        $path = $this->createEducationalPath->handle($request->validated());
        $path->load(['educationalStage', 'schoolTypes', 'levels']);

        return $this->successResponse((new EducationalPathResource($path))->resolve(), api_message('educational_path_created_successfully'), 201);
    }

    public function show(Request $request, EducationalPath $educationalPath): JsonResponse
    {
        $educationalPath->load(['educationalStage', 'schoolTypes']);
        $this->translationApi->presentEducationalPaths(collect([$educationalPath]), $request);
        $this->translationApi->presentNestedLoaded($educationalPath, $request);

        return $this->successResponse((new EducationalPathResource($educationalPath))->resolve(), api_message('educational_path_retrieved_successfully'));
    }

    public function update(UpdateEducationalPathRequest $request, EducationalPath $educationalPath): JsonResponse
    {
        $path = $this->updateEducationalPath->handle($educationalPath, $request->validated());
        $path->load(['educationalStage', 'schoolTypes', 'levels']);

        return $this->successResponse((new EducationalPathResource($path))->resolve(), api_message('educational_path_updated_successfully'));
    }

    public function destroy(EducationalPath $educationalPath): JsonResponse
    {
        $this->authorize('delete', $educationalPath);

        if ($this->deleteEducationalPath->cascadesToCourses($educationalPath)) {
            return $this->errorResponse(api_message('cannot_delete_educational_path_with_associated_courses'), 422);
        }

        if (! $this->deleteEducationalPath->handle($educationalPath)) {
            return $this->errorResponse(api_message('cannot_delete_educational_path_with_associated_content'), 422);
        }

        return $this->successResponse(null, api_message('educational_path_deleted_successfully'));
    }

    public function byStage($stageId): JsonResponse
    {
        $pathsQuery = EducationalPath::where('educational_stage_id', $stageId)
            ->with(['educationalStage', 'schoolTypes', 'levels']);
        LocaleListing::constrainReference($pathsQuery);
        $paths = $pathsQuery->limit(Pagination::catalogCap())->get();
        $this->translationApi->presentEducationalPaths($paths, request());
        $this->translationApi->presentNestedLoaded($paths, request());

        return $this->successResponse(EducationalPathResource::collection($paths)->resolve(), api_message('educational_paths_retrieved_successfully'));
    }

    public function byLevel($levelId): JsonResponse
    {
        $pathsQuery = EducationalPath::whereHas('levels', function ($query) use ($levelId) {
            $query->where('levels.id', $levelId);
        })
            ->with(['educationalStage', 'schoolTypes', 'levels']);
        LocaleListing::constrainReference($pathsQuery);
        $paths = $pathsQuery->limit(Pagination::catalogCap())->get();
        $this->translationApi->presentEducationalPaths($paths, request());
        $this->translationApi->presentNestedLoaded($paths, request());

        return $this->successResponse(EducationalPathResource::collection($paths)->resolve(), api_message('educational_paths_retrieved_successfully'));
    }
}
