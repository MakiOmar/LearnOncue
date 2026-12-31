<?php

namespace App\Actions\Levels;

use App\Models\Level;
use Illuminate\Support\Facades\DB;

class DeleteLevels
{
    /**
     * @param  list<int>  $ids
     */
    public function handle(array $ids): ?int
    {
        return DB::transaction(function () use ($ids) {
            $blocked = Level::query()
                ->whereIn('id', $ids)
                ->where(function ($query) {
                    $query->whereHas('subjects')
                        ->orWhereHas('courses');
                })
                ->exists();

            if ($blocked) {
                return null;
            }

            return Level::query()->whereIn('id', $ids)->delete();
        });
    }
}
