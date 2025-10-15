<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use App\Models\EducationalStage;

class EducationalStageBelongsToSchoolType implements ValidationRule
{
    protected $schoolTypeId;

    public function __construct($schoolTypeId)
    {
        $this->schoolTypeId = $schoolTypeId;
    }

    /**
     * Run the validation rule.
     *
     * @param  \Closure(string, ?string=): \Illuminate\Translation\PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (!$this->schoolTypeId || !$value) {
            return; // Let required validation handle empty values
        }

        $educationalStage = EducationalStage::find($value);
        
        if (!$educationalStage) {
            $fail('The selected educational stage does not exist.');
            return;
        }

        // Check if the educational stage is associated with the selected school type
        $hasSchoolType = $educationalStage->schoolTypes()
            ->where('school_types.id', $this->schoolTypeId)
            ->exists();

        if (!$hasSchoolType) {
            $fail('The selected educational stage is not available for the selected school type.');
        }
    }
}
