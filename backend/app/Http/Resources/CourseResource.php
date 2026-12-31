<?php

namespace App\Http\Resources;

use App\Http\Resources\Concerns\ResolvesApiPayload;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CourseResource extends JsonResource
{
    use ResolvesApiPayload;

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return is_array($this->resource)
            ? $this->resource
            : $this->resource->toArray();
    }
}
