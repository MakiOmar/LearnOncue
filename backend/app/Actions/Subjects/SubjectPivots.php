<?php

namespace App\Actions\Subjects;

final class SubjectPivots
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
     * @return array{
     *     0: array<string, mixed>,
     *     1: mixed,
     *     2: list<int|string>,
     *     3: mixed,
     *     4: list<int|string>,
     *     5: mixed,
     *     6: list<int|string>,
     *     7: mixed,
     *     8: list<int|string>
     * }
     */
    public static function pull(array $validated): array
    {
        $levelIds = $validated['level_ids'] ?? null;
        $requiredLevels = $validated['required_levels'] ?? [];
        $stageIds = $validated['educational_stage_ids'] ?? null;
        $requiredStages = $validated['required_stages'] ?? [];
        $schoolTypeIds = $validated['school_type_ids'] ?? null;
        $requiredSchoolTypes = $validated['required_school_types'] ?? [];
        $pathIds = $validated['educational_path_ids'] ?? null;
        $requiredPaths = $validated['required_paths'] ?? [];

        unset(
            $validated['level_ids'],
            $validated['required_levels'],
            $validated['educational_stage_ids'],
            $validated['required_stages'],
            $validated['school_type_ids'],
            $validated['required_school_types'],
            $validated['educational_path_ids'],
            $validated['required_paths'],
        );

        return [
            $validated,
            $levelIds,
            is_array($requiredLevels) ? $requiredLevels : [],
            $stageIds,
            is_array($requiredStages) ? $requiredStages : [],
            $schoolTypeIds,
            is_array($requiredSchoolTypes) ? $requiredSchoolTypes : [],
            $pathIds,
            is_array($requiredPaths) ? $requiredPaths : [],
        ];
    }
}
