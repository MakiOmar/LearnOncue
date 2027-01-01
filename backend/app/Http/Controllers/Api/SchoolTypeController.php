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
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SchoolTypeController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly CreateSchoolType $createSchoolType,
        private readonly UpdateSchoolType $updateSchoolType,
        private readonly DeleteSchoolType $deleteSchoolType,
        private readonly TranslationApiHelper $translationApi,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $schoolTypeQuery = SchoolType::query();
        LocaleListing::constrainReference($schoolTypeQuery);
        LocaleListing::orderByTranslation($schoolTypeQuery, 'school_type_translations', 'school_type_id', 'name', 'asc');
        $schoolTypes = $schoolTypeQuery->orderByRaw('COALESCE(sort_order, 999999) ASC')->limit(Pagination::catalogCap())->get();
        $this->translationApi->presentSchoolTypes($schoolTypes, $request);

        return $this->successResponse(SchoolTypeResource::collection($schoolTypes)->resolve(), api_message('school_types_retrieved_successfully'));
    }

    public function store(StoreSchoolTypeRequest $request): JsonResponse
    {
        $schoolType = $this->createSchoolType->handle($request->validated());
        $this->translationApi->presentSchoolTypes(collect([$schoolType]), $request, false);

        return $this->successResponse((new SchoolTypeResource($schoolType))->resolve(), api_message('school_type_created_successfully'), 201);
    }

    public function show(Request $request, SchoolType $schoolType): JsonResponse
    {
        $this->translationApi->presentSchoolTypes(collect([$schoolType]), $request, false);

        return $this->successResponse((new SchoolTypeResource($schoolType))->resolve(), api_message('school_type_retrieved_successfully'));
    }

    public function update(UpdateSchoolTypeRequest $request, SchoolType $schoolType): JsonResponse
    {
        $schoolType = $this->updateSchoolType->handle($schoolType, $request->validated());
        $this->translationApi->presentSchoolTypes(collect([$schoolType]), $request, false);

        return $this->successResponse((new SchoolTypeResource($schoolType))->resolve(), api_message('school_type_updated_successfully'));
    }

    public function destroy(SchoolType $schoolType): JsonResponse
    {
        $this->authorize('delete', $schoolType);

        if ($this->deleteSchoolType->hasCourses($schoolType)) {
            return $this->errorResponse(api_message('cannot_delete_school_type_with_associated_courses'), 422);
        }

        if (! $this->deleteSchoolType->handle($schoolType)) {
            return $this->errorResponse(api_message('cannot_delete_school_type_with_associated_educational_stages'), 400);
        }

        return $this->successResponse(null, api_message('school_type_deleted_successfully'));
    }
}
