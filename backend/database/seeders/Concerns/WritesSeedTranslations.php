<?php

namespace Database\Seeders\Concerns;

use Illuminate\Database\Eloquent\Model;

trait WritesSeedTranslations
{
    /**
     * @param  array<string, mixed>  $arabic
     * @param  array<string, mixed>  $english
     */
    protected function writeSeedTranslations(Model $model, array $arabic, array $english): void
    {
        $model->translations()->updateOrCreate(['locale' => 'ar'], $arabic);
        $model->translations()->updateOrCreate(['locale' => 'en'], $english);
    }
}
