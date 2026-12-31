<template>
  <div>
    <div class="mb-8">
      <h1 class="text-3xl font-bold text-secondary-900">{{ $t('progress.my_progress') }}</h1>
      <p class="mt-2 text-secondary-600">{{ $t('student_app.my_progress_description') }}</p>
    </div>

    <!-- Overall Progress Summary -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
      <div class="card text-center">
        <div class="text-3xl font-bold text-primary-600 mb-2">{{ overallProgress.total_content || 0 }}</div>
        <div class="text-sm text-gray-600">{{ $t('students.total_content') }}</div>
      </div>
      <div class="card text-center">
        <div class="text-3xl font-bold text-green-600 mb-2">{{ overallProgress.completed_content || 0 }}</div>
        <div class="text-sm text-gray-600">{{ $t('students.completed') }}</div>
      </div>
      <div class="card text-center">
        <div class="text-3xl font-bold text-blue-600 mb-2">{{ overallProgress.average_score || 0 }}%</div>
        <div class="text-sm text-gray-600">{{ $t('progress.average_score') }}</div>
      </div>
      <div class="card text-center">
        <div class="text-3xl font-bold text-purple-600 mb-2">{{ overallProgress.study_hours || 0 }}</div>
        <div class="text-sm text-gray-600">{{ $t('dashboard.study_hours') }}</div>
      </div>
    </div>

    <!-- Progress Chart -->
    <div class="card mb-8">
      <h3 class="text-lg font-semibold mb-4">{{ $t('student_app.progress_overview') }}</h3>
      <div class="h-64 flex items-center justify-center bg-gray-50 rounded-lg">
        <div class="text-center">
          <svg class="w-16 h-16 text-gray-400 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
          </svg>
          <p class="text-gray-500">{{ $t('student_app.chart_coming_soon') }}</p>
        </div>
      </div>
    </div>

    <!-- Subject Progress -->
    <div class="card mb-8">
      <h3 class="text-lg font-semibold mb-4">{{ $t('progress.subject_progress') }}</h3>
      <div class="space-y-4">
        <div v-if="loading" class="text-center py-8">
          <div class="flex items-center justify-center">
            <svg class="animate-spin h-6 w-6 mr-2" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            {{ $t('student_app.loading_progress') }}
          </div>
        </div>
        
        <div v-else-if="subjectProgress.length === 0" class="text-center py-8">
          <p class="text-gray-500">{{ $t('subjects.no_subjects_found') }}</p>
        </div>
        
        <div
          v-for="subject in subjectProgress"
          :key="subject.id"
          class="border border-gray-200 rounded-lg p-4 hover:shadow-md transition-shadow"
        >
          <div class="flex items-center justify-between mb-3">
            <div>
              <h4 class="font-semibold text-gray-900">{{ subject.name }}</h4>
              <p class="text-sm text-gray-600">{{ subject.educational_stage?.name }}</p>
            </div>
            <div class="text-right">
              <div class="text-lg font-bold text-green-600">{{ subject.average_score || 0 }}%</div>
              <div class="text-sm text-gray-600">{{ $t('student_app.average') }}</div>
            </div>
          </div>
          
          <div class="mb-3">
            <div class="flex justify-between text-sm text-gray-600 mb-1">
              <span>{{ $t('courses.progress') }}</span>
              <span>{{ subject.completed_content || 0 }} / {{ subject.total_content || 0 }}</span>
            </div>
            <div class="w-full bg-gray-200 rounded-full h-2">
              <div
                class="bg-green-600 h-2 rounded-full transition-all duration-300"
                :style="{ width: `${subject.progress_percentage || 0}%` }"
              ></div>
            </div>
          </div>
          
          <div class="grid grid-cols-3 gap-4 text-sm">
            <div class="text-center">
              <div class="font-semibold text-blue-600">{{ subject.lessons_completed || 0 }}</div>
              <div class="text-gray-600">{{ $t('student_app.lessons') }}</div>
            </div>
            <div class="text-center">
              <div class="font-semibold text-purple-600">{{ subject.quizzes_completed || 0 }}</div>
              <div class="text-gray-600">{{ $t('student_app.quizzes') }}</div>
            </div>
            <div class="text-center">
              <div class="font-semibold text-orange-600">{{ subject.assignments_completed || 0 }}</div>
              <div class="text-gray-600">{{ $t('student_app.assignments') }}</div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Recent Activity -->
    <div class="card mb-8">
      <h3 class="text-lg font-semibold mb-4">{{ $t('students.recent_activity') }}</h3>
      <div class="space-y-3">
        <div v-if="recentActivity.length === 0" class="text-center py-8">
          <p class="text-gray-500">{{ $t('student_app.no_recent_activity') }}</p>
        </div>
        
        <div
          v-for="activity in recentActivity"
          :key="activity.id"
          class="flex items-center justify-between p-3 bg-gray-50 rounded-lg"
        >
          <div class="flex items-center">
            <div class="w-10 h-10 bg-primary-100 rounded-full flex items-center justify-center mr-3">
              <svg class="w-5 h-5 text-primary-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.746 0 3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
              </svg>
            </div>
            <div>
              <div class="font-medium">{{ activity.content_title }}</div>
              <div class="text-sm text-gray-600">{{ activity.subject_name }}</div>
            </div>
          </div>
          <div class="text-right">
            <div class="font-semibold" :class="activity.score >= 70 ? 'text-green-600' : 'text-red-600'">
              {{ activity.score || $t('student_app.not_available') }}%
            </div>
            <div class="text-sm text-gray-600">{{ formatDate(activity.completed_at) }}</div>
          </div>
        </div>
      </div>
    </div>

    <!-- Achievements -->
    <div class="card">
      <h3 class="text-lg font-semibold mb-4">{{ $t('progress.achievements') }}</h3>
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        <div v-if="achievements.length === 0" class="col-span-full text-center py-8">
          <p class="text-gray-500">{{ $t('student_app.no_achievements') }}</p>
        </div>
        
        <div
          v-for="achievement in achievements"
          :key="achievement.id"
          class="border border-gray-200 rounded-lg p-4 text-center"
        >
          <div class="w-16 h-16 bg-yellow-100 rounded-full flex items-center justify-center mx-auto mb-3">
            <svg class="w-8 h-8 text-yellow-600" fill="currentColor" viewBox="0 0 24 24">
              <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>
            </svg>
          </div>
          <h4 class="font-semibold text-gray-900 mb-1">{{ achievement.title }}</h4>
          <p class="text-sm text-gray-600 mb-2">{{ achievement.description }}</p>
          <div class="text-xs text-gray-500">{{ formatDate(achievement.earned_at) }}</div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { useToast } from '@/composables/useToast'
import { useI18n } from 'vue-i18n'

const { showToast } = useToast()
const { t } = useI18n()

// Reactive data
const loading = ref(false)
const overallProgress = ref<any>({})
const subjectProgress = ref<any[]>([])
const recentActivity = ref<any[]>([])
const achievements = ref<any[]>([])

// Methods
const loadProgress = async () => {
  loading.value = true
  try {
    // Simulate loading progress data
    await new Promise(resolve => setTimeout(resolve, 1000))
    
    overallProgress.value = {
      total_content: 45,
      completed_content: 32,
      average_score: 87,
      study_hours: 24
    }
    
    subjectProgress.value = [
      {
        id: 1,
        name: 'Mathematics',
        educational_stage: { name: 'Grade 10' },
        average_score: 92,
        completed_content: 12,
        total_content: 15,
        progress_percentage: 80,
        lessons_completed: 8,
        quizzes_completed: 3,
        assignments_completed: 1
      },
      {
        id: 2,
        name: 'Science',
        educational_stage: { name: 'Grade 10' },
        average_score: 85,
        completed_content: 10,
        total_content: 12,
        progress_percentage: 83,
        lessons_completed: 6,
        quizzes_completed: 3,
        assignments_completed: 1
      },
      {
        id: 3,
        name: 'English',
        educational_stage: { name: 'Grade 10' },
        average_score: 78,
        completed_content: 8,
        total_content: 10,
        progress_percentage: 80,
        lessons_completed: 5,
        quizzes_completed: 2,
        assignments_completed: 1
      }
    ]
    
    recentActivity.value = [
      {
        id: 1,
        content_title: 'Algebra Basics Quiz',
        subject_name: 'Mathematics',
        score: 95,
        completed_at: new Date().toISOString()
      },
      {
        id: 2,
        content_title: 'Chemical Reactions Lesson',
        subject_name: 'Science',
        score: 88,
        completed_at: new Date(Date.now() - 86400000).toISOString()
      },
      {
        id: 3,
        content_title: 'Grammar Review Assignment',
        subject_name: 'English',
        score: 92,
        completed_at: new Date(Date.now() - 172800000).toISOString()
      },
      {
        id: 4,
        content_title: 'Geometry Fundamentals',
        subject_name: 'Mathematics',
        score: 90,
        completed_at: new Date(Date.now() - 259200000).toISOString()
      }
    ]
    
    achievements.value = [
      {
        id: 1,
        title: 'First Steps',
        description: 'Complete your first lesson',
        earned_at: new Date(Date.now() - 604800000).toISOString()
      },
      {
        id: 2,
        title: 'Quiz Master',
        description: 'Score 90% or higher on 5 quizzes',
        earned_at: new Date(Date.now() - 259200000).toISOString()
      },
      {
        id: 3,
        title: 'Consistent Learner',
        description: 'Study for 7 consecutive days',
        earned_at: new Date(Date.now() - 86400000).toISOString()
      }
    ]
  } catch (error: any) {
    showToast(t('student_app.error_loading_progress'), 'error')
  } finally {
    loading.value = false
  }
}

const formatDate = (dateString: string) => {
  if (!dateString) return t('student_app.not_available')
  return new Date(dateString).toLocaleDateString()
}

// Lifecycle
onMounted(() => {
  loadProgress()
})
</script> 