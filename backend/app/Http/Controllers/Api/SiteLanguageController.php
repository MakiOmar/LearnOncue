<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Middleware\SetValidationLocale;
use App\Models\SiteLanguage;
use App\Support\RoleHelper;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SiteLanguageController extends Controller
{
    use ApiResponse;

    /**
     * Display a listing of active languages.
     */
    public function index(Request $request)
    {
        $languages = $request->boolean('all') && RoleHelper::isAdmin($request->user('sanctum'))
            ? SiteLanguage::withCount('courses')->ordered()->get()
            : SiteLanguage::getActive();
        
        return $this->successResponse($languages, 'Languages retrieved successfully');
    }

    /**
     * Get the default language.
     */
    public function default()
    {
        $defaultLanguage = SiteLanguage::getDefault();
        
        if (!$defaultLanguage) {
            return $this->errorResponse('No default language found', 404);
        }
        
        return $this->successResponse($defaultLanguage, 'Default language retrieved successfully');
    }

    /**
     * Get RTL languages.
     */
    public function rtl()
    {
        $rtlLanguages = SiteLanguage::getRtlLanguages();
        
        return $this->successResponse($rtlLanguages, 'RTL languages retrieved successfully');
    }

    /**
     * Get LTR languages.
     */
    public function ltr()
    {
        $ltrLanguages = SiteLanguage::getLtrLanguages();
        
        return $this->successResponse($ltrLanguages, 'LTR languages retrieved successfully');
    }

    /**
     * Display the specified language.
     */
    public function show($code)
    {
        $language = SiteLanguage::where('code', $code)->first();
        
        if (!$language) {
            return $this->errorResponse('Language not found', 404);
        }
        
        return $this->successResponse($language, 'Language retrieved successfully');
    }

    /**
     * Store a newly created language (Admin only).
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => 'required|string|max:5|unique:site_languages,code',
            'name' => 'required|string|max:255',
            'native_name' => 'required|string|max:255',
            'flag' => 'nullable|string|max:10',
            'is_rtl' => 'boolean',
            'is_active' => 'boolean',
            'is_default' => 'boolean',
            'sort_order' => 'integer|min:0',
        ]);

        $language = DB::transaction(function () use ($validated) {
            if ($validated['is_default'] ?? false) {
                SiteLanguage::where('is_default', true)->update(['is_default' => false]);
                $validated['is_active'] = true;
            }

            return SiteLanguage::create($validated);
        });

        return $this->createdResponse($language, 'Language created successfully');
    }

    /**
     * Update the specified language (Admin only).
     */
    public function update(Request $request, SiteLanguage $siteLanguage)
    {
        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'native_name' => 'sometimes|required|string|max:255',
            'flag' => 'nullable|string|max:10',
            'is_rtl' => 'boolean',
            'is_active' => 'boolean',
            'is_default' => 'boolean',
            'sort_order' => 'integer|min:0',
        ]);

        if ($siteLanguage->is_default && (array_key_exists('is_default', $validated) && ! $validated['is_default'] || array_key_exists('is_active', $validated) && ! $validated['is_active'])) {
            throw ValidationException::withMessages(['is_default' => SetValidationLocale::message('default_language_locked')]);
        }

        DB::transaction(function () use ($validated, $siteLanguage) {
            if ($validated['is_default'] ?? false) {
                SiteLanguage::where('is_default', true)->where('id', '!=', $siteLanguage->id)->update(['is_default' => false]);
                $validated['is_active'] = true;
            }

            $siteLanguage->update($validated);
        });

        return $this->successResponse($siteLanguage, 'Language updated successfully');
    }

    /**
     * Remove the specified language (Admin only).
     */
    public function destroy(SiteLanguage $siteLanguage)
    {
        if ($siteLanguage->is_default) {
            throw ValidationException::withMessages(['is_default' => SetValidationLocale::message('default_language_locked')]);
        }

        // Check if language is in use
        if ($siteLanguage->courses()->count() > 0) {
            return $this->errorResponse('Cannot delete language that is in use by courses', 422);
        }

        // Don't allow deleting the last language
        if (SiteLanguage::count() <= 1) {
            return $this->errorResponse('Cannot delete the last language', 422);
        }

        $siteLanguage->delete();

        return $this->noContentResponse();
    }
}