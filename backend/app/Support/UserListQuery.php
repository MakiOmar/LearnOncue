<?php

namespace App\Support;

use App\Models\User;

class UserListQuery
{
    public static function filtered(array $filters)
    {
        $query = User::with(['educationalStages', 'subjects']);

        if (is_string($filters['role'] ?? null) && $filters['role'] !== '') {
            $query->whereIn('role', explode(',', $filters['role']));
        }

        $like = Pagination::like(is_string($filters['search'] ?? null) ? $filters['search'] : null);
        if ($like) {
            $query->where(fn ($q) => $q->where('name', 'like', $like)
                ->orWhere('email', 'like', $like)
                ->orWhere('phone', 'like', $like));
        }

        match (is_string($filters['status'] ?? null) ? $filters['status'] : null) {
            'active' => $query->where('is_active', true),
            'inactive' => $query->where('is_active', false),
            'verified' => $query->whereNotNull('email_verified_at'),
            'unverified', 'pending' => $query->whereNull('email_verified_at'),
            default => null,
        };

        return $query;
    }
}
