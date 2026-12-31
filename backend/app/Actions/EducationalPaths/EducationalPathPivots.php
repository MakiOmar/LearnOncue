<?php

namespace App\Actions\EducationalPaths;

final class EducationalPathPivots
{
    /**
     * @param  list<int|string>  $ids
     * @param  list<int|string>  $required
     * @return array<int|string, array<string, mixed>>
     */
    public static function map(array $ids, array $required, bool $creating): array
    {
        $data = [];

        foreach ($ids as $index => $id) {
            $row = [
                'is_required' => in_array($id, $required),
                'sort_order' => $index,
                'updated_at' => now(),
            ];

            if ($creating) {
                $row['created_at'] = now();
            }

            $data[$id] = $row;
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array{0: array<string, mixed>, 1: mixed, 2: list<int|string>, 3: mixed, 4: list<int|string>}
     */
    public static function pull(array $validated): array
    {
        $schoolTypeIds = $validated['school_type_ids'] ?? null;
        $requiredSchoolTypes = $validated['required_school_types'] ?? [];
        $levelIds = $validated['level_ids'] ?? null;
        $requiredLevels = $validated['required_levels'] ?? [];

        unset(
            $validated['school_type_ids'],
            $validated['required_school_types'],
            $validated['level_ids'],
            $validated['required_levels'],
        );

        return [
            $validated,
            $schoolTypeIds,
            is_array($requiredSchoolTypes) ? $requiredSchoolTypes : [],
            $levelIds,
            is_array($requiredLevels) ? $requiredLevels : [],
        ];
    }
}
