<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Content;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class ContentController extends Controller
{
    use ApiResponse;

    /**
     * Display a listing of content.
     */
    public function index(Request $request)
    {
        $query = Content::with(['subject', 'educationalStage', 'teacher']);
        $user = $request->user();
        if (\App\Support\RoleHelper::isTeacher($user) && ! \App\Support\RoleHelper::isAdmin($user)) {
            $query->where('teacher_id', $user->id);
        }
        if (\App\Support\RoleHelper::isStudent($user)) {
            if (! $user->educational_stage_id) {
                $query->whereRaw('1 = 0');
            } else {
                $query->where('educational_stage_id', $user->educational_stage_id);
            }
        }

        // Filter by subject
        if ($request->has('subject_id')) {
            $query->where('subject_id', $request->subject_id);
        }

        // Filter by educational stage
        if ($request->has('educational_stage_id')) {
            $query->where('educational_stage_id', $request->educational_stage_id);
        }

        // Filter by content type
        if ($request->has('content_type')) {
            $query->where('content_type', $request->content_type);
        }

        // Filter by language
        if ($request->has('language')) {
            $query->where('language', $request->language);
        }

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        $content = $query->orderBy('created_at', 'desc')->paginate(15);
        return $this->successResponse($content, 'Content retrieved successfully');
    }

    /**
     * Store a newly created content.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'title_ar' => 'required|string|max:255',
            'description' => 'nullable|string',
            'description_ar' => 'nullable|string',
            'content' => 'required|string',
            'content_ar' => 'nullable|string',
            'subject_id' => 'required|exists:subjects,id',
            'educational_stage_id' => 'required|exists:educational_stages,id',
            'content_type' => 'required|in:lesson,exercise,quiz,exam,resource',
            'language' => 'required|in:arabic,english,french',
            'difficulty_level' => 'required|in:beginner,intermediate,advanced',
            'estimated_duration' => 'nullable|integer|min:1',
            'tags' => 'nullable|array',
            'tags.*' => 'string',
            'is_free' => 'boolean',
            'price' => 'nullable|numeric|min:0',
            'status' => 'required|in:draft,published,archived'
        ]);

        $validated['teacher_id'] = auth()->id();
        $validated['tags'] = $validated['tags'] ?? [];

        $content = Content::create($validated);
        return $this->successResponse(
            $content->load(['subject', 'educationalStage', 'teacher']),
            'Content created successfully',
            201
        );
    }

    /**
     * Display the specified content.
     */
    public function show(Request $request, Content $content)
    {
        $user = $request->user();
        if (\App\Support\RoleHelper::isTeacher($user) && ! \App\Support\RoleHelper::isAdmin($user) && (int) $content->teacher_id !== (int) $user->id) {
            return $this->errorResponse('Content not found', 404);
        }

        return $this->successResponse(
            $content->load(['subject', 'educationalStage', 'teacher']),
            'Content retrieved successfully'
        );
    }

    /**
     * Update the specified content.
     */
    public function update(Request $request, Content $content)
    {
        $validated = $request->validate([
            'title' => 'sometimes|required|string|max:255',
            'title_ar' => 'sometimes|required|string|max:255',
            'description' => 'nullable|string',
            'description_ar' => 'nullable|string',
            'content' => 'sometimes|required|string',
            'content_ar' => 'nullable|string',
            'subject_id' => 'sometimes|required|exists:subjects,id',
            'educational_stage_id' => 'sometimes|required|exists:educational_stages,id',
            'content_type' => 'sometimes|required|in:lesson,exercise,quiz,exam,resource',
            'language' => 'sometimes|required|in:arabic,english,french',
            'difficulty_level' => 'sometimes|required|in:beginner,intermediate,advanced',
            'estimated_duration' => 'nullable|integer|min:1',
            'tags' => 'nullable|array',
            'tags.*' => 'string',
            'is_free' => 'boolean',
            'price' => 'nullable|numeric|min:0',
            'status' => 'sometimes|required|in:draft,published,archived'
        ]);

        if (isset($validated['tags'])) {
            $validated['tags'] = $validated['tags'] ?? [];
        }

        $user = $request->user();
        if (\App\Support\RoleHelper::isTeacher($user) && ! \App\Support\RoleHelper::isAdmin($user) && (int) $content->teacher_id !== (int) $user->id) {
            return $this->errorResponse('Access denied. You can only manage your own content.', 403);
        }

        $content->update($validated);
        return $this->successResponse(
            $content->load(['subject', 'educationalStage', 'teacher']),
            'Content updated successfully'
        );
    }

    /**
     * Remove the specified content.
     */
    public function destroy(Request $request, Content $content)
    {
        $user = $request->user();
        if (\App\Support\RoleHelper::isTeacher($user) && ! \App\Support\RoleHelper::isAdmin($user) && (int) $content->teacher_id !== (int) $user->id) {
            return $this->errorResponse('Access denied. You can only manage your own content.', 403);
        }

        $content->delete();
        return $this->successResponse(null, 'Content deleted successfully');
    }

    /**
     * Get content by subject.
     */
    public function bySubject($subjectId)
    {
        $content = Content::where('subject_id', $subjectId)
            ->with(['subject', 'educationalStage', 'teacher'])
            ->where('status', 'published')
            ->orderBy('created_at', 'desc')
            ->get();

        return $this->successResponse($content, 'Content retrieved successfully');
    }

    /**
     * Get content by educational stage.
     */
    public function byStage($stageId)
    {
        $content = Content::where('educational_stage_id', $stageId)
            ->with(['subject', 'educationalStage', 'teacher'])
            ->where('status', 'published')
            ->orderBy('created_at', 'desc')
            ->get();

        return $this->successResponse($content, 'Content retrieved successfully');
    }

    /**
     * Search content.
     */
    public function search(Request $request)
    {
        $query = $request->get('q');
        
        if (!$query) {
            return $this->errorResponse('Search query is required', 400);
        }

        $content = Content::where('status', 'published')
            ->where(function($q) use ($query) {
                $q->where('title', 'like', "%{$query}%")
                  ->orWhere('title_ar', 'like', "%{$query}%")
                  ->orWhere('description', 'like', "%{$query}%")
                  ->orWhere('description_ar', 'like', "%{$query}%")
                  ->orWhere('tags', 'like', "%{$query}%");
            })
            ->with(['subject', 'educationalStage', 'teacher'])
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return $this->successResponse($content, 'Search results retrieved successfully');
    }
} 