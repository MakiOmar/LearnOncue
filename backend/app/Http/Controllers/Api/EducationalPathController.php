<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EducationalPath;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class EducationalPathController extends Controller
{
    use ApiResponse;

    /**
     * Display a listing of educational paths.
     */
    public function index(Request $request)
    {
        $query = EducationalPath::with(['educationalStage']);

        // Filter by educational stage
        if ($request->has('educational_stage_id')) {
            $query->where('educational_stage_id', $request->educational_stage_id);
        }

        // Filter by path type
        if ($request->has('path_type')) {
            $query->where('path_type', $request->path_type);
        }

        $paths = $query->get();
        return $this->successResponse($paths, 'Educational paths retrieved successfully');
    }

    /**
     * Store a newly created educational path.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'name_ar' => 'required|string|max:255',
            'name_en' => 'required|string|max:255',
            'educational_stage_id' => 'required|exists:educational_stages,id',
            'path_type' => 'nullable|string|max:50',
            'is_active' => 'boolean',
            'school_type_ids' => 'nullable|array',
            'school_type_ids.*' => 'exists:school_types,id',
            'required_school_types' => 'nullable|array',
            'required_school_types.*' => 'exists:school_types,id'
        ]);

        $path = EducationalPath::create($validated);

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

        return $this->successResponse(
            $path->load(['educationalStage', 'schoolTypes']),
            'Educational path created successfully',
            201
        );
    }

    /**
     * Display the specified educational path.
     */
    public function show(EducationalPath $educationalPath)
    {
        return $this->successResponse(
            $educationalPath->load(['educationalStage', 'schoolTypes']),
            'Educational path retrieved successfully'
        );
    }

    /**
     * Update the specified educational path.
     */
    public function update(Request $request, EducationalPath $educationalPath)
    {
        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'name_ar' => 'sometimes|required|string|max:255',
            'name_en' => 'sometimes|required|string|max:255',
            'educational_stage_id' => 'sometimes|required|exists:educational_stages,id',
            'path_type' => 'nullable|string|max:50',
            'is_active' => 'boolean',
            'school_type_ids' => 'nullable|array',
            'school_type_ids.*' => 'exists:school_types,id',
            'required_school_types' => 'nullable|array',
            'required_school_types.*' => 'exists:school_types,id'
        ]);

        $educationalPath->update($validated);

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

        return $this->successResponse(
            $educationalPath->load(['educationalStage', 'schoolTypes']),
            'Educational path updated successfully'
        );
    }

    /**
     * Remove the specified educational path.
     */
    public function destroy(EducationalPath $educationalPath)
    {
        // Check if path has related content
        if ($educationalPath->content()->exists()) {
            return $this->errorResponse('Cannot delete educational path with associated content', 422);
        }

        $educationalPath->delete();
        return $this->successResponse(null, 'Educational path deleted successfully');
    }

    /**
     * Get educational paths by educational stage.
     */
    public function byStage($stageId)
    {
        $paths = EducationalPath::where('educational_stage_id', $stageId)
            ->with(['educationalStage', 'schoolTypes'])
            ->get();

        return $this->successResponse($paths, 'Educational paths retrieved successfully');
    }
}