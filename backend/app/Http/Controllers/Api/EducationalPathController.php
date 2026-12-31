<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EducationalPath;
use App\Support\TranslationApiHelper;
use App\Traits\ApiResponse;
use App\Services\TranslationWriteService;
use App\Support\NestedTranslations;
use App\Support\Pagination;
use Illuminate\Http\Request;

class EducationalPathController extends Controller
{
    use ApiResponse;

    /**
     * Display a listing of educational paths.
     */
    public function index(Request $request)
    {
        $query = EducationalPath::with(['educationalStage', 'levels', 'schoolTypes']);

        // Filter by educational stage
        if ($request->has('educational_stage_id')) {
            $query->where('educational_stage_id', $request->educational_stage_id);
        }

        // Filter by path type
        if ($request->has('path_type')) {
            $query->where('path_type', $request->path_type);
        }

        \App\Support\LocaleListing::constrainReference($query);
        $paths = $query->limit(Pagination::catalogCap())->get();
        TranslationApiHelper::presentEducationalPaths($paths, $request);
        TranslationApiHelper::presentNestedLoaded($paths, $request);

        return $this->successResponse($paths, api_message('educational_paths_retrieved_successfully'));
    }

    /**
     * Store a newly created educational path.
     */
    public function store(Request $request)
    {
        $validated = $request->validate(array_merge([
            'name' => 'prohibited',
            'name_ar' => 'prohibited',
            'name_en' => 'prohibited',
            'educational_stage_id' => 'required|exists:educational_stages,id',
            'path_type' => 'nullable|string|max:50',
            'is_active' => 'boolean',
            'school_type_ids' => 'nullable|array',
            'school_type_ids.*' => 'exists:school_types,id',
            'required_school_types' => 'nullable|array',
            'required_school_types.*' => 'exists:school_types,id',
            'level_ids' => 'nullable|array',
            'level_ids.*' => 'exists:levels,id',
            'required_levels' => 'nullable|array',
            'required_levels.*' => 'exists:levels,id',
        ], app(TranslationWriteService::class)->nestedTranslationRules(['name'], 255, true, ['name'])));
        $translations = NestedTranslations::pull($validated);
        $validated['name'] = NestedTranslations::defaultText($translations, 'name');

        $path = EducationalPath::create($validated);
        app(TranslationWriteService::class)->syncEducationalPath($path, $translations);

        // Attach school types if provided
        if (isset($validated['school_type_ids']) && is_array($validated['school_type_ids'])) {
            $requiredSchoolTypes = $validated['required_school_types'] ?? [];
            
            $schoolTypeData = [];
            foreach ($validated['school_type_ids'] as $index => $schoolTypeId) {
                $schoolTypeData[$schoolTypeId] = [
                    'is_required' => in_array($schoolTypeId, $requiredSchoolTypes),
                    'sort_order' => $index,
                    'created_at' => now(),
                    'updated_at' => now()
                ];
            }
            
            $path->schoolTypes()->attach($schoolTypeData);
        }

        // Attach levels if provided
        if (isset($validated['level_ids']) && is_array($validated['level_ids'])) {
            $requiredLevels = $validated['required_levels'] ?? [];
            
            $levelData = [];
            foreach ($validated['level_ids'] as $index => $levelId) {
                $levelData[$levelId] = [
                    'is_required' => in_array($levelId, $requiredLevels),
                    'sort_order' => $index,
                    'created_at' => now(),
                    'updated_at' => now()
                ];
            }
            
            $path->levels()->attach($levelData);
        }

        return $this->successResponse(
            $path->load(['educationalStage', 'schoolTypes', 'levels']),
            api_message('educational_path_created_successfully'),
            201
        );
    }

    /**
     * Display the specified educational path.
     */
    public function show(Request $request, EducationalPath $educationalPath)
    {
        $educationalPath->load(['educationalStage', 'schoolTypes']);
        TranslationApiHelper::presentEducationalPaths(collect([$educationalPath]), $request);
        TranslationApiHelper::presentNestedLoaded($educationalPath, $request);

        return $this->successResponse(
            $educationalPath, api_message('educational_path_retrieved_successfully')
        );
    }

    /**
     * Update the specified educational path.
     */
    public function update(Request $request, EducationalPath $educationalPath)
    {
        $validated = $request->validate(array_merge([
            'name' => 'prohibited',
            'name_ar' => 'prohibited',
            'name_en' => 'prohibited',
            'educational_stage_id' => 'sometimes|required|exists:educational_stages,id',
            'path_type' => 'nullable|string|max:50',
            'is_active' => 'boolean',
            'school_type_ids' => 'nullable|array',
            'school_type_ids.*' => 'exists:school_types,id',
            'required_school_types' => 'nullable|array',
            'required_school_types.*' => 'exists:school_types,id',
            'level_ids' => 'nullable|array',
            'level_ids.*' => 'exists:levels,id',
            'required_levels' => 'nullable|array',
            'required_levels.*' => 'exists:levels,id',
        ], app(TranslationWriteService::class)->nestedTranslationRules(['name'], 255)));
        $translations = NestedTranslations::pull($validated);

        $educationalPath->update($validated);
        app(TranslationWriteService::class)->syncEducationalPath($educationalPath, $translations);

        // Update school types if provided
        if (isset($validated['school_type_ids'])) {
            $requiredSchoolTypes = $validated['required_school_types'] ?? [];
            
            $schoolTypeData = [];
            foreach ($validated['school_type_ids'] as $index => $schoolTypeId) {
                $schoolTypeData[$schoolTypeId] = [
                    'is_required' => in_array($schoolTypeId, $requiredSchoolTypes),
                    'sort_order' => $index,
                    'updated_at' => now()
                ];
            }
            
            $educationalPath->schoolTypes()->sync($schoolTypeData);
        }

        // Update levels if provided
        if (isset($validated['level_ids'])) {
            $requiredLevels = $validated['required_levels'] ?? [];
            
            $levelData = [];
            foreach ($validated['level_ids'] as $index => $levelId) {
                $levelData[$levelId] = [
                    'is_required' => in_array($levelId, $requiredLevels),
                    'sort_order' => $index,
                    'updated_at' => now()
                ];
            }
            
            $educationalPath->levels()->sync($levelData);
        }

        return $this->successResponse(
            $educationalPath->load(['educationalStage', 'schoolTypes', 'levels']),
            api_message('educational_path_updated_successfully')
        );
    }

    /**
     * Remove the specified educational path.
     */
    public function destroy(EducationalPath $educationalPath)
    {
        // Check if path has related content
        if ($educationalPath->content()->exists()) {
            return $this->errorResponse(api_message('cannot_delete_educational_path_with_associated_content'), 422);
        }

        $educationalPath->delete();
        return $this->successResponse(null, api_message('educational_path_deleted_successfully'));
    }

    /**
     * Get educational paths by educational stage.
     */
    public function byStage($stageId)
    {
        $pathsQuery = EducationalPath::where('educational_stage_id', $stageId)
            ->with(['educationalStage', 'schoolTypes', 'levels']);
        \App\Support\LocaleListing::constrainReference($pathsQuery);
        $paths = $pathsQuery->limit(Pagination::catalogCap())->get();
        TranslationApiHelper::presentEducationalPaths($paths, request());
        TranslationApiHelper::presentNestedLoaded($paths, request());

        return $this->successResponse($paths, api_message('educational_paths_retrieved_successfully'));
    }

    /**
     * Get educational paths by level.
     */
    public function byLevel($levelId)
    {
        $pathsQuery = EducationalPath::whereHas('levels', function($query) use ($levelId) {
                $query->where('levels.id', $levelId);
            })
            ->with(['educationalStage', 'schoolTypes', 'levels']);
        \App\Support\LocaleListing::constrainReference($pathsQuery);
        $paths = $pathsQuery->limit(Pagination::catalogCap())->get();
        TranslationApiHelper::presentEducationalPaths($paths, request());
        TranslationApiHelper::presentNestedLoaded($paths, request());

        return $this->successResponse($paths, api_message('educational_paths_retrieved_successfully'));
    }
}