<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LayoutRegion;
use App\Models\LayoutVariant;
use App\Services\LayoutVariantAdminService;
use App\Support\SitePageRegistry;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminLayoutVariantController extends Controller
{
    use ApiResponse;

    public function __construct(private LayoutVariantAdminService $variants)
    {
    }

    public function index()
    {
        return $this->successResponse($this->variants->regionsWithVariants(), api_message('layout_regions_retrieved_successfully'));
    }

    public function show(LayoutVariant $layoutVariant)
    {
        return $this->successResponse($this->variants->variantDetail($layoutVariant), api_message('layout_variant_retrieved_successfully'));
    }

    public function store(Request $request, LayoutRegion $layoutRegion)
    {
        $data = $this->validateVariant($request, $layoutRegion);

        $variant = $this->variants->createVariant($layoutRegion, $data);

        return $this->successResponse(
            $this->variants->variantDetail($variant), api_message('layout_variant_created_successfully'),
            201,
        );
    }

    public function update(Request $request, LayoutVariant $layoutVariant)
    {
        $data = $this->validateVariant($request, $layoutVariant->region, $layoutVariant);

        $variant = $this->variants->updateVariant($layoutVariant, $data);

        return $this->successResponse($this->variants->variantDetail($variant), api_message('layout_variant_updated_successfully'));
    }

    public function activate(LayoutVariant $layoutVariant)
    {
        $this->variants->activate($layoutVariant);

        return $this->successResponse($this->variants->variantDetail($layoutVariant->fresh()), api_message('layout_variant_activated_successfully'));
    }

    public function destroy(LayoutVariant $layoutVariant)
    {
        $this->variants->deleteVariant($layoutVariant);

        return $this->successResponse(null, api_message('layout_variant_deleted_successfully'));
    }

    public function meta()
    {
        return $this->successResponse([
            'pages' => SitePageRegistry::options(),
        ], api_message('chrome_metadata_retrieved_successfully'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validateVariant(Request $request, ?LayoutRegion $region, ?LayoutVariant $existing = null): array
    {
        return $request->validate([
            'name' => [$existing ? 'sometimes' : 'required', 'string', 'max:120'],
            'sort_order' => 'sometimes|integer|min:0',
            'style' => 'sometimes|array',
            'config' => 'sometimes|array',
            'translations' => 'sometimes|array',
            'translations.*.tagline' => 'nullable|string|max:255',
            'translations.*.footer_line' => 'nullable|string|max:2000',
        ]);
    }
}