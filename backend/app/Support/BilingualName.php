<?php

namespace App\Support;

use Illuminate\Http\Request;

class BilingualName
{
    public static function fill(Request $request): void
    {
        if ($request->filled('name')) {
            return;
        }

        $name = $request->input('name_en') ?: $request->input('name_ar');
        if (is_string($name) && trim($name) !== '') {
            $request->merge(['name' => $name]);
        }
    }
}
