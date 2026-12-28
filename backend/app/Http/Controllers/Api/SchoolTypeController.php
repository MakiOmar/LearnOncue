<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SchoolType;
use App\Support\BilingualName;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class SchoolTypeController extends Controller
{
    /**
     * Display a listing of school types.
     */
    public function index(): JsonResponse
    {
        try {
            $schoolTypeQuery = SchoolType::query();
            \App\Support\LocaleListing::constrainBilingualNames($schoolTypeQuery);
            $schoolTypes = $schoolTypeQuery->orderByRaw('COALESCE(sort_order, 999999) ASC')
                                   ->orderBy('name_en', 'asc')
                                   ->get();
            
            return response()->json([
                'success' => true,
                'message' => 'School types retrieved successfully',
                'data' => $schoolTypes
            ]);
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Error retrieving school types'
            ], 500);
        }
    }

    /**
     * Store a newly created school type.
     */
    public function store(Request $request): JsonResponse
    {
        BilingualName::fill($request);
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'name_ar' => 'nullable|string|max:255',
            'name_en' => 'nullable|string|max:255',
            'category' => 'nullable|string|max:255',
            'teaching_language' => 'nullable|string|max:255',
            'description_ar' => 'nullable|string',
            'description_en' => 'nullable|string',
            'is_active' => 'boolean',
            'sort_order' => 'nullable|integer|min:0'
        ]);

        if (array_key_exists('sort_order', $validated) && $validated['sort_order'] === null) {
            $validated['sort_order'] = 0;
        }

        try {
            $schoolType = SchoolType::create($validated);

            return response()->json([
                'success' => true,
                'message' => 'School type created successfully',
                'data' => $schoolType
            ], 201);
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Error creating school type'
            ], 500);
        }
    }

    /**
     * Display the specified school type.
     */
    public function show(SchoolType $schoolType): JsonResponse
    {
        try {
            return response()->json([
                'success' => true,
                'message' => 'School type retrieved successfully',
                'data' => $schoolType
            ]);
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Error retrieving school type'
            ], 500);
        }
    }

    /**
     * Update the specified school type.
     */
    public function update(Request $request, SchoolType $schoolType): JsonResponse
    {
        BilingualName::fill($request);
        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'name_ar' => 'nullable|string|max:255',
            'name_en' => 'nullable|string|max:255',
            'category' => 'nullable|string|max:255',
            'teaching_language' => 'nullable|string|max:255',
            'description_ar' => 'nullable|string',
            'description_en' => 'nullable|string',
            'is_active' => 'boolean',
            'sort_order' => 'nullable|integer|min:0'
        ]);

        if (array_key_exists('sort_order', $validated) && $validated['sort_order'] === null) {
            $validated['sort_order'] = 0;
        }

        try {
            $schoolType->update($validated);

            return response()->json([
                'success' => true,
                'message' => 'School type updated successfully',
                'data' => $schoolType
            ]);
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Error updating school type'
            ], 500);
        }
    }

    /**
     * Remove the specified school type.
     */
    public function destroy(SchoolType $schoolType): JsonResponse
    {
        try {
            // Check if school type has associated educational stages
            if ($schoolType->educationalStages()->exists()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot delete school type with associated educational stages'
                ], 400);
            }

            $schoolType->delete();

            return response()->json([
                'success' => true,
                'message' => 'School type deleted successfully'
            ]);
        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'success' => false,
                'message' => 'Error deleting school type'
            ], 500);
        }
    }
} 