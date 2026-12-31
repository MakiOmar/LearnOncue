<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EducationalStage;
use App\Models\Subject;
use App\Traits\ApiResponse;
use App\Services\TranslationWriteService;
use App\Support\NestedTranslations;
use App\Support\Pagination;
use App\Support\TranslationApiHelper;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EducationalStageController extends Controller
{
    use ApiResponse;

    /**
     * Display a listing of educational stages.
     */
    public function index(Request $request)
    {
        $stageQuery = EducationalStage::query();
        \App\Support\LocaleListing::constrainReference($stageQuery);
        $stages = $stageQuery->with(['schoolTypes', 'semesters', 'subjects'])
            ->addSelect(['subjects_count' => Subject::countForStageSubquery()])
            ->withCount(['userEducationalStages as students_count' => function($query) {
                $query->whereHas('user', function($q) {
                    $q->whereIn('role', ['student', 'school_student']);
                });
            }])
            ->limit(Pagination::catalogCap())
            ->get();
        TranslationApiHelper::presentEducationalStages($stages, $request);
        TranslationApiHelper::presentNestedLoaded($stages, $request);

        return $this->successResponse($stages, api_message('educational_stages_retrieved_successfully'));
    }

    /**
     * Store a newly created educational stage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate(array_merge([
            'name' => 'prohibited',
            'name_ar' => 'prohibited',
            'name_en' => 'prohibited',
            'description' => 'prohibited',
            'description_ar' => 'prohibited',
            'school_type_ids' => 'nullable|array',
            'school_type_ids.*' => 'exists:school_types,id',
            'required_school_types' => 'nullable|array',
            'required_school_types.*' => 'exists:school_types,id',
            'order' => 'required|integer|min:1',
            'is_active' => 'boolean',
            'image_url' => 'nullable|url:http,https|max:500',
        ], app(TranslationWriteService::class)->nestedTranslationRules(['name', 'description'], 65535, true, ['name'])));

        $translations = NestedTranslations::pull($validated);
        $validated['sort_order'] = $validated['order'];
        $validated['name'] = NestedTranslations::defaultText($translations, 'name');
        if (array_key_exists('image_url', $validated) && $validated['image_url'] === '') {
            $validated['image_url'] = null;
        }

        $stage = EducationalStage::create($validated);
        app(TranslationWriteService::class)->syncEducationalStage($stage, $translations);

        // Attach school types if provided, otherwise attach all school types by default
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
            
            $stage->schoolTypes()->attach($schoolTypeData);
        } else {
            // By default, attach all school types
            $allSchoolTypes = \App\Models\SchoolType::all();
            $schoolTypeData = [];
            foreach ($allSchoolTypes as $index => $schoolType) {
                $schoolTypeData[$schoolType->id] = [
                    'is_required' => false,
                    'sort_order' => $index,
                    'created_at' => now(),
                    'updated_at' => now()
                ];
            }
            $stage->schoolTypes()->attach($schoolTypeData);
        }

        return $this->successResponse($stage->load('schoolTypes'), api_message('educational_stage_created_successfully'), 201);
    }

    /**
     * Display the specified educational stage.
     */
    public function show(Request $request, EducationalStage $educationalStage)
    {
        $educationalStage->load(['schoolTypes', 'semesters', 'subjects']);
        TranslationApiHelper::presentEducationalStages(collect([$educationalStage]), $request);
        TranslationApiHelper::presentNestedLoaded($educationalStage, $request);

        return $this->successResponse(
            $educationalStage, api_message('educational_stage_retrieved_successfully')
        );
    }

    /**
     * Update the specified educational stage.
     */
    public function update(Request $request, EducationalStage $educationalStage)
    {
        $validated = $request->validate(array_merge([
            'name' => 'prohibited',
            'name_ar' => 'prohibited',
            'name_en' => 'prohibited',
            'description' => 'prohibited',
            'description_ar' => 'prohibited',
            'school_type_ids' => 'nullable|array',
            'school_type_ids.*' => 'exists:school_types,id',
            'required_school_types' => 'nullable|array',
            'required_school_types.*' => 'exists:school_types,id',
            'order' => 'sometimes|required|integer|min:1',
            'is_active' => 'boolean',
            'image_url' => 'nullable|url:http,https|max:500',
        ], app(TranslationWriteService::class)->nestedTranslationRules(['name', 'description'], 65535)));

        $translations = NestedTranslations::pull($validated);

        if (isset($validated['order'])) {
            $validated['sort_order'] = $validated['order'];
        }
        if (array_key_exists('image_url', $validated) && $validated['image_url'] === '') {
            $validated['image_url'] = null;
        }

        $educationalStage->update($validated);
        app(TranslationWriteService::class)->syncEducationalStage($educationalStage, $translations);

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
            
            $educationalStage->schoolTypes()->sync($schoolTypeData);
        }

        return $this->successResponse(
            $educationalStage->load('schoolTypes'), api_message('educational_stage_updated_successfully')
        );
    }

    /**
     * Remove the specified educational stage.
     */
    public function destroy(EducationalStage $educationalStage)
    {
        try {
            // Start a database transaction to ensure data consistency
            \DB::beginTransaction();

            $stageName = $educationalStage->name;
            $deletedCounts = [];

            // 1. Delete related content first (as it may reference subjects)
            $contentCount = $educationalStage->content()->count();
            if ($contentCount > 0) {
                $educationalStage->content()->delete();
                $deletedCounts[] = api_message('educational_stage_deleted_content_items', ['count' => $contentCount]);
            }

            // 2. Delete related subjects (and their associated data)
            $subjectsCount = $educationalStage->subjects()->count();
            if ($subjectsCount > 0) {
                // Delete subjects (this will cascade to related data if foreign key constraints are set up)
                $educationalStage->subjects()->delete();
                $deletedCounts[] = api_message('educational_stage_deleted_subjects', ['count' => $subjectsCount]);
            }

            // 3. Delete user educational stage associations
            $userStageCount = $educationalStage->userEducationalStages()->count();
            if ($userStageCount > 0) {
                $educationalStage->userEducationalStages()->delete();
                $deletedCounts[] = api_message('educational_stage_deleted_user_stage_associations', ['count' => $userStageCount]);
            }

            // 4. Delete educational paths
            $pathsCount = $educationalStage->educationalPaths()->count();
            if ($pathsCount > 0) {
                $educationalStage->educationalPaths()->delete();
                $deletedCounts[] = api_message('educational_stage_deleted_paths', ['count' => $pathsCount]);
            }

            // 5. Delete semesters
            $semestersCount = $educationalStage->semesters()->count();
            if ($semestersCount > 0) {
                $educationalStage->semesters()->delete();
                $deletedCounts[] = api_message('educational_stage_deleted_semesters', ['count' => $semestersCount]);
            }

            // 6. Update users that reference this stage (set to null)
            $usersCount = $educationalStage->users()->count();
            if ($usersCount > 0) {
                $educationalStage->users()->update(['educational_stage_id' => null]);
                $deletedCounts[] = api_message('educational_stage_deleted_updated_users', ['count' => $usersCount]);
            }

            // 7. Finally, delete the educational stage itself
            $educationalStage->delete();

            // Commit the transaction
            \DB::commit();

            // Prepare success message
            $message = api_message('educational_stage_named_deleted_successfully', ['name' => $stageName]);
            if (!empty($deletedCounts)) {
                $message .= ' '.api_message('educational_stage_also_deleted', ['items' => implode(', ', $deletedCounts)]);
            }

            return $this->successResponse(
                [
                    'deleted_stage' => $stageName,
                    'deleted_related_data' => $deletedCounts
                ],
                $message
            );

        } catch (\Exception $e) {
            // Rollback the transaction on any error
            \DB::rollBack();
            report($e);
            
            return $this->errorResponse(
                api_message('failed_to_delete_educational_stage'),
                500
            );
        }
    }

    /**
     * Get stages by school type.
     */
    public function bySchoolType($schoolTypeId)
    {
        $stageQuery = EducationalStage::whereHas('schoolTypes', function($query) use ($schoolTypeId) {
                $query->where('school_types.id', $schoolTypeId);
            })
            ->with(['schoolTypes', 'semesters', 'subjects'])
            ->addSelect(['subjects_count' => Subject::countForStageSubquery()])
            ->withCount(['userEducationalStages as students_count' => function($query) {
                $query->whereHas('user', function($q) {
                    $q->whereIn('role', ['student', 'school_student']);
                });
            }])
            ->orderBy('sort_order');
        \App\Support\LocaleListing::constrainReference($stageQuery);
        $stages = $stageQuery->limit(Pagination::catalogCap())->get();
        TranslationApiHelper::presentEducationalStages($stages, request());

        return $this->successResponse($stages, api_message('educational_stages_retrieved_successfully'));
    }
} 