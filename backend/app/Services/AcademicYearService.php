<?php

namespace App\Services;

use App\Models\SiteSetting;
use RuntimeException;

class AcademicYearService
{
    public function current(): ?string
    {
        $value = SiteSetting::query()->where('key', 'current_academic_year')->value('value');

        if (! is_string($value) || ! $this->isValid($value)) {
            return null;
        }

        return $value;
    }

    public function requireCurrent(): string
    {
        $year = $this->current();
        if ($year === null) {
            throw new RuntimeException(api_message('current_academic_year_is_not_configured'));
        }

        return $year;
    }

    public function isValid(?string $year): bool
    {
        if (! is_string($year) || ! preg_match('/^(\d{4})\/(\d{4})$/', $year, $matches)) {
            return false;
        }

        return (int) $matches[2] === (int) $matches[1] + 1;
    }

    public function nextYear(string $year): string
    {
        if (! $this->isValid($year)) {
            throw new RuntimeException(api_message('invalid_academic_year'));
        }

        $start = (int) substr($year, 0, 4);

        return ($start + 1).'/'.($start + 2);
    }

    public function setCurrent(string $year): void
    {
        if (! $this->isValid($year)) {
            throw new RuntimeException(api_message('invalid_academic_year'));
        }

        SiteSetting::query()->updateOrCreate(
            ['key' => 'current_academic_year'],
            ['value' => $year]
        );
    }
}
