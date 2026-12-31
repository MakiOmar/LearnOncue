<?php

namespace App\Actions\Subjects;

use App\Models\Subject;
use Illuminate\Support\Facades\DB;

class DeleteSubject
{
    public function handle(Subject $subject): bool
    {
        return DB::transaction(function () use ($subject) {
            if ($subject->content()->exists() || $subject->courses()->exists()) {
                return false;
            }

            $subject->delete();

            return true;
        });
    }
}
