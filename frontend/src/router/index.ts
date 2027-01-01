import { createRouter, createWebHistory, type NavigationGuardNext } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { i18n } from '@/i18n'
import { openStudentArea, studentPublicPath } from '@/utils/publicSite'
import LoginView from '@/views/LoginView.vue'

import { applyRouteDocumentTitle } from '@/lib/brandTitle'

const redirectHome = (authStore: ReturnType<typeof useAuthStore>, next: NavigationGuardNext) => {
  if (authStore.isAdmin) {
    next('/admin/dashboard')
  } else if (authStore.isTeacher) {
    next(authStore.user?.approval_status === 'pending' ? '/teacher/pending' : '/teacher/dashboard')
  } else if (authStore.isStudent) {
    openStudentArea()
  } else {
    next('/login')
  }
}

const router = createRouter({
  history: createWebHistory('/dashboard/'),
  routes: [
    {
      path: '/',
      redirect: '/login'
    },
    {
      path: '/login',
      name: 'login',
      component: LoginView,
      meta: { requiresGuest: true, titleKey: 'auth.sign_in' }
    },
    {
      path: '/register',
      name: 'register',
      component: () => import('@/views/RegisterView.vue'),
      meta: { requiresGuest: true }
    },
    {
      path: '/forgot-password',
      name: 'forgot-password',
      component: () => import('@/views/ForgotPasswordView.vue'),
      meta: { requiresGuest: true }
    },
    {
      path: '/reset-password',
      name: 'reset-password',
      component: () => import('@/views/ResetPasswordView.vue'),
      meta: { requiresGuest: true }
    },
    // Admin routes
    {
      path: '/admin',
      component: () => import('@/layouts/AdminLayout.vue'),
      meta: { requiresAuth: true, requiresAdmin: true },
      children: [
        {
          path: '',
          redirect: '/admin/dashboard'
        },
        {
          path: 'dashboard',
          name: 'admin-dashboard',
          component: () => import('@/views/admin/DashboardView.vue'),
          meta: { titleKey: 'navigation.dashboard' }
        },
        {
          path: 'users',
          name: 'admin-users',
          component: () => import('@/views/admin/UsersView.vue'),
          meta: { titleKey: 'navigation.users' }
        },
        {
          path: 'educational-stages',
          name: 'admin-educational-stages',
          component: () => import('@/views/admin/EducationalStagesView.vue'),
          meta: { titleKey: 'navigation.educational_stages' }
        },
        {
          path: 'educational-paths',
          name: 'admin-educational-paths',
          component: () => import('@/views/admin/EducationalPathsView.vue'),
          meta: { titleKey: 'navigation.educational_paths' }
        },
        {
          path: 'school-types',
          name: 'admin-school-types',
          component: () => import('@/views/admin/SchoolTypesView.vue'),
          meta: { titleKey: 'navigation.school_types' }
        },
        {
          path: 'subjects',
          name: 'admin-subjects',
          component: () => import('@/views/admin/SubjectsView.vue'),
          meta: { titleKey: 'navigation.subjects' }
        },
        {
          path: 'content',
          name: 'admin-content',
          component: () => import('@/views/admin/ContentView.vue'),
          meta: { titleKey: 'navigation.content' }
        },
        {
          path: 'levels',
          name: 'admin-levels',
          component: () => import('@/views/admin/LevelsManagementView.vue'),
          meta: { titleKey: 'navigation.levels_management' }
        },
        {
          path: 'courses',
          name: 'admin-courses',
          component: () => import('@/views/admin/CoursesManagementView.vue'),
          meta: { titleKey: 'navigation.courses_management' }
        },
        {
          path: 'courses/create',
          name: 'admin-course-create',
          component: () => import('@/views/admin/CourseCreateView.vue'),
          meta: { titleKey: 'courses.add_course' }
        },
        {
          path: 'courses/:id/edit',
          name: 'admin-course-edit',
          component: () => import('@/views/admin/CourseEditView.vue'),
          meta: { titleKey: 'courses.edit_course' }
        },
        {
          path: 'currencies',
          name: 'admin-currencies',
          component: () => import('@/views/admin/CurrencyManagementView.vue'),
          meta: { titleKey: 'navigation.currencies_management' }
        },
        {
          path: 'media',
          name: 'admin-media',
          component: () => import('@/views/admin/MediaLibraryView.vue'),
          meta: { titleKey: 'navigation.media_library' }
        },
        {
          path: 'language-settings',
          name: 'admin-language-settings',
          component: () => import('@/views/admin/LanguageSettingsView.vue'),
          meta: { titleKey: 'navigation.language_settings' }
        },
        {
          path: 'essay-grading',
          name: 'admin-essay-grading',
          component: () => import('@/views/admin/EssayGradingQueue.vue'),
          meta: { titleKey: 'navigation.essay_grading' }
        },
        {
          path: 'teachers',
          name: 'admin-teachers',
          component: () => import('@/views/admin/TeacherApprovalsView.vue'),
          meta: { titleKey: 'navigation.teacher_approvals' }
        },
        {
          path: 'settings',
          name: 'admin-settings',
          component: () => import('@/views/admin/SiteSettingsView.vue'),
          meta: { titleKey: 'navigation.site_settings' }
        },
        {
          path: 'menus',
          name: 'admin-menus',
          component: () => import('@/views/admin/MenusView.vue'),
          meta: { titleKey: 'navigation.menus' }
        },
        {
          path: 'homepage',
          name: 'admin-homepage',
          component: () => import('@/views/admin/HomepageView.vue'),
          meta: { titleKey: 'navigation.homepage' }
        },
        {
          path: 'chrome/header',
          name: 'admin-chrome-header',
          component: () => import('@/views/admin/LayoutChromeView.vue'),
          props: { regionKey: 'header' },
          meta: { titleKey: 'navigation.header_chrome' }
        },
        {
          path: 'chrome/footer',
          name: 'admin-chrome-footer',
          component: () => import('@/views/admin/LayoutChromeView.vue'),
          props: { regionKey: 'footer' },
          meta: { titleKey: 'navigation.footer_chrome' }
        },
        {
          path: 'payment-requests',
          name: 'admin-payment-requests',
          component: () => import('@/views/PaymentRequestsView.vue'),
          meta: { titleKey: 'navigation.payment_requests' }
        },
        {
          path: ':pathMatch(.*)*',
          name: 'admin-not-found',
          component: () => import('@/views/admin/AdminNotFoundView.vue'),
          meta: { titleKey: 'errors.page_not_found' }
        }
      ]
    },
    // Teacher routes
    {
      path: '/teacher',
      component: () => import('@/layouts/TeacherLayout.vue'),
      meta: { requiresAuth: true, requiresTeacher: true },
      children: [
        {
          path: '',
          redirect: '/teacher/dashboard'
        },
        {
          path: 'dashboard',
          name: 'teacher-dashboard',
          component: () => import('@/views/teacher/DashboardView.vue')
        },
        {
          path: 'subjects',
          name: 'teacher-subjects',
          component: () => import('@/views/teacher/SubjectsView.vue')
        },
        {
          path: 'content',
          name: 'teacher-content',
          component: () => import('@/views/admin/ContentView.vue')
        },
        {
          path: 'students',
          name: 'teacher-students',
          component: () => import('@/views/teacher/StudentsView.vue')
        },
        {
          path: 'courses',
          name: 'teacher-courses',
          component: () => import('@/views/admin/CoursesManagementView.vue')
        },
        {
          path: 'courses/create',
          name: 'teacher-course-create',
          component: () => import('@/views/admin/CourseCreateView.vue')
        },
        {
          path: 'courses/:id/edit',
          name: 'teacher-course-edit',
          component: () => import('@/views/admin/CourseEditView.vue')
        },
        {
          path: 'media',
          name: 'teacher-media',
          component: () => import('@/views/admin/MediaLibraryView.vue')
        },
        {
          path: 'payment-requests',
          name: 'teacher-payment-requests',
          component: () => import('@/views/PaymentRequestsView.vue')
        },
        {
          path: 'essay-grading',
          name: 'teacher-essay-grading',
          component: () => import('@/views/admin/EssayGradingQueue.vue'),
          meta: { titleKey: 'navigation.essay_grading' }
        },
        {
          path: 'pending',
          name: 'teacher-pending',
          component: () => import('@/views/teacher/PendingApprovalView.vue')
        }
      ]
    },
    // Student routes
    {
      path: '/student',
      component: () => import('@/layouts/StudentLayout.vue'),
      meta: { requiresAuth: true, requiresStudent: true },
      children: [
        {
          path: '',
          redirect: '/student/dashboard'
        },
        {
          path: 'dashboard',
          name: 'student-dashboard',
          component: () => import('@/views/student/DashboardView.vue')
        },
        {
          path: 'subjects',
          name: 'student-subjects',
          component: () => import('@/views/student/SubjectsView.vue')
        },
        {
          path: 'content',
          name: 'student-content',
          component: () => import('@/views/student/ContentView.vue')
        },
        {
          path: 'progress',
          name: 'student-progress',
          component: () => import('@/views/student/ProgressView.vue')
        },
        {
          path: 'courses',
          name: 'student-courses',
          component: () => import('@/views/student/CoursesView.vue')
        },
        {
          path: 'courses/:id',
          name: 'student-course-details',
          component: () => import('@/views/student/CourseDetailsView.vue')
        },
        {
          path: 'lessons/:id',
          name: 'student-lesson',
          component: () => import('@/views/student/LessonView.vue')
        },
        {
          path: 'quizzes/:id',
          name: 'student-quiz',
          component: () => import('@/views/student/QuizView.vue')
        },
        {
          path: 'quiz-results/:id',
          name: 'student-quiz-results',
          component: () => import('@/views/student/QuizResultsView.vue')
        }
      ]
    },
    // General dashboard (fallback)
    {
      path: '/setup',
      name: 'setup',
      component: () => import('@/views/SetupView.vue')
    },
    {
      path: '/dashboard',
      name: 'dashboard',
      component: () => import('@/views/DashboardView.vue'),
      meta: { requiresAuth: true }
    },
    // Public pages
    {
      path: '/about',
      name: 'about',
      component: () => import('@/views/AboutView.vue')
    },
    {
      path: '/teachers',
      name: 'teachers',
      component: () => import('@/views/TeachersView.vue')
    },
    {
      path: '/contact',
      name: 'contact',
      component: () => import('@/views/ContactView.vue')
    },
    {
      path: '/help',
      name: 'help',
      component: () => import('@/views/HelpView.vue')
    },
    {
      path: '/privacy',
      name: 'privacy',
      component: () => import('@/views/PrivacyView.vue')
    },
    {
      path: '/terms',
      name: 'terms',
      component: () => import('@/views/TermsView.vue')
    },
    {
      path: '/faq',
      name: 'faq',
      component: () => import('@/views/FAQView.vue')
    },
    // 404 page
    {
      path: '/:pathMatch(.*)*',
      name: 'not-found',
      component: () => import('@/views/NotFoundView.vue')
    }
  ]
})

// Navigation guards
router.beforeEach(async (to, from, next) => {
  const authStore = useAuthStore()
  
  // Initialize auth if not already done
  if (!authStore.isAuthenticated) {
    authStore.initializeAuth()
    if (authStore.token && !authStore.user) {
      await authStore.fetchProfile()
    }
  }

  if (authStore.isAuthenticated && authStore.isTeacher) {
    await authStore.fetchProfile()
  }

  // Routes that require authentication
  if (to.meta.requiresAuth && !authStore.isAuthenticated) {
    next('/login')
    return
  }

  if (to.meta.requiresAdmin && !authStore.isAdmin) {
    redirectHome(authStore, next)
    return
  }

  if (to.meta.requiresTeacher && !authStore.isTeacher) {
    redirectHome(authStore, next)
    return
  }

  if (authStore.isTeacher && authStore.user?.approval_status === 'pending' && to.name !== 'teacher-pending') {
    next('/teacher/pending')
    return
  }

  if (authStore.isTeacher && authStore.user?.approval_status !== 'pending' && to.name === 'teacher-pending') {
    next('/teacher/dashboard')
    return
  }

  // Routes that require student role
  if (to.meta.requiresStudent && !authStore.isStudent) {
    redirectHome(authStore, next)
    return
  }

  if (authStore.isStudent && to.path.startsWith('/student')) {
    openStudentArea(studentPublicPath(to.path))
    return
  }

  // Routes that require guest (not authenticated)
  if (to.meta.requiresGuest && authStore.isAuthenticated) {
    redirectHome(authStore, next)
    return
  }

  next()
})

router.afterEach((to) => {
  const titleKey = [...to.matched].reverse().find((record) => record.meta.titleKey)?.meta.titleKey as string | undefined
  const page = titleKey ? String(i18n.global.t(titleKey)) : ''
  applyRouteDocumentTitle(page)
})

export default router
