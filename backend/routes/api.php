<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Api\EducationalStageController;
use App\Http\Controllers\Api\SubjectController;
use App\Http\Controllers\Api\LevelController;
use App\Http\Controllers\Api\ContentController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\SchoolTypeController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Test route to verify API is working
Route::get('/test', function () {
    return response()->json([
        'success' => true,
        'message' => 'API is working!',
        'timestamp' => now()
    ]);
});

// Public routes
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Password reset routes
Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink']);
Route::post('/reset-password', [PasswordResetController::class, 'reset']);
Route::post('/verify-reset-token', [PasswordResetController::class, 'verifyToken']);

// Protected routes
Route::middleware('auth:sanctum')->group(function () {
    // User profile
    Route::get('/profile', [AuthController::class, 'profile']);
    Route::put('/profile', [AuthController::class, 'updateProfile']);
    Route::post('/change-password', [AuthController::class, 'changePassword']);
    
    // Authentication
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/refresh', [AuthController::class, 'refresh']);
    
    // Test route
    Route::get('/user', function (Request $request) {
        return response()->json([
            'success' => true,
            'message' => 'Authenticated user',
            'data' => [
                'user' => $request->user()->load(['educationalStage', 'school'])
            ]
        ]);
    });

    // School Types
    Route::prefix('school-types')->group(function () {
        Route::get('/', [SchoolTypeController::class, 'index']);
        Route::get('/{schoolType}', [SchoolTypeController::class, 'show']);
        
        // Admin only routes
        Route::middleware('role:admin')->group(function () {
            Route::post('/', [SchoolTypeController::class, 'store']);
            Route::put('/{schoolType}', [SchoolTypeController::class, 'update']);
            Route::delete('/{schoolType}', [SchoolTypeController::class, 'destroy']);
        });
    });

    // Educational Stages
    Route::prefix('educational-stages')->group(function () {
        Route::get('/', [EducationalStageController::class, 'index']);
        Route::get('/{educationalStage}', [EducationalStageController::class, 'show']);
        Route::get('/by-school-type/{schoolTypeId}', [EducationalStageController::class, 'bySchoolType']);
        
        // Admin only routes
        Route::middleware('role:admin')->group(function () {
            Route::post('/', [EducationalStageController::class, 'store']);
            Route::put('/{educationalStage}', [EducationalStageController::class, 'update']);
            Route::delete('/{educationalStage}', [EducationalStageController::class, 'destroy']);
        });
    });

    // Subjects
    Route::prefix('subjects')->group(function () {
        Route::get('/', [SubjectController::class, 'index']);
        Route::get('/{subject}', [SubjectController::class, 'show']);
        Route::get('/by-stage/{stageId}', [SubjectController::class, 'byStage']);
        Route::get('/by-path/{pathId}', [SubjectController::class, 'byPath']);
        
        // Admin and teacher routes
        Route::middleware('role:admin,teacher')->group(function () {
            Route::post('/', [SubjectController::class, 'store']);
            Route::put('/{subject}', [SubjectController::class, 'update']);
            Route::delete('/{subject}', [SubjectController::class, 'destroy']);
            Route::post('/delete-multiple', [SubjectController::class, 'deleteMultiple']);
        });
    });

    // Levels
    Route::prefix('levels')->group(function () {
        Route::get('/', [LevelController::class, 'index']);
        Route::get('/{level}', [LevelController::class, 'show']);
        Route::get('/by-stage/{stageId}', [LevelController::class, 'byStage']);
        Route::get('/by-number/{number}', [LevelController::class, 'byNumber']);
        
        // Admin only routes
        Route::middleware('role:admin')->group(function () {
            Route::post('/', [LevelController::class, 'store']);
            Route::put('/{level}', [LevelController::class, 'update']);
            Route::delete('/{level}', [LevelController::class, 'destroy']);
            Route::post('/delete-multiple', [LevelController::class, 'deleteMultiple']);
        });
    });

    // Content
    Route::prefix('content')->group(function () {
        Route::get('/', [ContentController::class, 'index']);
        Route::get('/search', [ContentController::class, 'search']);
        Route::get('/{content}', [ContentController::class, 'show']);
        Route::get('/by-subject/{subjectId}', [ContentController::class, 'bySubject']);
        Route::get('/by-stage/{stageId}', [ContentController::class, 'byStage']);
        
        // Admin and teacher routes
        Route::middleware('role:admin,teacher')->group(function () {
            Route::post('/', [ContentController::class, 'store']);
            Route::put('/{content}', [ContentController::class, 'update']);
            Route::delete('/{content}', [ContentController::class, 'destroy']);
        });
    });

    // User Management (Admin only)
    Route::middleware('role:admin')->prefix('users')->group(function () {
        Route::get('/', [UserController::class, 'index']);
        Route::post('/', [UserController::class, 'store']);
        Route::get('/{user}', [UserController::class, 'show']);
        Route::put('/{user}', [UserController::class, 'update']);
        Route::delete('/{user}', [UserController::class, 'destroy']);
        Route::get('/teachers/by-stage/{stageId}', [UserController::class, 'teachersByStage']);
        Route::get('/teachers/by-subject/{subjectId}', [UserController::class, 'teachersBySubject']);
        Route::get('/students/by-stage/{stageId}', [UserController::class, 'studentsByStage']);
        Route::get('/students/by-subject/{subjectId}', [UserController::class, 'studentsBySubject']);
    });

    // Dashboard Routes
    Route::prefix('dashboard')->group(function () {
        Route::get('/admin-stats', [DashboardController::class, 'adminStats'])->middleware('role:admin');
        Route::get('/teacher-stats', [DashboardController::class, 'teacherStats'])->middleware('role:teacher');
        Route::get('/student-stats', [DashboardController::class, 'studentStats'])->middleware('role:student');
        Route::get('/content-stats', [DashboardController::class, 'contentStats'])->middleware('role:admin,teacher');
        Route::get('/user-stats', [DashboardController::class, 'userStats'])->middleware('role:admin');
    });
});

// Fallback route
Route::fallback(function () {
    return response()->json([
        'success' => false,
        'message' => 'Route not found'
    ], 404);
}); 