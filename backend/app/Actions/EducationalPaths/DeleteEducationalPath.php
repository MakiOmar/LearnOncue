<?php

namespace App\Actions\EducationalPaths;

use App\Models\EducationalPath;

class DeleteEducationalPath
{
    public function cascadesToCourses(EducationalPath $path): bool
    {
        return $path->subjects()->whereHas('courses')->exists();
    }

    public function handle(EducationalPath $path): bool
    {
        if ($path->content()->exists() || $this->cascadesToCourses($path)) {
            return false;
        }

        $path->delete();

        return true;
    }
}
