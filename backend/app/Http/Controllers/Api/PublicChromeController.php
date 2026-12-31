<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\SiteChromeService;
use App\Support\LocaleListing;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;

class PublicChromeController extends Controller
{
    use ApiResponse;

    public function __construct(private SiteChromeService $chrome)
    {
    }

    public function show(Request $request)
    {
        $locale = LocaleListing::locale();

        return $this->successResponse(
            $this->chrome->publicPayload($locale), api_message('site_chrome_retrieved_successfully'),
        );
    }
}