<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Subject;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class SubjectController extends Controller
{
    use ApiResponse;

    /**
     * Display a listing of subjects.
     */
    public function index(Request $request)
    {
        $query = Subject::with(['educationalStage', 'educationalPath']);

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
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'name_ar' => 'required|string|max:255',
            'description' => 'nullable|string',
            'description_ar' => 'nullable|string',
            'educational_stage_id' => 'required|exists:educational_stages,id',
            'educational_path_id' => 'nullable|exists:educational_paths,id',
            'teaching_language' => 'required|in:arabic,english,french',
            'is_active' => 'boolean'
        ]);

        $subject = Subject::create($validated);
        return $this->successResponse(
            $subject->load(['educationalStage', 'educationalPath']),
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
            $subject->load(['educationalStage', 'educationalPath']),
            'Subject retrieved successfully'
        );
    }

    /**
     * Update the specified subject.
     */
    public function update(Request $request, Subject $subject)
    {
        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'name_ar' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
            'description_ar' => 'nullable|string',
            'educational_stage_id' => 'sometimes|required|exists:educational_stages,id',
            'educational_path_id' => 'nullable|exists:educational_paths,id',
            'teaching_language' => 'sometimes|required|in:arabic,english,french',
            'is_active' => 'boolean'
        ]);

        $subject->update($validated);
        return $this->successResponse(
            $subject->load(['educationalStage', 'educationalPath']),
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
        $subjects = Subject::where('educational_stage_id', $stageId)
            ->with(['educationalStage', 'educationalPath'])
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