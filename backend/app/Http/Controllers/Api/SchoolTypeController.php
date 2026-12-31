<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SchoolType;
use App\Services\TranslationWriteService;
use App\Support\LocaleListing;
use App\Support\NestedTranslations;
use App\Support\Pagination;
use App\Support\TranslationApiHelper;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SchoolTypeController extends Controller
{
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
                'data' => $schoolTypes,
            ]);
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => api_message('error_retrieving_school_types'),
            ], 500);
        }
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate(array_merge([
            'name' => 'prohibited',
            'name_ar' => 'prohibited',
            'name_en' => 'prohibited',
            'description' => 'prohibited',
            'description_ar' => 'prohibited',
            'description_en' => 'prohibited',
            'category' => 'nullable|string|max:255',
            'teaching_language' => 'nullable|string|max:255',
            'is_active' => 'boolean',
            'sort_order' => 'nullable|integer|min:0',
        ], app(TranslationWriteService::class)->nestedTranslationRules(['name', 'description'], 65535, true, ['name'])));

        $translations = NestedTranslations::pull($validated);
        $validated['name'] = NestedTranslations::defaultText($translations, 'name');

        if (array_key_exists('sort_order', $validated) && $validated['sort_order'] === null) {
            $validated['sort_order'] = 0;
        }

        try {
            $schoolType = SchoolType::create($validated);
            app(TranslationWriteService::class)->syncSchoolType($schoolType, $translations);
            TranslationApiHelper::presentSchoolTypes(collect([$schoolType]), $request, false);

            return response()->json([
                'success' => true,
                'message' => api_message('school_type_created_successfully'),
                'data' => $schoolType,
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
                'data' => $schoolType,
            ]);
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => api_message('error_retrieving_school_type'),
            ], 500);
        }
    }

    public function update(Request $request, SchoolType $schoolType): JsonResponse
    {
        $validated = $request->validate(array_merge([
            'name' => 'prohibited',
            'name_ar' => 'prohibited',
            'name_en' => 'prohibited',
            'description' => 'prohibited',
            'description_ar' => 'prohibited',
            'description_en' => 'prohibited',
            'category' => 'nullable|string|max:255',
            'teaching_language' => 'nullable|string|max:255',
            'is_active' => 'boolean',
            'sort_order' => 'nullable|integer|min:0',
        ], app(TranslationWriteService::class)->nestedTranslationRules(['name', 'description'], 65535)));

        $translations = NestedTranslations::pull($validated);

        if (array_key_exists('sort_order', $validated) && $validated['sort_order'] === null) {
            $validated['sort_order'] = 0;
        }

        try {
            $schoolType->update($validated);
            app(TranslationWriteService::class)->syncSchoolType($schoolType, $translations);
            TranslationApiHelper::presentSchoolTypes(collect([$schoolType]), $request, false);

            return response()->json([
                'success' => true,
                'message' => api_message('school_type_updated_successfully'),
                'data' => $schoolType,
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
        try {
            if ($schoolType->educationalStages()->exists()) {
                return response()->json([
                    'success' => false,
                    'message' => api_message('cannot_delete_school_type_with_associated_educational_stages'),
                ], 400);
            }

            $schoolType->delete();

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
