<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\HomepageSection;
use App\Services\Homepage\HomepageSectionAdminService;
use App\Support\Homepage\SectionTypeRegistry;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminHomepageSectionController extends Controller
{
    use ApiResponse;

    public function __construct(private HomepageSectionAdminService $sections)
    {
    }

    public function index()
    {
        return $this->successResponse([
            'sections' => $this->sections->index(),
            'addable_types' => $this->sections->addableTypes(),
            'registry' => SectionTypeRegistry::all(),
        ], api_message('homepage_sections_retrieved_successfully'));
    }

    public function show(HomepageSection $homepageSection)
    {
        return $this->successResponse($this->sections->show($homepageSection), api_message('homepage_section_retrieved_successfully'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'type' => ['required', Rule::in(array_keys(SectionTypeRegistry::all()))],
            'key' => 'sometimes|string|max:120',
            'sort_order' => 'sometimes|integer|min:0',
            'config' => 'sometimes|array',
        ]);

        $section = $this->sections->create($validated['type'], $validated);

        return $this->successResponse(
            $this->sections->show($section), api_message('homepage_section_created_successfully'),
            201,
        );
    }

    public function update(Request $request, HomepageSection $homepageSection)
    {
        $validated = $request->validate([
            'sort_order' => 'sometimes|integer|min:0',
            'is_visible' => 'sometimes|boolean',
            'config' => 'sometimes|array',
        ]);

        $section = $this->sections->update($homepageSection, $validated);

        return $this->successResponse($this->sections->show($section), api_message('homepage_section_updated_successfully'));
    }

    public function reorder(Request $request)
    {
        $validated = $request->validate([
            'order' => 'required|array',
            'order.*.id' => 'required|integer',
            'order.*.sort_order' => 'required|integer|min:0',
        ]);

        $this->sections->reorder($validated['order']);

        return $this->successResponse(null, api_message('homepage_sections_reordered_successfully'));
    }

    public function saveLocale(Request $request, HomepageSection $homepageSection)
    {
        $validated = $request->validate([
            'locale' => 'required|string|max:5',
            'fields' => 'required|array',
            'items' => 'sometimes|array',
        ]);

        $this->sections->saveLocale(
            $homepageSection,
            $validated['locale'],
            $validated['fields'],
            $validated['items'] ?? null,
        );

        return $this->successResponse($this->sections->show($homepageSection->fresh()), api_message('homepage_section_saved_successfully'));
    }
}