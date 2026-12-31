<?php

namespace App\Actions\EducationalPaths;

use App\Models\EducationalPath;

class DeleteEducationalPath
{
    public function handle(EducationalPath $path): bool
    {
        if ($path->content()->exists()) {
            return false;
        }

        $path->delete();

        return true;
    }
}
