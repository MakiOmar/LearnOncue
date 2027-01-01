<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveHomepageSectionLocaleRequest;
use App\Http\Requests\StoreHomepageSectionRequest;
use App\Http\Requests\UpdateHomepageSectionRequest;
use App\Models\HomepageSection;
use App\Services\Homepage\HomepageSectionAdminService;
use App\Support\Homepage\SectionTypeRegistry;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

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

    public function store(StoreHomepageSectionRequest $request)
    {
        $validated = $request->validated();

        $section = $this->sections->create($validated['type'], $validated);

        return $this->successResponse(
            $this->sections->show($section), api_message('homepage_section_created_successfully'),
            201,
        );
    }

    public function update(UpdateHomepageSectionRequest $request, HomepageSection $homepageSection)
    {
        $validated = $request->validated();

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

    public function saveLocale(SaveHomepageSectionLocaleRequest $request, HomepageSection $homepageSection)
    {
        $validated = $request->validated();

        $this->sections->saveLocale(
            $homepageSection,
            $validated['locale'],
            $validated['fields'],
            $validated['items'] ?? null,
        );

        return $this->successResponse($this->sections->show($homepageSection->fresh()), api_message('homepage_section_saved_successfully'));
    }
}