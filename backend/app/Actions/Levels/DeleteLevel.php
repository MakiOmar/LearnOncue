<?php

namespace App\Actions\Levels;

use App\Models\Level;

class DeleteLevel
{
    public function handle(Level $level): bool
    {
        if ($level->subjects()->exists() || $level->courses()->exists()) {
            return false;
        }

        $level->delete();

        return true;
    }
}
