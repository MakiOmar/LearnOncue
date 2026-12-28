<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Level;
use App\Models\EducationalStage;
use App\Traits\ApiResponse;
use App\Http\Middleware\SetValidationLocale;
use App\Services\TranslationWriteService;
use App\Support\BilingualName;
use App\Support\NestedTranslations;
use App\Support\TranslationApiHelper;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LevelController extends Controller
{
    use ApiResponse;

    /**
     * Display a listing of levels.
     */
    public function index(Request $request)
    {
        $query = Level::with(['educationalStage']);

        // Filter by educational stage
        if ($request->has('educational_stage_id')) {
            $query->where('educational_stage_id', $request->educational_stage_id);
        }

        // Filter by active status
        if ($request->has('is_active')) {
            $query->where('is_active', $request->boolean('is_active'));
        }

        // Filter by level number
        if ($request->has('level_number')) {
            $query->where('level_number', $request->level_number);
        }

        \App\Support\LocaleListing::constrainReference($query);
        $levels = $query->ordered()->get();
        TranslationApiHelper::presentLevels($levels, $request);

        return $this->successResponse($levels, 'Levels retrieved successfully');
    }

    /**
     * Store a newly created level.
     */
    public function store(Request $request)
    {
        BilingualName::fill($request);
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'name_ar' => 'nullable|string|max:255',
            'name_en' => 'nullable|string|max:255',
            'educational_stage_id' => 'required|exists:educational_stages,id',
            'level_number' => 'required|integer|min:1',
            'sort_order' => 'integer|min:0',
            'is_active' => 'boolean',
        ], app(TranslationWriteService::class)->nestedTranslationRules(['name'], 255));
        $translations = NestedTranslations::pull($validated);

        // Check if level number already exists for this educational stage
        $existing = Level::where('educational_stage_id', $validated['educational_stage_id'])
            ->where('level_number', $validated['level_number'])
            ->first();

        if ($existing) {
            throw ValidationException::withMessages(['level_number' => SetValidationLocale::message('level_number_taken')]);
        }

        $level = Level::create($validated);
        app(TranslationWriteService::class)->syncLevel($level, $validated, $translations);

        return $this->successResponse(
            $level->load('educationalStage'),
            'Level created successfully',
            201
        );
    }

    /**
     * Display the specified level.
     */
    public function show(Request $request, Level $level)
    {
        $level->load('educationalStage');
        TranslationApiHelper::presentLevels(collect([$level]), $request);

        return $this->successResponse(
            $level,
            'Level retrieved successfully'
        );
    }

    /**
     * Update the specified level.
     */
    public function update(Request $request, Level $level)
    {
        BilingualName::fill($request);
        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'name_ar' => 'nullable|string|max:255',
            'name_en' => 'nullable|string|max:255',
            'educational_stage_id' => 'sometimes|required|exists:educational_stages,id',
            'level_number' => 'sometimes|required|integer|min:1',
            'sort_order' => 'integer|min:0',
            'is_active' => 'boolean',
        ], app(TranslationWriteService::class)->nestedTranslationRules(['name'], 255));
        $translations = NestedTranslations::pull($validated);

        // Check if level number already exists for this educational stage (excluding current record)
        if (isset($validated['level_number']) || isset($validated['educational_stage_id'])) {
            $existing = Level::where('id', '!=', $level->id)
                ->where('educational_stage_id', $validated['educational_stage_id'] ?? $level->educational_stage_id)
                ->where('level_number', $validated['level_number'] ?? $level->level_number)
                ->first();

            if ($existing) {
                throw ValidationException::withMessages(['level_number' => SetValidationLocale::message('level_number_taken')]);
            }
        }

        $level->update($validated);
        app(TranslationWriteService::class)->syncLevel($level, $validated, $translations);

        return $this->successResponse(
            $level->load('educationalStage'),
            'Level updated successfully'
        );
    }

    /**
     * Remove the specified level.
     */
    public function destroy(Level $level)
    {
        // Check if level has associated subjects or courses
        if ($level->subjects()->count() > 0 || $level->courses()->count() > 0) {
            return $this->errorResponse('Cannot delete level with associated subjects or courses', 422);
        }

        $level->delete();

        return $this->successResponse(null, 'Level deleted successfully');
    }

    /**
     * Get levels by educational stage.
     */
    public function byStage($stageId)
    {
        $levels = Level::where('educational_stage_id', $stageId)
            ->with(['educationalStage'])
            ->ordered()
            ->get();

        return $this->successResponse($levels, 'Levels retrieved successfully');
    }

    /**
     * Get levels by level number.
     */
    public function byNumber($number)
    {
        $levels = Level::where('level_number', $number)
            ->with(['educationalStage'])
            ->ordered()
            ->get();

        return $this->successResponse($levels, 'Levels retrieved successfully');
    }

    /**
     * Delete multiple levels.
     */
    public function deleteMultiple(Request $request)
    {
        $validated = $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:levels,id'
        ]);

        // Check if any level has associated data
        $levelsWithData = Level::whereIn('id', $validated['ids'])
            ->where(function ($query) {
                $query->whereHas('subjects')
                    ->orWhereHas('courses');
            })
            ->count();

        if ($levelsWithData > 0) {
            return $this->errorResponse('Cannot delete levels with associated subjects or courses', 422);
        }

        $deletedCount = Level::whereIn('id', $validated['ids'])->delete();

        return $this->successResponse(
            ['deleted_count' => $deletedCount],
            "Successfully deleted {$deletedCount} levels"
        );
    }
}
