<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Content;
use App\Services\TranslationWriteService;
use App\Support\NestedTranslations;
use App\Support\Pagination;
use App\Support\TranslationApiHelper;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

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
        } elseif (! \App\Support\RoleHelper::isAdmin($user)) {
            $query->where('status', 'published');
        }

        foreach (['subject_id', 'educational_stage_id', 'status', 'teaching_language'] as $filter) {
            if ($request->filled($filter) && is_scalar($request->input($filter))) {
                $query->where($filter, $request->input($filter));
            }
        }

        $like = Pagination::like(is_string($request->input('search')) ? $request->input('search') : null);
        if ($like) {
            $query->where(fn ($q) => $q->where('title_ar', 'like', $like)->orWhere('title_en', 'like', $like));
        }

        Pagination::sort($query, $request, ['title_ar', 'title_en', 'status', 'duration', 'created_at']);

        $content = $query->paginate(Pagination::perPage($request));
        TranslationApiHelper::presentContent($content, $request, ! \App\Support\RoleHelper::isAdmin($user) && ! \App\Support\RoleHelper::isTeacher($user));

        return $this->successResponse($content, 'Content retrieved successfully');
    }

    /**
     * Store a newly created content.
     */
    public function store(Request $request)
    {
        $validated = $request->validate($this->rules());
        $translations = NestedTranslations::pull($validated);
        $validated['teacher_id'] = $this->ownerId($request, $validated) ?? $request->user()->id;

        DB::beginTransaction();
        try {
            $content = Content::create($validated);
            app(TranslationWriteService::class)->syncContent($content, $validated, $translations);
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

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
        if (! \App\Support\RoleHelper::isAdmin($user) && ! \App\Support\RoleHelper::isTeacher($user) && $content->status !== 'published') {
            return $this->errorResponse('Content not found', 404);
        }

        $content->load(['subject', 'educationalStage', 'teacher']);
        $adminExact = TranslationApiHelper::adminExactContent($request, $content);
        TranslationApiHelper::presentContent(collect([$content]), $request, ! $adminExact);

        return $this->successResponse($content, 'Content retrieved successfully');
    }

    /**
     * Update the specified content.
     */
    public function update(Request $request, Content $content)
    {
        $validated = $request->validate($this->rules(true));
        $translations = NestedTranslations::pull($validated);
        $owner = $this->ownerId($request, $validated);
        unset($validated['teacher_id']);
        if ($owner) {
            $validated['teacher_id'] = $owner;
        }

        $user = $request->user();
        if (\App\Support\RoleHelper::isTeacher($user) && ! \App\Support\RoleHelper::isAdmin($user) && (int) $content->teacher_id !== (int) $user->id) {
            return $this->errorResponse('Access denied. You can only manage your own content.', 403);
        }

        DB::beginTransaction();
        try {
            $content->update($validated);
            app(TranslationWriteService::class)->syncContent($content, $validated, $translations);
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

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
                $like = Pagination::like(is_string($query) ? $query : null) ?? '%';
                $q->where('title_ar', 'like', $like)
                  ->orWhere('title_en', 'like', $like)
                  ->orWhere('description_ar', 'like', $like)
                  ->orWhere('description_en', 'like', $like);
            })
            ->with(['subject', 'educationalStage', 'teacher'])
            ->orderBy('created_at', 'desc')
            ->paginate(Pagination::perPage($request));

        TranslationApiHelper::presentContent($content, $request, true);

        return $this->successResponse($content, 'Search results retrieved successfully');
    }

    private function rules(bool $partial = false): array
    {
        $required = $partial ? 'sometimes|required' : 'required';

        return array_merge([
            'title_ar' => $required.'|string|max:255',
            'title_en' => 'nullable|string|max:255',
            'description_ar' => 'nullable|string|max:5000',
            'description_en' => 'nullable|string|max:5000',
            'video_url' => 'nullable|url:http,https|max:255',
            'thumbnail_url' => 'nullable|url:http,https|max:255',
            'hosting_type' => 'nullable|string|max:255',
            'hosting_provider' => 'nullable|string|max:255',
            'subject_id' => $required.'|exists:subjects,id',
            'educational_stage_id' => $required.'|exists:educational_stages,id',
            'semester_id' => 'nullable|exists:semesters,id',
            'path_id' => 'nullable|exists:educational_paths,id',
            'teacher_id' => 'nullable|exists:users,id',
            'school_id' => 'nullable|exists:schools,id',
            'teaching_language' => 'sometimes|required|string|max:255',
            'status' => 'sometimes|required|in:draft,published,archived',
            'duration' => 'nullable|integer|min:0|max:86400',
            'education_type' => 'sometimes|required|in:k12,university',
        ], app(TranslationWriteService::class)->nestedTranslationRules(['title', 'description'], 5000));
    }

    private function ownerId(Request $request, array $validated): ?int
    {
        return \App\Support\RoleHelper::isAdmin($request->user()) && ! empty($validated['teacher_id'])
            ? (int) $validated['teacher_id']
            : null;
    }
}
