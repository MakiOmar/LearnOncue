<?php

namespace App\Actions\Levels;

use App\Models\Level;
use App\Services\TranslationWriteService;
use App\Support\NestedTranslations;
use Illuminate\Support\Facades\DB;

class CreateLevel
{
    public function __construct(
        private readonly TranslationWriteService $translations,
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public function handle(array $validated): Level
    {
        $nested = NestedTranslations::pull($validated);
        $validated['name'] = NestedTranslations::defaultText($nested, 'name');

        return DB::transaction(function () use ($validated, $nested) {
            $level = Level::create($validated);
            $this->translations->syncLevel($level, $nested);

            return $level;
        });
    }
}
