<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Models\MediaFolder;
use App\Models\MediaTag;
use App\Services\MediaService;
use App\Support\Pagination;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class MediaController extends Controller
{
    use ApiResponse;

    protected MediaService $mediaService;

    public function __construct(MediaService $mediaService)
    {
        $this->mediaService = $mediaService;
    }

    /**
     * Get all media with filters
     */
    public function index(Request $request)
    {
        $query = $this->scopedMediaQuery($request->user())
            ->with(['folder', 'uploader:id,name,email', 'tags'])
            ->select('media.*');

        // Search
        if ($request->filled('search')) {
            $query->search($request->search);
        }

        // Filter by type
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        // Filter by folder
        if ($request->filled('folder_id')) {
            if ($request->folder_id === 'null' || $request->folder_id === 'uncategorized') {
                $query->whereNull('folder_id');
            } else {
                $query->where('folder_id', $request->folder_id);
            }
        }

        // Filter by uploader
        if ($request->filled('uploaded_by')) {
            $query->where('uploaded_by', $request->uploaded_by);
        }

        // Filter by mime type
        if ($request->filled('mime_type')) {
            $query->where('mime_type', 'like', $request->mime_type . '%');
        }

        // Filter by date range
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        // Sorting
        Pagination::sort($query, $request, ['created_at', 'updated_at', 'title', 'original_filename', 'file_size', 'type']);

        $media = $query->paginate(Pagination::perPage($request, 20));

        return $this->successResponse($media, api_message('media_retrieved_successfully'));
    }

    /**
     * Get media by ID
     */
    public function show($id)
    {
        $media = Media::with(['folder', 'uploader', 'tags', 'usage.usable'])->findOrFail($id);
        if (! $this->canManageMedia(request()->user(), $media)) {
            return $this->errorResponse(api_message('media_not_found'), 404);
        }
        return $this->successResponse($media, api_message('media_retrieved_successfully'));
    }

    /**
     * Upload media
     */
    public function upload(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'file' => 'required|file|max:' . ($this->mediaService->getMaxFileSize() / 1024),
            'title' => 'nullable|string|max:255',
            'alt_text' => 'nullable|string',
            'caption' => 'nullable|string',
            'description' => 'nullable|string',
            'folder_id' => 'nullable|exists:media_folders,id'
        ]);

        if ($validator->fails()) {
            return $this->errorResponse(api_message('validation_failed'), 422, $validator->errors());
        }

        if (! \App\Support\RoleHelper::isAdmin($request->user()) && ! $request->user()->isApprovedTeacher()) {
            return $this->errorResponse(api_message('only_approved_teachers_and_admins_can_upload_media'), 403);
        }

        $validated = $validator->validated();
        $folderId = $validated['folder_id'] ?? null;
        if ($folderId !== null) {
            $folder = MediaFolder::find($folderId);
            if (! $folder || ! $this->canManageFolder($request->user(), $folder)) {
                return $this->errorResponse(api_message('folder_not_found'), 404);
            }
        }

        try {
            $media = $this->mediaService->upload($request->file('file'), [
                'title' => $request->title,
                'alt_text' => $request->alt_text,
                'caption' => $request->caption,
                'description' => $request->description,
                'folder_id' => $folderId,
                'uploaded_by' => auth()->id()
            ]);

            return $this->successResponse($media, api_message('media_uploaded_successfully'), 201);
        } catch (\InvalidArgumentException $e) {
            return $this->errorResponse($e->getMessage(), 422, ['file' => [$e->getMessage()]]);
        } catch (\Exception $e) {
            report($e);
            return $this->errorResponse(api_message('upload_failed'), 500);
        }
    }

    /**
     * Update media details
     */
    public function update(Request $request, $id)
    {
        $media = Media::findOrFail($id);
        if (! $this->canManageMedia($request->user(), $media)) {
            return $this->errorResponse(api_message('media_not_found'), 404);
        }

        $validator = Validator::make($request->all(), [
            'title' => 'nullable|string|max:255',
            'alt_text' => 'nullable|string',
            'caption' => 'nullable|string',
            'description' => 'nullable|string',
            'folder_id' => 'nullable|exists:media_folders,id'
        ]);

        if ($validator->fails()) {
            return $this->errorResponse(api_message('validation_failed'), 422, $validator->errors());
        }

        $validated = $validator->validated();
        if (array_key_exists('folder_id', $validated) && $validated['folder_id'] !== null) {
            $folder = MediaFolder::find($validated['folder_id']);
            if (! $folder || ! $this->canManageFolder($request->user(), $folder)) {
                return $this->errorResponse(api_message('folder_not_found'), 404);
            }
        }

        $media->update($validated);

        return $this->successResponse($media, api_message('media_updated_successfully'));
    }

    /**
     * Delete media
     */
    public function destroy($id)
    {
        $media = Media::findOrFail($id);
        if (! $this->canManageMedia(request()->user(), $media)) {
            return $this->errorResponse(api_message('media_not_found'), 404);
        }
        
        try {
            $this->mediaService->deleteMedia($media);
            return $this->successResponse(null, api_message('media_deleted_successfully'));
        } catch (\Exception $e) {
            report($e);
            return $this->errorResponse(api_message('delete_failed'), 500);
        }
    }

    /**
     * Bulk delete
     */
    public function bulkDelete(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'ids' => 'required|array|min:1|max:100',
            'ids.*' => 'integer|distinct|exists:media,id',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse(api_message('validation_failed'), 422, $validator->errors());
        }

        $media = Media::whereIn('id', $validator->validated()['ids'])->get();
        if ($media->contains(fn (Media $item) => ! $this->canManageMedia($request->user(), $item))) {
            return $this->errorResponse(api_message('media_not_found'), 404);
        }

        $deleted = $this->mediaService->bulkDelete($media->pluck('id')->all());
        
        return $this->successResponse(['deleted' => $deleted], api_message('media_files_deleted_count', ['count' => $deleted]));
    }

    /**
     * Move media to folder
     */
    public function moveToFolder(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'media_ids' => 'required|array|min:1|max:100',
            'media_ids.*' => 'integer|distinct|exists:media,id',
            'folder_id' => 'nullable|exists:media_folders,id',
        ]);

        if ($validator->fails()) {
            return $this->errorResponse(api_message('validation_failed'), 422, $validator->errors());
        }

        $validated = $validator->validated();
        $media = Media::whereIn('id', $validated['media_ids'])->get();
        if ($media->count() !== count($validated['media_ids'])
            || $media->contains(fn (Media $item) => ! $this->canManageMedia($request->user(), $item))) {
            return $this->errorResponse(api_message('media_not_found'), 404);
        }

        $folderId = $validated['folder_id'] ?? null;
        if ($folderId !== null) {
            $folder = MediaFolder::find($folderId);
            if (! $folder || ! $this->canManageFolder($request->user(), $folder)) {
                return $this->errorResponse(api_message('folder_not_found'), 404);
            }
        }

        $moved = $this->mediaService->moveManyToFolder($media, $folderId);

        return $this->successResponse(['moved' => $moved], api_message('media_files_moved_count', ['count' => $moved]));
    }

    /**
     * Get media folders
     */
    public function getFolders(Request $request)
    {
        $query = $this->scopedFolderQuery($request->user())->withCount('media');

        if ($request->filled('parent_id')) {
            if ($request->parent_id === 'null') {
                $query->rootFolders();
            } else {
                $query->where('parent_id', $request->parent_id);
            }
        }

        $folders = $query->orderBy('order')->get();

        return $this->successResponse($folders, api_message('folders_retrieved_successfully'));
    }

    /**
     * Create folder
     */
    public function createFolder(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'parent_id' => 'nullable|exists:media_folders,id',
            'description' => 'nullable|string'
        ]);

        if ($validator->fails()) {
            return $this->errorResponse(api_message('validation_failed'), 422, $validator->errors());
        }

        $parentId = $validator->validated()['parent_id'] ?? null;
        if ($parentId !== null) {
            $parent = MediaFolder::find($parentId);
            if (! $parent || ! $this->canManageFolder($request->user(), $parent)) {
                return $this->errorResponse(api_message('folder_not_found'), 404);
            }
        }

        $folder = $this->mediaService->createFolder(array_merge($request->all(), [
            'created_by' => $request->user()->id,
        ]));

        return $this->successResponse($folder, api_message('folder_created_successfully'), 201);
    }

    /**
     * Update folder
     */
    public function updateFolder(Request $request, $id)
    {
        $folder = MediaFolder::findOrFail($id);
        if (! $this->canManageFolder($request->user(), $folder)) {
            return $this->errorResponse(api_message('folder_not_found'), 404);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'string|max:255',
            'description' => 'nullable|string'
        ]);

        if ($validator->fails()) {
            return $this->errorResponse(api_message('validation_failed'), 422, $validator->errors());
        }

        $folder->update($request->only(['name', 'description']));

        return $this->successResponse($folder, api_message('folder_updated_successfully'));
    }

    /**
     * Delete folder
     */
    public function deleteFolder($id)
    {
        $folder = MediaFolder::findOrFail($id);
        if (! $this->canManageFolder(request()->user(), $folder)) {
            return $this->errorResponse(api_message('folder_not_found'), 404);
        }

        // Check if folder has media
        if ($folder->media_count > 0) {
            return $this->errorResponse(api_message('cannot_delete_folder_with_media_files_please_move_or_delete_them_first'), 400);
        }

        $folder->delete();

        return $this->successResponse(null, api_message('folder_deleted_successfully'));
    }

    /**
     * Get media statistics
     */
    public function statistics(Request $request)
    {
        $query = $this->scopedMediaQuery($request->user());
        $stats = [
            'total_media' => (clone $query)->count(),
            'total_size' => (clone $query)->sum('file_size'),
            'by_type' => (clone $query)->selectRaw('type, COUNT(*) as count, SUM(file_size) as total_size')
                ->groupBy('type')
                ->get(),
            'recent_uploads' => (clone $query)->recentlyUploaded()->limit(5)->get(),
            'most_used' => (clone $query)->orderBy('usage_count', 'desc')->limit(5)->get(),
        ];

        return $this->successResponse($stats, api_message('statistics_retrieved_successfully'));
    }

    private function scopedMediaQuery($user)
    {
        $query = Media::query();
        if (\App\Support\RoleHelper::isAdmin($user)) {
            return $query;
        }
        if (\App\Support\RoleHelper::isTeacher($user)) {
            return $query->where('uploaded_by', $user->id);
        }

        return $query->whereRaw('1 = 0');
    }

    private function scopedFolderQuery($user)
    {
        $query = MediaFolder::query();
        if (\App\Support\RoleHelper::isAdmin($user)) {
            return $query;
        }
        if (\App\Support\RoleHelper::isTeacher($user)) {
            return $query->where('created_by', $user->id);
        }

        return $query->whereRaw('1 = 0');
    }

    private function canManageMedia($user, Media $media): bool
    {
        if (\App\Support\RoleHelper::isAdmin($user)) {
            return true;
        }

        return \App\Support\RoleHelper::isTeacher($user) && (int) $media->uploaded_by === (int) $user->id;
    }

    private function canManageFolder($user, MediaFolder $folder): bool
    {
        if (\App\Support\RoleHelper::isAdmin($user)) {
            return true;
        }

        return \App\Support\RoleHelper::isTeacher($user) && (int) $folder->created_by === (int) $user->id;
    }
}

