<?php

namespace App\Http\Resources\Concerns;

use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Support\Collection;

trait ResolvesApiPayload
{
    /**
     * Resolve a model, list, or paginator without wrapping the HTTP body.
     */
    public static function payload(mixed $value): mixed
    {
        if ($value === null) {
            return null;
        }

        if ($value instanceof Paginator) {
            return $value->through(fn ($item) => (new static($item))->resolve());
        }

        if ($value instanceof Collection || (is_array($value) && array_is_list($value))) {
            return static::collection($value)->resolve();
        }

        return (new static($value))->resolve();
    }
}
