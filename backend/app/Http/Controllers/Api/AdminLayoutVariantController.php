<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLayoutVariantRequest;
use App\Http\Requests\UpdateLayoutVariantRequest;
use App\Models\LayoutRegion;
use App\Models\LayoutVariant;
use App\Services\LayoutVariantAdminService;
use App\Support\SitePageRegistry;
use App\Traits\ApiResponse;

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

    public function store(StoreLayoutVariantRequest $request, LayoutRegion $layoutRegion)
    {
        $variant = $this->variants->createVariant($layoutRegion, $request->validated());

        return $this->successResponse(
            $this->variants->variantDetail($variant), api_message('layout_variant_created_successfully'),
            201,
        );
    }

    public function update(UpdateLayoutVariantRequest $request, LayoutVariant $layoutVariant)
    {
        $variant = $this->variants->updateVariant($layoutVariant, $request->validated());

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
}