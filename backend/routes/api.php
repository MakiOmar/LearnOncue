<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Api\EducationalStageController;
use App\Http\Controllers\Api\EducationalPathController;
use App\Http\Controllers\Api\SubjectController;
use App\Http\Controllers\Api\LevelController;
use App\Http\Controllers\Api\ContentController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\SchoolTypeController;
use App\Http\Controllers\Api\CourseController;
use App\Http\Controllers\Api\LessonController;
use App\Http\Controllers\Api\QuizController;
use App\Http\Controllers\Api\AdminController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\CurrencyController;
use App\Http\Controllers\Api\MediaController;
use App\Http\Controllers\Api\SiteLanguageController;
use App\Http\Controllers\Api\SetupController;
use App\Http\Controllers\Api\SettingsController;
use App\Http\Controllers\Api\PaymentRequestController;
use App\Http\Controllers\Api\VideoController;
use App\Http\Controllers\Api\PublicCatalogController;
use App\Http\Controllers\Api\CheckoutController;
use App\Http\Controllers\Api\StudentPaymentController;
use App\Http\Controllers\Api\FawryWebhookController;
use App\Http\Controllers\Api\AcademicYearController;
use App\Http\Controllers\Api\PlaybackLockController;
use App\Http\Controllers\Api\AdminPaymentReviewController;
use App\Http\Controllers\Api\PublicChromeController;
use App\Http\Controllers\Api\AdminMenuController;
use App\Http\Controllers\Api\AdminLayoutVariantController;
use App\Http\Controllers\Api\AdminHomepageSectionController;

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
        'message' => api_message('api_is_working'),
        'timestamp' => now()
    ]);
});

// Auth routes: throttle per email+IP instead of the general API limiter.
Route::middleware(['throttle:auth'])->withoutMiddleware('throttle:api')->group(function () {
    Route::post('/auth/register', [AuthController::class, 'register']);
    Route::post('/auth/login', [AuthController::class, 'login']);
    Route::post('/auth/forgot-password', [PasswordResetController::class, 'sendResetLink']);
    Route::post('/auth/reset-password', [PasswordResetController::class, 'reset']);
    Route::post('/auth/verify-reset-token', [PasswordResetController::class, 'verifyToken']);
});
Route::post('/payments/fawry/webhook', FawryWebhookController::class)->middleware('throttle:fawry-webhook');

Route::middleware(['throttle:public'])->withoutMiddleware('throttle:api')->group(function () {
    Route::get('/setup/status', [SetupController::class, 'status']);
    Route::get('/settings', [SettingsController::class, 'show']);
    Route::get('/languages', [SiteLanguageController::class, 'index']);
    Route::get('/languages/default', [SiteLanguageController::class, 'default']);
    Route::get('/languages/rtl', [SiteLanguageController::class, 'rtl']);
    Route::get('/languages/ltr', [SiteLanguageController::class, 'ltr']);
    Route::get('/languages/{code}', [SiteLanguageController::class, 'show']);
});
Route::post('/setup', [SetupController::class, 'store'])->middleware('throttle:writes')->withoutMiddleware('throttle:api');
Route::get('/courses/enrolled', [CourseController::class, 'enrolledIndex'])->middleware('auth:sanctum');
Route::middleware(['throttle:public'])->withoutMiddleware('throttle:api')->group(function () {
    Route::get('/public/home', [PublicCatalogController::class, 'home']);
    Route::get('/public/chrome', [PublicChromeController::class, 'show']);
    Route::get('/teachers', [PublicCatalogController::class, 'teachers']);

    // Public course catalog routes
    Route::get('/courses', [CourseController::class, 'index']);
    Route::get('/courses/featured', [CourseController::class, 'featured']);
    Route::get('/courses/related', [CourseController::class, 'related']);
    Route::get('/courses/slug/{slug}', [CourseController::class, 'showBySlug']);
    Route::get('/courses/{course}', [CourseController::class, 'show']);
    Route::get('/lessons/{lesson}', [LessonController::class, 'show']);
    Route::get('/lessons/{lesson}/playback', [VideoController::class, 'playback']);
    Route::get('/quizzes/{quiz}', [QuizController::class, 'show']);
    Route::get('/quizzes/{quiz}/take', [QuizController::class, 'take']);
    Route::get('/quizzes/{quiz}/questions', [QuizController::class, 'questions']);
    Route::get('/video/self-hosted/{lesson}/{assetId}', [VideoController::class, 'streamSelfHosted']);

    // Public educational data routes
    Route::get('/school-types', [SchoolTypeController::class, 'index']);
    Route::get('/educational-stages', [EducationalStageController::class, 'index']);
    Route::get('/educational-paths', [EducationalPathController::class, 'index']);
    Route::get('/subjects', [SubjectController::class, 'index']);
    Route::get('/levels', [LevelController::class, 'index']);
    Route::get('/levels/by-stage/{stageId}', [LevelController::class, 'byStage']);

    // Public currency routes
    Route::get('/currencies', [CurrencyController::class, 'index']);
    Route::get('/currencies/frontend', [CurrencyController::class, 'getForFrontend']);
});

// Protected routes
Route::middleware('auth:sanctum')->group(function () {
    // User profile
    Route::get('/auth/me', [AuthController::class, 'profile']);
    Route::get('/auth/profile', [AuthController::class, 'profile']);
    Route::put('/auth/profile', [AuthController::class, 'updateProfile']);
    Route::post('/auth/change-password', [AuthController::class, 'changePassword']);
    
    // Authentication
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::post('/auth/refresh', [AuthController::class, 'refresh']);
    
    // Test route
    Route::get('/user', function (Request $request) {
        return response()->json([
            'success' => true,
            'message' => api_message('authenticated_user'),
            'data' => [
                'user' => $request->user()->load(['educationalStage'])
            ]
        ]);
    });

    // School Types (protected routes - additional functionality)
    Route::prefix('school-types')->group(function () {
        Route::get('/{schoolType}', [SchoolTypeController::class, 'show']);
        
        // Admin only routes
        Route::middleware('role:admin')->group(function () {
            Route::post('/', [SchoolTypeController::class, 'store']);
            Route::put('/{schoolType}', [SchoolTypeController::class, 'update']);
            Route::delete('/{schoolType}', [SchoolTypeController::class, 'destroy']);
        });
    });

    // Educational Stages (protected routes - additional functionality)
    Route::prefix('educational-stages')->group(function () {
        Route::get('/{educationalStage}', [EducationalStageController::class, 'show']);
        Route::get('/by-school-type/{schoolTypeId}', [EducationalStageController::class, 'bySchoolType']);
        
        // Admin only routes
        Route::middleware('role:admin')->group(function () {
            Route::post('/', [EducationalStageController::class, 'store']);
            Route::put('/{educationalStage}', [EducationalStageController::class, 'update']);
            Route::delete('/{educationalStage}', [EducationalStageController::class, 'destroy']);
        });
    });

    // Educational Paths (protected routes - additional functionality)
    Route::prefix('educational-paths')->group(function () {
        Route::get('/{educationalPath}', [EducationalPathController::class, 'show']);
        Route::get('/by-stage/{stageId}', [EducationalPathController::class, 'byStage']);
        Route::get('/by-level/{levelId}', [EducationalPathController::class, 'byLevel']);
        
        // Admin only routes
        Route::middleware('role:admin')->group(function () {
            Route::post('/', [EducationalPathController::class, 'store']);
            Route::put('/{educationalPath}', [EducationalPathController::class, 'update']);
            Route::delete('/{educationalPath}', [EducationalPathController::class, 'destroy']);
        });
    });

    // Subjects (protected routes - additional functionality)
    Route::prefix('subjects')->group(function () {
        Route::get('/{subject}', [SubjectController::class, 'show']);
        Route::get('/by-stage/{stageId}', [SubjectController::class, 'byStage']);
        Route::get('/by-path/{pathId}', [SubjectController::class, 'byPath']);
        
        Route::middleware('role:admin')->group(function () {
            Route::post('/', [SubjectController::class, 'store']);
            Route::put('/{subject}', [SubjectController::class, 'update']);
            Route::delete('/{subject}', [SubjectController::class, 'destroy']);
            Route::post('/delete-multiple', [SubjectController::class, 'deleteMultiple'])->middleware('throttle:bulk')->withoutMiddleware('throttle:api');
            Route::post('/check-duplicate', [SubjectController::class, 'checkDuplicate']);
            Route::post('/bulk-operations', [SubjectController::class, 'bulkOperations'])->middleware('throttle:bulk')->withoutMiddleware('throttle:api');
        });
    });

    // Levels (protected routes - additional functionality)
    Route::prefix('levels')->group(function () {
        Route::get('/{level}', [LevelController::class, 'show']);
        Route::get('/by-stage/{stageId}', [LevelController::class, 'byStage']);
        Route::get('/by-number/{number}', [LevelController::class, 'byNumber']);
        
        // Admin only routes
        Route::middleware('role:admin')->group(function () {
            Route::post('/', [LevelController::class, 'store']);
            Route::put('/{level}', [LevelController::class, 'update']);
            Route::delete('/{level}', [LevelController::class, 'destroy']);
            Route::post('/delete-multiple', [LevelController::class, 'deleteMultiple'])->middleware('throttle:bulk')->withoutMiddleware('throttle:api');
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
        Route::get('/export', [UserController::class, 'export']);
        Route::get('/{user}', [UserController::class, 'show']);
        Route::put('/{user}', [UserController::class, 'update']);
        Route::delete('/{user}', [UserController::class, 'destroy']);
        Route::get('/teachers/by-stage/{stageId}', [UserController::class, 'teachersByStage']);
        Route::get('/teachers/by-subject/{subjectId}', [UserController::class, 'teachersBySubject']);
        Route::get('/students/by-stage/{stageId}', [UserController::class, 'studentsByStage']);
        Route::get('/students/by-subject/{subjectId}', [UserController::class, 'studentsBySubject']);
        
        // User verification
        Route::post('/{user}/verify', [UserController::class, 'verify']);
        Route::post('/{user}/unverify', [UserController::class, 'unverify']);
        
        // User notification
        Route::post('/{user}/notify', [UserController::class, 'notify']);
        Route::post('/{user}/deactivate', [UserController::class, 'deactivate']);
        Route::post('/{user}/activate', [UserController::class, 'activate']);
        Route::post('/{user}/send-password-reset', [UserController::class, 'sendPasswordReset']);
        Route::post('/{user}/approve-teacher', [UserController::class, 'approveTeacher']);
        Route::post('/{user}/reject-teacher', [UserController::class, 'rejectTeacher']);
        
        // Bulk operations
        Route::post('/bulk-operations', [UserController::class, 'bulkOperations'])->middleware('throttle:bulk')->withoutMiddleware('throttle:api');
        Route::post('/bulk-review-teachers', [UserController::class, 'bulkReviewTeachers'])->middleware('throttle:bulk')->withoutMiddleware('throttle:api');
        
        // Export/Import
        Route::post('/import', [UserController::class, 'import'])->middleware('throttle:uploads')->withoutMiddleware('throttle:api');
    });

    // Dashboard Routes
    Route::prefix('dashboard')->group(function () {
        Route::get('/admin-stats', [DashboardController::class, 'adminStats'])->middleware('role:admin');
        Route::get('/queue-counts', [DashboardController::class, 'queueCounts'])->middleware('role:admin');
        Route::get('/teacher-stats', [DashboardController::class, 'teacherStats'])->middleware('role:teacher');
        Route::get('/teacher-students', [UserController::class, 'teacherStudents'])->middleware('role:teacher');
        Route::get('/student-stats', [DashboardController::class, 'studentStats'])->middleware('role:student');
        Route::get('/content-stats', [DashboardController::class, 'contentStats'])->middleware('role:admin,teacher');
        Route::get('/user-stats', [DashboardController::class, 'userStats'])->middleware('role:admin');
    });

    // Admin language management
    Route::middleware(['role:admin'])->group(function () {
        Route::post('/languages', [SiteLanguageController::class, 'store']);
        Route::put('/languages/{siteLanguage}', [SiteLanguageController::class, 'update']);
        Route::delete('/languages/{siteLanguage}', [SiteLanguageController::class, 'destroy']);

        Route::get('/chrome/meta', [AdminLayoutVariantController::class, 'meta']);
        Route::get('/menus', [AdminMenuController::class, 'index']);
        Route::get('/menus/{menu}', [AdminMenuController::class, 'show']);
        Route::put('/menus/{menu}/items', [AdminMenuController::class, 'syncItems']);
        Route::post('/menus/{menu}/link-check', [AdminMenuController::class, 'linkCheck']);
        Route::delete('/menus/{menu}', [AdminMenuController::class, 'destroy']);

        Route::get('/layout-regions', [AdminLayoutVariantController::class, 'index']);
        Route::get('/layout-variants/{layoutVariant}', [AdminLayoutVariantController::class, 'show']);
        Route::post('/layout-regions/{layoutRegion}/variants', [AdminLayoutVariantController::class, 'store']);
        Route::put('/layout-variants/{layoutVariant}', [AdminLayoutVariantController::class, 'update']);
        Route::post('/layout-variants/{layoutVariant}/activate', [AdminLayoutVariantController::class, 'activate']);
        Route::delete('/layout-variants/{layoutVariant}', [AdminLayoutVariantController::class, 'destroy']);

        Route::get('/homepage-sections', [AdminHomepageSectionController::class, 'index']);
        Route::post('/homepage-sections', [AdminHomepageSectionController::class, 'store']);
        Route::get('/homepage-sections/{homepageSection}', [AdminHomepageSectionController::class, 'show']);
        Route::put('/homepage-sections/{homepageSection}', [AdminHomepageSectionController::class, 'update']);
        Route::put('/homepage-sections/{homepageSection}/locale', [AdminHomepageSectionController::class, 'saveLocale']);
        Route::put('/homepage-sections-reorder', [AdminHomepageSectionController::class, 'reorder']);
    });

    // Admin-only routes with full capabilities
    Route::middleware('role:admin')->prefix('admin')->group(function () {
        // Admin Dashboard
        Route::get('/dashboard-stats', [AdminController::class, 'dashboardStats']);
        
        // Comprehensive data access
        Route::get('/courses', [AdminController::class, 'getAllCourses']);
        Route::get('/users', [AdminController::class, 'getAllUsers']);
        Route::get('/enrollments', [AdminController::class, 'getAllEnrollments']);
        Route::get('/purchases', [AdminController::class, 'getAllPurchases']);
        Route::get('/quiz-attempts', [AdminController::class, 'getAllQuizAttempts']);
        
        // Bulk operations
        Route::post('/courses/bulk-operations', [AdminController::class, 'bulkCourseOperations'])->middleware('throttle:bulk')->withoutMiddleware('throttle:api');
        Route::post('/users/bulk-operations', [AdminController::class, 'bulkUserOperations'])->middleware('throttle:bulk')->withoutMiddleware('throttle:api');
        
        // System maintenance
        Route::post('/system-maintenance', [AdminController::class, 'systemMaintenance']);
    });

    // Courses (protected routes - additional functionality)
    Route::prefix('courses')->group(function () {
        Route::get('/by-instructor/{instructorId}', [CourseController::class, 'byInstructor']);
        Route::get('/{course}/stats', [CourseController::class, 'stats']);
        Route::get('/{course}/enrolled-users', [CourseController::class, 'enrolledUsers']);
        
        // Course enrollment
        Route::post('/{course}/enroll', [CourseController::class, 'enroll']);
        Route::post('/{course}/checkout', [CheckoutController::class, 'store'])->middleware('throttle:checkout');
        
        // Nested lesson routes for better REST API
        Route::get('/{course}/lessons', [LessonController::class, 'byCourse']);
        Route::post('/{course}/lessons', [LessonController::class, 'store'])->middleware('role:admin,teacher');
        Route::put('/{course}/lessons/{lesson}', [LessonController::class, 'update'])->middleware('role:admin,teacher');
        Route::delete('/{course}/lessons/{lesson}', [LessonController::class, 'destroy'])->middleware('role:admin,teacher');
        
        // Nested quiz routes for better REST API
        Route::get('/{course}/quizzes', [QuizController::class, 'byCourse']);
        Route::post('/{course}/quizzes', [QuizController::class, 'store'])->middleware('role:admin,teacher');
        
        // Admin and instructor routes
        Route::middleware('role:admin,teacher')->group(function () {
            Route::post('/', [CourseController::class, 'store']);
            Route::post('/bulk-operations', [CourseController::class, 'bulkOperations'])->middleware('throttle:bulk')->withoutMiddleware('throttle:api');
            Route::put('/{course}', [CourseController::class, 'update']);
            Route::delete('/{course}', [CourseController::class, 'destroy']);
        });
        
        // Admin-only routes (bypass ownership checks)
        Route::middleware('role:admin')->group(function () {
            Route::post('/{course}/force-enroll', [CourseController::class, 'forceEnroll']);
            Route::post('/{course}/force-publish', [CourseController::class, 'forcePublish']);
            Route::post('/{course}/force-feature', [CourseController::class, 'forceFeature']);
        });
    });

    // Lessons
    Route::prefix('lessons')->group(function () {
        Route::get('/', [LessonController::class, 'index']);
        Route::get('/by-course/{courseId}', [LessonController::class, 'byCourse']);
        Route::get('/by-type/{type}', [LessonController::class, 'byType']);
        Route::get('/{lesson}/progress', [LessonController::class, 'progress']);
        Route::post('/{lesson}/playback/start', [PlaybackLockController::class, 'start'])->middleware('throttle:playback-start');
        Route::post('/playback/heartbeat', [PlaybackLockController::class, 'heartbeat']);
        Route::get('/{lesson}/next', [LessonController::class, 'next']);
        Route::get('/{lesson}/previous', [LessonController::class, 'previous']);
        
        // Lesson progress
        Route::post('/{lesson}/progress', [LessonController::class, 'updateProgress']);
        Route::post('/{lesson}/complete', [LessonController::class, 'complete']);
        
        // Admin and instructor routes
        Route::middleware('role:admin,teacher')->group(function () {
            Route::post('/', [LessonController::class, 'store']);
            Route::put('/{lesson}', [LessonController::class, 'update']);
            Route::delete('/{lesson}', [LessonController::class, 'destroy']);
            Route::post('/reorder/{course}', [LessonController::class, 'reorder']);
        });
        
        // Admin-only routes (bypass ownership checks)
        Route::middleware('role:admin')->group(function () {
            Route::post('/{lesson}/force-publish', [LessonController::class, 'forcePublish']);
            Route::post('/{lesson}/force-complete', [LessonController::class, 'forceComplete']);
        });
    });

    // Quizzes
    Route::prefix('quizzes')->group(function () {
        Route::get('/', [QuizController::class, 'index']);
        Route::get('/by-course/{courseId}', [QuizController::class, 'byCourse']);
        Route::get('/by-lesson/{lessonId}', [QuizController::class, 'byLesson']);
        Route::get('/{quiz}/stats', [QuizController::class, 'stats']);
        Route::get('/{quiz}/grade-queue', [QuizController::class, 'gradeQueue'])->middleware('role:admin,teacher');

        // Quiz attempts
        Route::middleware('rate.limit.quiz')->group(function () {
            Route::post('/{quiz}/start', [QuizController::class, 'start']);
            Route::post('/{quiz}/submit', [QuizController::class, 'submit']);
        });
        Route::post('/{quiz}/attempts/{attempt}/autosave', [QuizController::class, 'autosave']);
        Route::post('/{quiz}/attempts/{attempt}/abandon', [QuizController::class, 'abandon']);
        Route::get('/{quiz}/attempts', [QuizController::class, 'attempts']);
        Route::get('/{quiz}/results', [QuizController::class, 'results']);

        Route::middleware('role:admin,teacher')->group(function () {
            Route::post('/', [QuizController::class, 'store']);
            Route::put('/{quiz}', [QuizController::class, 'update']);
            Route::delete('/{quiz}', [QuizController::class, 'destroy']);
            Route::post('/{quiz}/questions', [QuizController::class, 'storeQuestion']);
            Route::put('/{quiz}/questions/reorder', [QuizController::class, 'reorderQuestions']);
            Route::get('/{quiz}/export-attempts', [QuizController::class, 'exportAttempts']);
        });

        Route::middleware('role:admin')->group(function () {
            Route::post('/{quiz}/force-publish', [QuizController::class, 'forcePublish']);
            Route::post('/{quiz}/reset-attempts', [QuizController::class, 'resetAttempts']);
            Route::get('/{quiz}/all-attempts', [QuizController::class, 'getAllAttempts']);
        });
    });

    // Quiz questions & options
    Route::prefix('quiz-questions')->group(function () {
        Route::middleware('role:admin,teacher')->group(function () {
            Route::put('/{question}', [QuizController::class, 'updateQuestion']);
            Route::delete('/{question}', [QuizController::class, 'destroyQuestion']);
            Route::post('/{questionId}/options', [QuizController::class, 'storeOption']);
            Route::put('/options/{optionId}', [QuizController::class, 'updateOption']);
            Route::delete('/options/{optionId}', [QuizController::class, 'destroyOption']);
        });
    });

    Route::get('/essay-queue', [QuizController::class, 'essayQueue'])->middleware('role:admin,teacher');
    Route::post('/quiz-attempts/{attempt}/grade-essay', [QuizController::class, 'gradeEssay'])->middleware('role:admin,teacher');

    Route::put('/settings', [SettingsController::class, 'update'])->middleware('role:admin');
    Route::get('/admin/academic-year', [AcademicYearController::class, 'show'])->middleware('role:admin');
    Route::post('/admin/academic-year/start-next', [AcademicYearController::class, 'startNext'])->middleware('role:admin');
    Route::get('/admin/payments/needs-review', [AdminPaymentReviewController::class, 'needsReview'])->middleware('role:admin');
    Route::post('/admin/purchases/{purchase}/grant-review', [AdminPaymentReviewController::class, 'grant'])->middleware('role:admin');
    Route::post('/admin/purchases/{purchase}/offline-refund', [AdminPaymentReviewController::class, 'offlineRefund'])->middleware('role:admin');
    Route::post('/admin/users/{user}/reset-sessions', [AdminPaymentReviewController::class, 'resetSessions'])->middleware('role:admin');

    Route::prefix('payment-requests')->group(function () {
        Route::get('/', [PaymentRequestController::class, 'index']);
        Route::post('/bulk-review', [PaymentRequestController::class, 'bulkReview'])->middleware(['role:admin,teacher', 'throttle:bulk'])->withoutMiddleware('throttle:api');
        Route::get('/{paymentRequest}', [PaymentRequestController::class, 'show']);
        Route::post('/{paymentRequest}/approve', [PaymentRequestController::class, 'approve'])->middleware('role:admin,teacher');
        Route::post('/{paymentRequest}/reject', [PaymentRequestController::class, 'reject'])->middleware('role:admin,teacher');
        Route::post('/{paymentRequest}/release-reference', [PaymentRequestController::class, 'releaseReference'])->middleware('role:admin,teacher');
    });
    Route::post('/courses/{course}/payment-requests', [PaymentRequestController::class, 'store'])->middleware('throttle:checkout');

    Route::get('/payments/{payment}', [StudentPaymentController::class, 'show'])->whereNumber('payment');
    Route::post('/payments/{payment}/refresh', [StudentPaymentController::class, 'refresh'])->whereNumber('payment')->middleware('throttle:payment-refresh');
    Route::post('/payments/{payment}/cancel', [StudentPaymentController::class, 'cancel'])->whereNumber('payment');
    Route::get('/teacher/fawry-payments', [AdminPaymentReviewController::class, 'fawryPayments'])->middleware('role:admin,teacher');

    Route::post('/lessons/{lesson}/video/start', [VideoController::class, 'startUpload'])->middleware(['role:admin,teacher', 'throttle:uploads'])->withoutMiddleware('throttle:api');
    Route::post('/lessons/{lesson}/video/self-hosted', [VideoController::class, 'storeSelfHosted'])->middleware(['role:admin,teacher', 'large.uploads', 'throttle:uploads'])->withoutMiddleware('throttle:api');

    // Payment routes
    Route::prefix('payments')->group(function () {
        Route::post('/courses/{course}/purchase', [PaymentController::class, 'purchaseCourse']);
        Route::post('/lessons/{lesson}/purchase', [PaymentController::class, 'purchaseLesson']);
        Route::get('/purchase-history', [PaymentController::class, 'purchaseHistory']);
        Route::post('/purchases/{purchase}/refund', [PaymentController::class, 'refund']);
    });

    // Currency routes (protected routes - additional functionality)
    Route::prefix('currencies')->group(function () {
        Route::get('/settings', [CurrencyController::class, 'getSettings']);
        Route::post('/convert', [CurrencyController::class, 'convertAmount']);

        // Admin routes with fixed paths must be registered before /{currency}.
        Route::middleware('role:admin')->group(function () {
            Route::post('/', [CurrencyController::class, 'store']);
            Route::put('/settings', [CurrencyController::class, 'updateSettings']);
            Route::post('/exchange-rates', [CurrencyController::class, 'updateExchangeRate']);
            Route::post('/update-rates', [CurrencyController::class, 'updateRatesFromApi']);
            Route::post('/test-api', [CurrencyController::class, 'testApiConnection']);
            Route::get('/api-providers', [CurrencyController::class, 'getApiProviders']);
        });

        Route::get('/{currency}', [CurrencyController::class, 'show']);
        Route::get('/{currency}/exchange-rates', [CurrencyController::class, 'getExchangeRates']);

        Route::middleware('role:admin')->group(function () {
            Route::put('/{currency}', [CurrencyController::class, 'update']);
            Route::delete('/{currency}', [CurrencyController::class, 'destroy']);
        });
    });

    // Media Library routes
    Route::prefix('media')->group(function () {
        // List and search media
        Route::get('/', [MediaController::class, 'index']);
        Route::get('/statistics', [MediaController::class, 'statistics']);
        Route::get('/{id}', [MediaController::class, 'show']);
        
        // Upload media
        Route::post('/upload', [MediaController::class, 'upload'])->middleware(['large.uploads', 'throttle:uploads'])->withoutMiddleware('throttle:api');
        
        // Update media
        Route::put('/{id}', [MediaController::class, 'update']);
        Route::delete('/{id}', [MediaController::class, 'destroy']);
        
        // Bulk operations
        Route::post('/bulk-delete', [MediaController::class, 'bulkDelete'])->middleware('throttle:bulk')->withoutMiddleware('throttle:api');
        Route::post('/move-to-folder', [MediaController::class, 'moveToFolder']);
        
        // Folders
        Route::get('/folders/list', [MediaController::class, 'getFolders']);
        Route::post('/folders', [MediaController::class, 'createFolder']);
        Route::put('/folders/{id}', [MediaController::class, 'updateFolder']);
        Route::delete('/folders/{id}', [MediaController::class, 'deleteFolder']);
    });
});

// Fallback route
Route::fallback(function () {
    return response()->json([
        'success' => false,
        'message' => api_message('route_not_found')
    ], 404);
}); 