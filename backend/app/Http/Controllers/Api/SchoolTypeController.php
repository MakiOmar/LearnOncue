<?php

namespace App\Http\Controllers\Api;

use App\Actions\SchoolTypes\CreateSchoolType;
use App\Actions\SchoolTypes\DeleteSchoolType;
use App\Actions\SchoolTypes\UpdateSchoolType;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSchoolTypeRequest;
use App\Http\Requests\UpdateSchoolTypeRequest;
use App\Http\Resources\SchoolTypeResource;
use App\Models\SchoolType;
use App\Support\LocaleListing;
use App\Support\Pagination;
use App\Support\TranslationApiHelper;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SchoolTypeController extends Controller
{
    public function __construct(
        private readonly CreateSchoolType $createSchoolType,
        private readonly UpdateSchoolType $updateSchoolType,
        private readonly DeleteSchoolType $deleteSchoolType,
    ) {}

    public function index(Request $request): JsonResponse
    {
        try {
            $schoolTypeQuery = SchoolType::query();
            LocaleListing::constrainReference($schoolTypeQuery);
            LocaleListing::orderByTranslation($schoolTypeQuery, 'school_type_translations', 'school_type_id', 'name', 'asc');
            $schoolTypes = $schoolTypeQuery->orderByRaw('COALESCE(sort_order, 999999) ASC')->limit(Pagination::catalogCap())->get();
            TranslationApiHelper::presentSchoolTypes($schoolTypes, $request);

            return response()->json([
                'success' => true,
                'message' => api_message('school_types_retrieved_successfully'),
                'data' => SchoolTypeResource::collection($schoolTypes)->resolve(),
            ]);
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => api_message('error_retrieving_school_types'),
            ], 500);
        }
    }

    public function store(StoreSchoolTypeRequest $request): JsonResponse
    {
        try {
            $schoolType = $this->createSchoolType->handle($request->validated());
            TranslationApiHelper::presentSchoolTypes(collect([$schoolType]), $request, false);

            return response()->json([
                'success' => true,
                'message' => api_message('school_type_created_successfully'),
                'data' => (new SchoolTypeResource($schoolType))->resolve(),
            ], 201);
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => api_message('error_creating_school_type'),
            ], 500);
        }
    }

    public function show(Request $request, SchoolType $schoolType): JsonResponse
    {
        try {
            TranslationApiHelper::presentSchoolTypes(collect([$schoolType]), $request, false);

            return response()->json([
                'success' => true,
                'message' => api_message('school_type_retrieved_successfully'),
                'data' => (new SchoolTypeResource($schoolType))->resolve(),
            ]);
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => api_message('error_retrieving_school_type'),
            ], 500);
        }
    }

    public function update(UpdateSchoolTypeRequest $request, SchoolType $schoolType): JsonResponse
    {
        try {
            $schoolType = $this->updateSchoolType->handle($schoolType, $request->validated());
            TranslationApiHelper::presentSchoolTypes(collect([$schoolType]), $request, false);

            return response()->json([
                'success' => true,
                'message' => api_message('school_type_updated_successfully'),
                'data' => (new SchoolTypeResource($schoolType))->resolve(),
            ]);
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => api_message('error_updating_school_type'),
            ], 500);
        }
    }

    public function destroy(SchoolType $schoolType): JsonResponse
    {
        $this->authorize('delete', $schoolType);

        try {
            if (! $this->deleteSchoolType->handle($schoolType)) {
                return response()->json([
                    'success' => false,
                    'message' => api_message('cannot_delete_school_type_with_associated_educational_stages'),
                ], 400);
            }

            return response()->json([
                'success' => true,
                'message' => api_message('school_type_deleted_successfully'),
            ]);
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => api_message('error_deleting_school_type'),
            ], 500);
        }
    }
}
