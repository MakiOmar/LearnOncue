<?php

namespace App\Actions\SchoolTypes;

use App\Models\SchoolType;
use App\Services\TranslationWriteService;
use App\Support\NestedTranslations;
use Illuminate\Support\Facades\DB;

class UpdateSchoolType
{
    public function __construct(
        private readonly TranslationWriteService $translations,
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public function handle(SchoolType $schoolType, array $validated): SchoolType
    {
        $nested = NestedTranslations::pull($validated);

        if (array_key_exists('sort_order', $validated) && $validated['sort_order'] === null) {
            $validated['sort_order'] = 0;
        }

        return DB::transaction(function () use ($schoolType, $validated, $nested) {
            $schoolType->update($validated);
            $this->translations->syncSchoolType($schoolType, $nested);

            return $schoolType;
        });
    }
}
