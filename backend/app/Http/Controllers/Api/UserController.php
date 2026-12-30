<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\EducationalStage;
use App\Models\Subject;
use App\Traits\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    use ApiResponse;

    /**
     * Display a listing of users (admin only).
     */
    public function index(Request $request)
    {
        $query = User::with(['educationalStages', 'subjects', 'school']);

        // Filter by role
        if ($request->has('role')) {
            $query->where('role', $request->role);
        }

        // Filter by educational stage
        if ($request->has('educational_stage_id')) {
            $query->whereHas('educationalStages', function($q) use ($request) {
                $q->where('educational_stage_id', $request->educational_stage_id);
            });
        }

        // Filter by subject
        if ($request->has('subject_id')) {
            $query->whereHas('subjects', function($q) use ($request) {
                $q->where('subject_id', $request->subject_id);
            });
        }

        $users = $query->paginate(15);
        return $this->successResponse($users, 'Users retrieved successfully');
    }

    /**
     * Store a newly created user (admin only).
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8',
            'role' => 'required|in:admin,teacher,student,parent,school_admin,school_teacher,school_student,platform_admin,content_moderator,support_staff',
            'phone' => 'nullable|string|max:20',
            'school_id' => 'nullable|exists:schools,id',
            'educational_stage_ids' => 'nullable|array',
            'educational_stage_ids.*' => 'exists:educational_stages,id',
            'subject_ids' => 'nullable|array',
            'subject_ids.*' => 'exists:subjects,id',
            'is_active' => 'boolean',
            'approval_status' => 'nullable|in:pending,approved,rejected',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => bcrypt($validated['password']),
            'role' => $validated['role'],
            'approval_status' => $validated['approval_status'] ?? ($validated['role'] === 'teacher' ? 'approved' : 'approved'),
            'phone' => $validated['phone'] ?? null,
            'school_id' => $validated['school_id'] ?? null,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        // Attach educational stages
        if (!empty($validated['educational_stage_ids'])) {
            $user->educationalStages()->attach($validated['educational_stage_ids']);
        }

        // Attach subjects
        if (!empty($validated['subject_ids'])) {
            $user->subjects()->attach($validated['subject_ids']);
        }

        return $this->successResponse(
            $user->load(['educationalStages', 'subjects', 'school']),
            'User created successfully',
            201
        );
    }

    /**
     * Display the specified user.
     */
    public function show(User $user)
    {
        return $this->successResponse(
            $user->load(['educationalStages', 'subjects', 'school']),
            'User retrieved successfully'
        );
    }

    /**
     * Update the specified user.
     */
    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'email' => [
                'sometimes',
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users')->ignore($user->id),
            ],
            'role' => 'sometimes|required|in:admin,teacher,student,parent,school_admin,school_teacher,school_student,platform_admin,content_moderator,support_staff',
            'phone' => 'nullable|string|max:20',
            'school_id' => 'nullable|exists:schools,id',
            'educational_stage_ids' => 'nullable|array',
            'educational_stage_ids.*' => 'exists:educational_stages,id',
            'subject_ids' => 'nullable|array',
            'subject_ids.*' => 'exists:subjects,id',
            'is_active' => 'boolean',
            'approval_status' => 'nullable|in:pending,approved,rejected',
            'educational_stage_id' => 'nullable|exists:educational_stages,id',
            'level_id' => 'nullable|exists:levels,id',
        ]);

        if (! empty($validated['level_id'])) {
            $level = \App\Models\Level::find($validated['level_id']);
            $stageId = $validated['educational_stage_id'] ?? $user->educational_stage_id;
            if (! $level || ! $stageId || (int) $level->educational_stage_id !== (int) $stageId) {
                return $this->errorResponse('Level must belong to the selected educational stage.', 422);
            }
            $validated['level_confirmed_year'] = app(\App\Services\AcademicYearService::class)->current();
        }

        $user->update($validated);
        if (array_key_exists('is_active', $validated) && ! $validated['is_active'] && \App\Support\RoleHelper::isStudent($user)) {
            $user->tokens()->delete();
        }

        // Sync educational stages
        if (isset($validated['educational_stage_ids'])) {
            $user->educationalStages()->sync($validated['educational_stage_ids']);
        }

        // Sync subjects
        if (isset($validated['subject_ids'])) {
            $user->subjects()->sync($validated['subject_ids']);
        }

        return $this->successResponse(
            $user->load(['educationalStages', 'subjects', 'school']),
            'User updated successfully'
        );
    }

    /**
     * Remove the specified user.
     */
    public function destroy(User $user)
    {
        $user->delete();
        return $this->successResponse(null, 'User deleted successfully');
    }

    public function deactivate(User $user)
    {
        $user->update(['is_active' => false]);
        $user->tokens()->delete();

        return $this->successResponse($user->fresh(), 'User deactivated successfully');
    }

    public function approveTeacher(User $user)
    {
        if (! in_array($user->role, ['teacher', 'school_teacher'], true)) {
            return $this->errorResponse('User is not a teacher', 422);
        }

        $user->update(['role' => 'teacher', 'approval_status' => 'approved', 'is_active' => true]);

        return $this->successResponse($user->fresh(), 'Teacher approved successfully');
    }

    public function rejectTeacher(User $user)
    {
        if (! in_array($user->role, ['teacher', 'school_teacher'], true)) {
            return $this->errorResponse('User is not a teacher', 422);
        }

        $user->update(['approval_status' => 'rejected']);

        return $this->successResponse($user->fresh(), 'Teacher rejected successfully');
    }

    public function teacherStudents(Request $request)
    {
        $user = $request->user();
        $courseIds = \App\Models\Course::where('instructor_id', $user->id)->pluck('id');
        $studentIds = \App\Models\CourseEnrollment::whereIn('course_id', $courseIds)->pluck('user_id')->unique();
        $students = User::whereIn('id', $studentIds)->paginate(20);

        return $this->successResponse($students, 'Teacher students retrieved successfully');
    }

    /**
     * Get teachers by educational stage.
     */
    public function teachersByStage($stageId)
    {
        $teachers = User::where('role', 'teacher')
            ->whereHas('educationalStages', function($q) use ($stageId) {
                $q->where('educational_stage_id', $stageId);
            })
            ->with(['educationalStages', 'subjects', 'school'])
            ->get();

        return $this->successResponse($teachers, 'Teachers retrieved successfully');
    }

    /**
     * Get teachers by subject.
     */
    public function teachersBySubject($subjectId)
    {
        $teachers = User::where('role', 'teacher')
            ->whereHas('subjects', function($q) use ($subjectId) {
                $q->where('subject_id', $subjectId);
            })
            ->with(['educationalStages', 'subjects', 'school'])
            ->get();

        return $this->successResponse($teachers, 'Teachers retrieved successfully');
    }

    /**
     * Get students by educational stage.
     */
    public function studentsByStage($stageId)
    {
        $students = User::where('role', 'student')
            ->whereHas('educationalStages', function($q) use ($stageId) {
                $q->where('educational_stage_id', $stageId);
            })
            ->with(['educationalStages', 'subjects', 'school'])
            ->get();

        return $this->successResponse($students, 'Students retrieved successfully');
    }

    /**
     * Get students by subject.
     */
    public function studentsBySubject($subjectId)
    {
        $students = User::where('role', 'student')
            ->whereHas('subjects', function($q) use ($subjectId) {
                $q->where('subject_id', $subjectId);
            })
            ->with(['educationalStages', 'subjects', 'school'])
            ->get();

        return $this->successResponse($students, 'Students retrieved successfully');
    }

    /**
     * Manually verify a user (admin only).
     */
    public function verify(User $user)
    {
        if ($user->email_verified_at) {
            return $this->errorResponse('User is already verified', 422);
        }

        $user->update([
            'email_verified_at' => now()
        ]);

        return $this->successResponse(
            $user->load(['educationalStages', 'subjects', 'school']),
            'User verified successfully'
        );
    }

    /**
     * Manually unverify a user (admin only).
     */
    public function unverify(User $user)
    {
        if (!$user->email_verified_at) {
            return $this->errorResponse('User is not verified', 422);
        }

        $user->update([
            'email_verified_at' => null
        ]);

        return $this->successResponse(
            $user->load(['educationalStages', 'subjects', 'school']),
            'User unverified successfully'
        );
    }

    /**
     * Send notification to user (admin only).
     */
    public function notify(Request $request, User $user)
    {
        $validated = $request->validate([
            'subject' => 'required|string|max:255',
            'message' => 'required|string|max:1000',
            'type' => 'required|in:email,notification,both'
        ]);

        // TODO: Implement actual notification sending
        // For now, we'll just log the notification
        \Log::info('User notification sent', [
            'user_id' => $user->id,
            'user_email' => $user->email,
            'subject' => $validated['subject'],
            'message' => $validated['message'],
            'type' => $validated['type'],
            'sent_by' => auth()->id()
        ]);

        return $this->successResponse([
            'user_id' => $user->id,
            'notification_sent' => true,
            'type' => $validated['type']
        ], 'Notification sent successfully');
    }

    /**
     * Bulk operations for users (admin only).
     */
    public function bulkOperations(Request $request)
    {
        $validated = $request->validate([
            'action' => 'required|in:verify,unverify,activate,deactivate,delete,notify',
            'user_ids' => 'required|array|min:1',
            'user_ids.*' => 'exists:users,id',
            'subject' => 'required_if:action,notify|string|max:255',
            'message' => 'required_if:action,notify|string|max:1000',
            'notification_type' => 'required_if:action,notify|in:email,notification,both'
        ]);

        $users = User::whereIn('id', $validated['user_ids']);
        $count = 0;

        switch ($validated['action']) {
            case 'verify':
                $count = $users->whereNull('email_verified_at')->update(['email_verified_at' => now()]);
                break;

            case 'unverify':
                $count = $users->whereNotNull('email_verified_at')->update(['email_verified_at' => null]);
                break;

            case 'activate':
                $count = $users->update(['is_active' => true]);
                break;

            case 'deactivate':
                $count = $users->update(['is_active' => false]);
                break;

            case 'delete':
                // Prevent deleting admin users
                $adminUsers = $users->where('role', 'admin')->count();
                if ($adminUsers > 0) {
                    return $this->errorResponse('Admin users cannot be deleted', 422);
                }
                $count = $users->delete();
                break;

            case 'notify':
                $usersList = $users->get();
                foreach ($usersList as $user) {
                    \Log::info('Bulk user notification sent', [
                        'user_id' => $user->id,
                        'user_email' => $user->email,
                        'subject' => $validated['subject'],
                        'message' => $validated['message'],
                        'type' => $validated['notification_type'],
                        'sent_by' => auth()->id()
                    ]);
                }
                $count = $usersList->count();
                break;
        }

        return $this->successResponse([
            'action' => $validated['action'],
            'affected_count' => $count,
            'user_ids' => $validated['user_ids']
        ], "Bulk {$validated['action']} operation completed successfully");
    }

    /**
     * Export users to CSV (admin only).
     */
    public function export(Request $request)
    {
        $validated = $request->validate([
            'format' => 'in:csv,xlsx',
            'filters' => 'nullable|array',
            'fields' => 'nullable|array'
        ]);

        $query = User::with(['educationalStages', 'subjects', 'school']);

        // Apply filters if provided
        if (isset($validated['filters'])) {
            $filters = $validated['filters'];
            
            if (isset($filters['role'])) {
                $query->where('role', $filters['role']);
            }
            
            if (isset($filters['status'])) {
                if ($filters['status'] === 'verified') {
                    $query->whereNotNull('email_verified_at');
                } elseif ($filters['status'] === 'unverified') {
                    $query->whereNull('email_verified_at');
                }
            }
            
            if (isset($filters['active'])) {
                $query->where('is_active', $filters['active']);
            }
        }

        $users = $query->get();

        // Default fields to export
        $defaultFields = [
            'id', 'name', 'email', 'phone', 'role', 'email_verified_at', 
            'is_active', 'created_at', 'school.name'
        ];

        $fields = $validated['fields'] ?? $defaultFields;
        $format = $validated['format'] ?? 'csv';

        if ($format === 'csv') {
            return $this->exportToCsv($users, $fields);
        } else {
            return $this->exportToExcel($users, $fields);
        }
    }

    /**
     * Import users from CSV/Excel (admin only).
     */
    public function import(Request $request)
    {
        $validated = $request->validate([
            'file' => 'required|file|mimes:csv,xlsx,xls|max:10240', // 10MB max
            'update_existing' => 'boolean',
            'send_welcome_email' => 'boolean'
        ]);

        try {
            $file = $request->file('file');
            $extension = $file->getClientOriginalExtension();
            
            $importedCount = 0;
            $updatedCount = 0;
            $errors = [];

            if ($extension === 'csv') {
                $result = $this->importFromCsv($file, $validated['update_existing'] ?? false);
            } else {
                $result = $this->importFromExcel($file, $validated['update_existing'] ?? false);
            }

            $importedCount = $result['imported'];
            $updatedCount = $result['updated'];
            $errors = $result['errors'];

            return $this->successResponse([
                'imported_count' => $importedCount,
                'updated_count' => $updatedCount,
                'errors' => $errors,
                'total_processed' => $importedCount + $updatedCount + count($errors)
            ], 'Import completed successfully');

        } catch (\Exception $e) {
            return $this->errorResponse('Import failed: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Export users to CSV format.
     */
    private function exportToCsv($users, $fields)
    {
        $filename = 'users_export_' . date('Y-m-d_H-i-s') . '.csv';
        
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ];

        $callback = function() use ($users, $fields) {
            $file = fopen('php://output', 'w');
            
            // Write CSV header
            fputcsv($file, $fields);
            
            // Write data rows
            foreach ($users as $user) {
                $row = [];
                foreach ($fields as $field) {
                    if (str_contains($field, '.')) {
                        // Handle nested fields like 'school.name'
                        $parts = explode('.', $field);
                        $value = $user;
                        foreach ($parts as $part) {
                            $value = $value?->$part;
                        }
                        $row[] = $value ?? '';
                    } else {
                        $row[] = $user->$field ?? '';
                    }
                }
                fputcsv($file, $row);
            }
            
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Export users to Excel format.
     */
    private function exportToExcel($users, $fields)
    {
        // For now, return CSV format
        // TODO: Implement proper Excel export using PhpSpreadsheet
        return $this->exportToCsv($users, $fields);
    }

    /**
     * Import users from CSV file.
     */
    private function importFromCsv($file, $updateExisting = false)
    {
        $imported = 0;
        $updated = 0;
        $errors = [];

        $handle = fopen($file->getPathname(), 'r');
        $headers = fgetcsv($handle); // Get header row
        
        // Map headers to user fields
        $fieldMap = [
            'name' => 'name',
            'email' => 'email',
            'phone' => 'phone',
            'role' => 'role',
            'password' => 'password',
            'is_active' => 'is_active',
            'email_verified' => 'email_verified_at'
        ];

        while (($data = fgetcsv($handle)) !== false) {
            try {
                $rowData = array_combine($headers, $data);
                $userData = [];

                foreach ($fieldMap as $csvField => $userField) {
                    if (isset($rowData[$csvField]) && !empty($rowData[$csvField])) {
                        if ($userField === 'password') {
                            $userData[$userField] = bcrypt($rowData[$csvField]);
                        } elseif ($userField === 'email_verified_at') {
                            $userData[$userField] = $rowData[$csvField] === '1' || strtolower($rowData[$csvField]) === 'true' ? now() : null;
                        } elseif ($userField === 'is_active') {
                            $userData[$userField] = $rowData[$csvField] === '1' || strtolower($rowData[$csvField]) === 'true';
                        } else {
                            $userData[$userField] = $rowData[$csvField];
                        }
                    }
                }

                // Validate required fields
                if (empty($userData['name']) || empty($userData['email'])) {
                    $errors[] = "Row " . ($imported + $updated + count($errors) + 2) . ": Missing required fields (name, email)";
                    continue;
                }

                // Check if user exists
                $existingUser = User::where('email', $userData['email'])->first();

                if ($existingUser && $updateExisting) {
                    $existingUser->update($userData);
                    $updated++;
                } elseif (!$existingUser) {
                    User::create($userData);
                    $imported++;
                } else {
                    $errors[] = "Row " . ($imported + $updated + count($errors) + 2) . ": User with email {$userData['email']} already exists";
                }

            } catch (\Exception $e) {
                $errors[] = "Row " . ($imported + $updated + count($errors) + 2) . ": " . $e->getMessage();
            }
        }

        fclose($handle);

        return [
            'imported' => $imported,
            'updated' => $updated,
            'errors' => $errors
        ];
    }

    /**
     * Import users from Excel file.
     */
    private function importFromExcel($file, $updateExisting = false)
    {
        // For now, return CSV import result
        // TODO: Implement proper Excel import using PhpSpreadsheet
        return $this->importFromCsv($file, $updateExisting);
    }
} 