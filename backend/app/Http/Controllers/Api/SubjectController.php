<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Subject;
use App\Traits\ApiResponse;
use App\Support\BilingualName;
use Illuminate\Http\Request;

class SubjectController extends Controller
{
    use ApiResponse;

    /**
     * Display a listing of subjects.
     */
    public function index(Request $request)
    {
        $query = Subject::with(['educationalStage', 'educationalPath', 'levels', 'educationalStages', 'schoolTypes', 'educationalPaths']);

        // Filter by educational stage
        if ($request->has('educational_stage_id')) {
            $query->where('educational_stage_id', $request->educational_stage_id);
        }

        // Filter by educational path
        if ($request->has('educational_path_id')) {
            $query->where('educational_path_id', $request->educational_path_id);
        }

        // Filter by teaching language
        if ($request->has('teaching_language')) {
            $query->where('teaching_language', $request->teaching_language);
        }

        $subjects = $query->get();
        return $this->successResponse($subjects, 'Subjects retrieved successfully');
    }

    /**
     * Store a newly created subject.
     */
    public function store(Request $request)
    {
        BilingualName::fill($request);
        $validated = $request->validate([
            'name' => 'nullable|string|max:255',
            'name_ar' => 'required|string|max:255',
            'name_en' => 'required|string|max:255',
            'code' => 'nullable|string|max:20|unique:subjects,code',
            'description' => 'nullable|string',
            'is_active' => 'boolean',
            'level_ids' => 'nullable|array',
            'level_ids.*' => 'exists:levels,id',
            'required_levels' => 'nullable|array',
            'required_levels.*' => 'exists:levels,id',
            'educational_stage_ids' => 'nullable|array',
            'educational_stage_ids.*' => 'exists:educational_stages,id',
            'required_stages' => 'nullable|array',
            'required_stages.*' => 'exists:educational_stages,id',
            'school_type_ids' => 'nullable|array',
            'school_type_ids.*' => 'exists:school_types,id',
            'required_school_types' => 'nullable|array',
            'required_school_types.*' => 'exists:school_types,id',
            'educational_path_ids' => 'nullable|array',
            'educational_path_ids.*' => 'exists:educational_paths,id',
            'required_paths' => 'nullable|array',
            'required_paths.*' => 'exists:educational_paths,id'
        ]);

        $subject = Subject::create($validated);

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
            
            $subject->levels()->attach($levelData);
        }

        // Attach educational stages if provided
        if (isset($validated['educational_stage_ids']) && is_array($validated['educational_stage_ids'])) {
            $requiredStages = $validated['required_stages'] ?? [];
            
            $stageData = [];
            foreach ($validated['educational_stage_ids'] as $index => $stageId) {
                $stageData[$stageId] = [
                    'is_required' => in_array($stageId, $requiredStages),
                    'sort_order' => $index,
                    'created_at' => now(),
                    'updated_at' => now()
                ];
            }
            
            $subject->educationalStages()->attach($stageData);
        }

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
            
            $subject->schoolTypes()->attach($schoolTypeData);
        }

        // Attach educational paths if provided
        if (isset($validated['educational_path_ids']) && is_array($validated['educational_path_ids'])) {
            $requiredPaths = $validated['required_paths'] ?? [];
            
            $pathData = [];
            foreach ($validated['educational_path_ids'] as $index => $pathId) {
                $pathData[$pathId] = [
                    'is_required' => in_array($pathId, $requiredPaths),
                    'sort_order' => $index,
                    'created_at' => now(),
                    'updated_at' => now()
                ];
            }
            
            $subject->educationalPaths()->attach($pathData);
        }

        return $this->successResponse(
            $subject->load(['educationalStage', 'educationalPath', 'levels', 'educationalStages', 'schoolTypes', 'educationalPaths']),
            'Subject created successfully',
            201
        );
    }

    /**
     * Display the specified subject.
     */
    public function show(Subject $subject)
    {
        return $this->successResponse(
            $subject->load(['educationalStage', 'educationalPath', 'levels', 'educationalStages', 'schoolTypes', 'educationalPaths']),
            'Subject retrieved successfully'
        );
    }

    /**
     * Update the specified subject.
     */
    public function update(Request $request, Subject $subject)
    {
        BilingualName::fill($request);
        $validated = $request->validate([
            'name' => 'nullable|string|max:255',
            'name_ar' => 'sometimes|required|string|max:255',
            'name_en' => 'sometimes|required|string|max:255',
            'code' => 'nullable|string|max:20|unique:subjects,code,' . $subject->id,
            'description' => 'nullable|string',
            'is_active' => 'boolean',
            'level_ids' => 'nullable|array',
            'level_ids.*' => 'exists:levels,id',
            'required_levels' => 'nullable|array',
            'required_levels.*' => 'exists:levels,id',
            'educational_stage_ids' => 'nullable|array',
            'educational_stage_ids.*' => 'exists:educational_stages,id',
            'required_stages' => 'nullable|array',
            'required_stages.*' => 'exists:educational_stages,id',
            'school_type_ids' => 'nullable|array',
            'school_type_ids.*' => 'exists:school_types,id',
            'required_school_types' => 'nullable|array',
            'required_school_types.*' => 'exists:school_types,id',
            'educational_path_ids' => 'nullable|array',
            'educational_path_ids.*' => 'exists:educational_paths,id',
            'required_paths' => 'nullable|array',
            'required_paths.*' => 'exists:educational_paths,id'
        ]);

        if (empty($validated['name'])) {
            unset($validated['name']);
        }

        $subject->update($validated);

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
            
            $subject->levels()->sync($levelData);
        }

        // Update educational stages if provided
        if (isset($validated['educational_stage_ids'])) {
            $requiredStages = $validated['required_stages'] ?? [];
            
            $stageData = [];
            foreach ($validated['educational_stage_ids'] as $index => $stageId) {
                $stageData[$stageId] = [
                    'is_required' => in_array($stageId, $requiredStages),
                    'sort_order' => $index,
                    'updated_at' => now()
                ];
            }
            
            $subject->educationalStages()->sync($stageData);
        }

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
            
            $subject->schoolTypes()->sync($schoolTypeData);
        }

        // Update educational paths if provided
        if (isset($validated['educational_path_ids'])) {
            $requiredPaths = $validated['required_paths'] ?? [];
            
            $pathData = [];
            foreach ($validated['educational_path_ids'] as $index => $pathId) {
                $pathData[$pathId] = [
                    'is_required' => in_array($pathId, $requiredPaths),
                    'sort_order' => $index,
                    'updated_at' => now()
                ];
            }
            
            $subject->educationalPaths()->sync($pathData);
        }

        return $this->successResponse(
            $subject->load(['educationalStage', 'educationalPath', 'levels', 'educationalStages', 'schoolTypes', 'educationalPaths']),
            'Subject updated successfully'
        );
    }

    /**
     * Remove the specified subject.
     */
    public function destroy(Subject $subject)
    {
        // Check if subject has related content
        if ($subject->content()->exists()) {
            return $this->errorResponse('Cannot delete subject with associated content', 422);
        }

        $subject->delete();
        return $this->successResponse(null, 'Subject deleted successfully');
    }

    /**
     * Get subjects by educational stage.
     */
    public function byStage($stageId)
    {
        $subjects = Subject::where(function ($query) use ($stageId) {
            $query->where('educational_stage_id', $stageId)
                ->orWhereHas('educationalStages', fn ($stages) => $stages->where('educational_stages.id', $stageId));
        })
            ->with(['educationalStage', 'educationalPath', 'levels', 'educationalStages', 'schoolTypes', 'educationalPaths'])
            ->get();

        return $this->successResponse($subjects, 'Subjects retrieved successfully');
    }

    /**
     * Get subjects by educational path.
     */
    public function byPath($pathId)
    {
        $subjects = Subject::where('educational_path_id', $pathId)
            ->with(['educationalStage', 'educationalPath'])
            ->get();

        return $this->successResponse($subjects, 'Subjects retrieved successfully');
    }

    /**
     * Check if a subject with the same Arabic or English name already exists.
     */
    public function checkDuplicate(Request $request)
    {
        $validated = $request->validate([
            'name_ar' => 'nullable|string|max:255',
            'name_en' => 'nullable|string|max:255',
            'exclude_id' => 'nullable|integer|exists:subjects,id',
        ]);

        $excludeId = $validated['exclude_id'] ?? null;
        $duplicates = [];

        $nameAr = trim($validated['name_ar'] ?? '');
        if ($nameAr !== '') {
            $query = Subject::where('name_ar', $nameAr);
            if ($excludeId) {
                $query->where('id', '!=', $excludeId);
            }
            if ($query->exists()) {
                $duplicates['name_ar'] = true;
            }
        }

        $nameEn = trim($validated['name_en'] ?? '');
        if ($nameEn !== '') {
            $query = Subject::whereRaw('LOWER(name_en) = ?', [strtolower($nameEn)]);
            if ($excludeId) {
                $query->where('id', '!=', $excludeId);
            }
            if ($query->exists()) {
                $duplicates['name_en'] = true;
            }
        }

        return $this->successResponse([
            'exists' => !empty($duplicates),
            'duplicates' => $duplicates,
        ], 'Duplicate check completed');
    }

    /**
     * Bulk operations for subjects (admin only).
     */
    public function bulkOperations(Request $request)
    {
        $validated = $request->validate([
            'action' => 'required|in:activate,deactivate,delete',
            'subject_ids' => 'required|array|min:1',
            'subject_ids.*' => 'integer|exists:subjects,id',
        ]);

        $subjects = Subject::whereIn('id', $validated['subject_ids']);
        $count = 0;

        switch ($validated['action']) {
            case 'activate':
                $count = $subjects->update(['is_active' => true]);
                break;

            case 'deactivate':
                $count = $subjects->update(['is_active' => false]);
                break;

            case 'delete':
                $subjectsList = $subjects->get();
                foreach ($subjectsList as $subject) {
                    if ($subject->content()->exists()) {
                        return $this->errorResponse(
                            "Cannot delete subject '{$subject->name}' with associated content",
                            422
                        );
                    }
                }
                $count = Subject::whereIn('id', $validated['subject_ids'])->delete();
                break;
        }

        return $this->successResponse([
            'action' => $validated['action'],
            'affected_count' => $count,
            'subject_ids' => $validated['subject_ids'],
        ], "Bulk {$validated['action']} operation completed successfully");
    }

    /**
     * Delete multiple subjects.
     */
    public function deleteMultiple(Request $request)
    {
        $validated = $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'integer|exists:subjects,id'
        ]);

        $subjects = Subject::whereIn('id', $validated['ids'])->get();
        
        // Check if any subject has related content
        foreach ($subjects as $subject) {
            if ($subject->content()->exists()) {
                return $this->errorResponse(
                    "Cannot delete subject '{$subject->name}' with associated content", 
                    422
                );
            }
        }

        $deletedCount = Subject::whereIn('id', $validated['ids'])->delete();
        
        return $this->successResponse(
            ['deleted_count' => $deletedCount], 
            "Successfully deleted {$deletedCount} subjects"
        );
    }
} 