<?php

namespace App\Actions\Levels;

use App\Models\Level;
use App\Services\TranslationWriteService;
use App\Support\NestedTranslations;
use Illuminate\Support\Facades\DB;

class UpdateLevel
{
    public function __construct(
        private readonly TranslationWriteService $translations,
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public function handle(Level $level, array $validated): Level
    {
        $nested = NestedTranslations::pull($validated);

        return DB::transaction(function () use ($level, $validated, $nested) {
            $level->update($validated);
            $this->translations->syncLevel($level, $nested);

            return $level;
        });
    }
}
