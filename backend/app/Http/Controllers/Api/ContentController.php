<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Content;
use App\Services\LessonAccessService;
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

    public function __construct(
        private TranslationWriteService $translations,
        private TranslationApiHelper $translationApi,
        private LessonAccessService $access,
    ) {
    }

    /**
     * Display a listing of content.
     */
    public function index(Request $request)
    {
        $query = Content::with(['subject', 'educationalStage', 'teacher:id,name,profile_image']);
        $user = $request->user();
        if (\App\Support\RoleHelper::isTeacher($user) && ! \App\Support\RoleHelper::isAdmin($user)) {
            $query->where('teacher_id', $user->id);
        } elseif (! \App\Support\RoleHelper::isAdmin($user)) {
            $query->where('status', 'published');
        }
        if (\App\Support\RoleHelper::isStudent($user)) {
            if (! $user->educational_stage_id) {
                $query->whereRaw('1 = 0');
            } else {
                $query->where('educational_stage_id', $user->educational_stage_id);
            }
        }

        foreach (['subject_id', 'educational_stage_id', 'status', 'teaching_language'] as $filter) {
            if ($request->filled($filter) && is_scalar($request->input($filter))) {
                $query->where($filter, $request->input($filter));
            }
        }

        $like = Pagination::like(is_string($request->input('search')) ? $request->input('search') : null);
        if ($like) {
            \App\Support\LocaleListing::searchTranslation($query, 'title', (string) $request->input('search'));
        }

        \App\Support\LocaleListing::constrainContent($query);

        Pagination::sort($query, $request, ['status', 'duration', 'created_at']);

        $content = $query->paginate(Pagination::perPage($request));
        $forPublic = ! \App\Support\RoleHelper::isAdmin($user) && ! \App\Support\RoleHelper::isTeacher($user);
        $this->translationApi->presentContent($content, $request, $forPublic);
        $this->translationApi->presentNestedLoaded($content, $request, $forPublic);

        return $this->successResponse($content, api_message('content_retrieved_successfully'));
    }

    /**
     * Store a newly created content.
     */
    public function store(\App\Http\Requests\StoreContentRequest $request)
    {
        $validated = $request->validated();
        if ($this->access->cannotPublishContent($request->user(), $validated)) {
            return $this->errorResponse(api_message('teacher_account_is_pending_approval'), 403);
        }

        $translations = NestedTranslations::pull($validated);
        $validated['teacher_id'] = $this->ownerId($request, $validated) ?? $request->user()->id;

        DB::beginTransaction();
        try {
            $content = Content::create($validated);
            $this->translations->syncContent($content, $translations);
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        return $this->successResponse(
            $content->load(['subject', 'educationalStage', 'teacher:id,name,profile_image']),
            api_message('content_created_successfully'),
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
            return $this->errorResponse(api_message('content_not_found'), 404);
        }
        if (! \App\Support\RoleHelper::isAdmin($user) && ! \App\Support\RoleHelper::isTeacher($user) && $content->status !== 'published') {
            return $this->errorResponse(api_message('content_not_found'), 404);
        }

        $content->load(['subject', 'educationalStage', 'teacher:id,name,profile_image']);
        $adminExact = $this->translationApi->adminExactContent($request, $content);
        $this->translationApi->presentContent(collect([$content]), $request, ! $adminExact);
        $this->translationApi->presentNestedLoaded($content, $request, ! $adminExact);

        return $this->successResponse($content, api_message('content_retrieved_successfully'));
    }

    /**
     * Update the specified content.
     */
    public function update(\App\Http\Requests\UpdateContentRequest $request, Content $content)
    {
        $validated = $request->validated();
        $translations = NestedTranslations::pull($validated);
        $owner = $this->ownerId($request, $validated);
        unset($validated['teacher_id']);
        if ($owner) {
            $validated['teacher_id'] = $owner;
        }

        $user = $request->user();
        if (\App\Support\RoleHelper::isTeacher($user) && ! \App\Support\RoleHelper::isAdmin($user) && (int) $content->teacher_id !== (int) $user->id) {
            return $this->errorResponse(api_message('access_denied_you_can_only_manage_your_own_content'), 403);
        }
        if ($this->access->cannotPublishContent($user, $validated)) {
            return $this->errorResponse(api_message('teacher_account_is_pending_approval'), 403);
        }

        DB::beginTransaction();
        try {
            $content->update($validated);
            $this->translations->syncContent($content, $translations);
            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }

        return $this->successResponse(
            $content->load(['subject', 'educationalStage', 'teacher:id,name,profile_image']),
            api_message('content_updated_successfully')
        );
    }

    /**
     * Remove the specified content.
     */
    public function destroy(Request $request, Content $content)
    {
        if ($request->user()->cannot('delete', $content)) {
            return $this->errorResponse(api_message('access_denied_you_can_only_manage_your_own_content'), 403);
        }

        $content->delete();
        return $this->successResponse(null, api_message('content_deleted_successfully'));
    }

    /**
     * Get content by subject.
     */
    public function bySubject(Request $request, $subjectId)
    {
        $contentQuery = Content::where('subject_id', $subjectId)
            ->with(['subject', 'educationalStage', 'teacher:id,name,profile_image'])
            ->where('status', 'published')
            ->orderBy('created_at', 'desc');
        \App\Support\LocaleListing::constrainContent($contentQuery);
        $content = $contentQuery->paginate(Pagination::perPage($request));
        $this->translationApi->presentContent($content, $request, true);
        $this->translationApi->presentNestedLoaded($content, $request, true);

        return $this->successResponse($content, api_message('content_retrieved_successfully'));
    }

    /**
     * Get content by educational stage.
     */
    public function byStage(Request $request, $stageId)
    {
        $contentQuery = Content::where('educational_stage_id', $stageId)
            ->with(['subject', 'educationalStage', 'teacher:id,name,profile_image'])
            ->where('status', 'published')
            ->orderBy('created_at', 'desc');
        \App\Support\LocaleListing::constrainContent($contentQuery);
        $content = $contentQuery->paginate(Pagination::perPage($request));
        $this->translationApi->presentContent($content, $request, true);
        $this->translationApi->presentNestedLoaded($content, $request, true);

        return $this->successResponse($content, api_message('content_retrieved_successfully'));
    }

    /**
     * Search content.
     */
    public function search(Request $request)
    {
        $query = $request->get('q');
        
        if (!$query) {
            return $this->errorResponse(api_message('search_query_is_required'), 400);
        }

        $contentQuery = Content::where('status', 'published')
            ->with(['subject', 'educationalStage', 'teacher:id,name,profile_image'])
            ->orderBy('created_at', 'desc');
        \App\Support\LocaleListing::constrainContent($contentQuery);
        \App\Support\LocaleListing::searchAnyTranslation($contentQuery, ['title', 'description'], (string) $query);
        $content = $contentQuery->paginate(Pagination::perPage($request));

        $this->translationApi->presentContent($content, $request, true);
        $this->translationApi->presentNestedLoaded($content, $request, true);

        return $this->successResponse($content, api_message('search_results_retrieved_successfully'));
    }

    private function ownerId(Request $request, array $validated): ?int
    {
        return \App\Support\RoleHelper::isAdmin($request->user()) && ! empty($validated['teacher_id'])
            ? (int) $validated['teacher_id']
            : null;
    }
}
