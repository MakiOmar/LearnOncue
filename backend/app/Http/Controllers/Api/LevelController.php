<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Level;
use App\Models\EducationalStage;
use App\Traits\ApiResponse;
use App\Http\Middleware\SetValidationLocale;
use App\Services\TranslationWriteService;
use App\Support\NestedTranslations;
use App\Support\Pagination;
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
        $levels = $query->ordered()->limit(Pagination::catalogCap())->get();
        TranslationApiHelper::presentLevels($levels, $request);
        TranslationApiHelper::presentNestedLoaded($levels, $request);

        return $this->successResponse($levels, api_message('levels_retrieved_successfully'));
    }

    /**
     * Store a newly created level.
     */
    public function store(Request $request)
    {
        $validated = $request->validate(array_merge([
            'name' => 'prohibited',
            'name_ar' => 'prohibited',
            'name_en' => 'prohibited',
            'educational_stage_id' => 'required|exists:educational_stages,id',
            'level_number' => 'required|integer|min:1',
            'sort_order' => 'integer|min:0',
            'is_active' => 'boolean',
        ], app(TranslationWriteService::class)->nestedTranslationRules(['name'], 255, true, ['name'])));
        $translations = NestedTranslations::pull($validated);
        $validated['name'] = NestedTranslations::defaultText($translations, 'name');

        // Check if level number already exists for this educational stage
        $existing = Level::where('educational_stage_id', $validated['educational_stage_id'])
            ->where('level_number', $validated['level_number'])
            ->first();

        if ($existing) {
            throw ValidationException::withMessages(['level_number' => SetValidationLocale::message('level_number_taken')]);
        }

        $level = Level::create($validated);
        app(TranslationWriteService::class)->syncLevel($level, $translations);

        return $this->successResponse(
            $level->load('educationalStage'), api_message('level_created_successfully'),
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
        TranslationApiHelper::presentNestedLoaded($level, $request);

        return $this->successResponse(
            $level, api_message('level_retrieved_successfully')
        );
    }

    /**
     * Update the specified level.
     */
    public function update(Request $request, Level $level)
    {
        $validated = $request->validate(array_merge([
            'name' => 'prohibited',
            'name_ar' => 'prohibited',
            'name_en' => 'prohibited',
            'educational_stage_id' => 'sometimes|required|exists:educational_stages,id',
            'level_number' => 'sometimes|required|integer|min:1',
            'sort_order' => 'integer|min:0',
            'is_active' => 'boolean',
        ], app(TranslationWriteService::class)->nestedTranslationRules(['name'], 255)));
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
        app(TranslationWriteService::class)->syncLevel($level, $translations);

        return $this->successResponse(
            $level->load('educationalStage'), api_message('level_updated_successfully')
        );
    }

    /**
     * Remove the specified level.
     */
    public function destroy(Level $level)
    {
        // Check if level has associated subjects or courses
        if ($level->subjects()->count() > 0 || $level->courses()->count() > 0) {
            return $this->errorResponse(api_message('cannot_delete_level_with_associated_subjects_or_courses'), 422);
        }

        $level->delete();

        return $this->successResponse(null, api_message('level_deleted_successfully'));
    }

    /**
     * Get levels by educational stage.
     */
    public function byStage($stageId)
    {
        $levelsQuery = Level::where('educational_stage_id', $stageId)
            ->with(['educationalStage'])
            ->ordered();
        \App\Support\LocaleListing::constrainReference($levelsQuery);
        $levels = $levelsQuery->limit(Pagination::catalogCap())->get();
        TranslationApiHelper::presentLevels($levels, request());
        TranslationApiHelper::presentNestedLoaded($levels, request());

        return $this->successResponse($levels, api_message('levels_retrieved_successfully'));
    }

    /**
     * Get levels by level number.
     */
    public function byNumber($number)
    {
        $levelsQuery = Level::where('level_number', $number)
            ->with(['educationalStage'])
            ->ordered();
        \App\Support\LocaleListing::constrainReference($levelsQuery);
        $levels = $levelsQuery->limit(Pagination::catalogCap())->get();
        TranslationApiHelper::presentLevels($levels, request());
        TranslationApiHelper::presentNestedLoaded($levels, request());

        return $this->successResponse($levels, api_message('levels_retrieved_successfully'));
    }

    /**
     * Delete multiple levels.
     */
    public function deleteMultiple(Request $request)
    {
        $validated = $request->validate([
            'ids' => 'required|array|min:1|max:500',
            'ids.*' => 'integer|distinct|exists:levels,id',
        ]);

        // Check if any level has associated data
        $levelsWithData = Level::whereIn('id', $validated['ids'])
            ->where(function ($query) {
                $query->whereHas('subjects')
                    ->orWhereHas('courses');
            })
            ->count();

        if ($levelsWithData > 0) {
            return $this->errorResponse(api_message('cannot_delete_levels_with_associated_subjects_or_courses'), 422);
        }

        $deletedCount = Level::whereIn('id', $validated['ids'])->delete();

        return $this->successResponse(
            ['deleted_count' => $deletedCount],
            api_message('levels_deleted_count', ['count' => $deletedCount])
        );
    }
}
