<template>
  <div>
    <PageHeader :title="$t('navigation.dashboard')" :subtitle="$t('dashboard.welcome_line', { name: authStore.user?.name || $t('roles.admin') })" />

    <div v-if="loading" role="status" :aria-label="$t('ui.loading')" class="space-y-6">
      <Skeleton h="72px" rounded="rounded-lg" />
      <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <Skeleton v-for="n in 4" :key="n" h="140px" rounded="rounded-lg" />
      </div>
    </div>

    <div v-else-if="statsError" class="panel">
      <ErrorState :message="$t('dashboard.stats_load_error')" @retry="loadStats" />
    </div>

    <div v-else class="space-y-6">
      <section :aria-label="$t('dashboard.attention')">
        <p v-if="!attentionTotal" class="flex items-center gap-2 rounded-control border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900">
          <CheckCircleIcon class="h-5 w-5 shrink-0" aria-hidden="true" />{{ $t('dashboard.all_clear') }}
        </p>
        <ul v-else class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
          <li v-for="item in attention" :key="item.key">
            <router-link
              :to="item.to"
              class="flex min-h-14 items-center gap-3 rounded-control border px-4 py-3 transition-colors"
              :class="item.count ? 'border-amber-200 bg-amber-50 hover:bg-amber-100' : 'border-slate-200 bg-white hover:bg-slate-50'"
            >
              <component :is="item.icon" class="h-5 w-5 shrink-0" :class="item.count ? 'text-amber-700' : 'text-slate-500'" aria-hidden="true" />
              <span class="min-w-0 flex-1 text-sm font-medium text-slate-900">{{ item.label }}</span>
              <span class="text-lg font-bold tabular-nums" :class="item.count ? 'text-amber-900' : 'text-slate-600'">{{ formatNumber(item.count) }}</span>
            </router-link>
          </li>
        </ul>
      </section>

      <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <article v-for="card in cards" :key="card.key" class="card flex min-w-0 flex-col">
          <router-link :to="card.to" class="group -m-2 rounded-control p-2 hover:bg-slate-50">
            <span class="flex items-center justify-between gap-2">
              <span class="text-xs font-medium text-slate-600">{{ card.label }}</span>
              <component :is="card.icon" class="h-5 w-5 text-primary-700" aria-hidden="true" />
            </span>
            <span class="mt-1 block text-3xl font-bold tabular-nums text-slate-900 group-hover:text-primary-800">{{ formatNumber(card.value) }}</span>
          </router-link>
          <p class="mt-2 flex items-center gap-1 text-xs" :class="card.delta ? 'text-emerald-700' : 'text-slate-600'">
            <ArrowTrendingUpIcon v-if="card.delta" class="h-4 w-4" aria-hidden="true" />
            {{ card.delta ? $t('dashboard.delta', { count: `\u2066+${formatNumber(card.delta)}\u2069` }) : $t('dashboard.no_delta') }}
          </p>
          <div class="mt-auto flex flex-wrap gap-x-3 pt-2 text-xs text-slate-600">
            <template v-for="detail in card.details" :key="detail.label">
              <router-link v-if="detail.to" :to="detail.to" class="inline-flex min-h-10 items-center underline-offset-2 hover:text-primary-800 hover:underline">{{ detail.label }}</router-link>
              <span v-else class="inline-flex min-h-10 items-center">{{ detail.label }}</span>
            </template>
          </div>
        </article>
      </section>

      <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
        <TrendChart :title="$t('dashboard.enrollments')" :points="stats.series?.enrollments || []" />
        <TrendChart :title="$t('dashboard.revenue')" :points="stats.series?.revenue || []" :format="(value) => formatCurrency(value, stats.currency)" />
      </div>

      <section>
        <h2 class="mb-3 text-base font-semibold text-slate-900">{{ $t('dashboard.quick_actions') }}</h2>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
          <router-link v-for="link in shortcuts" :key="link.to" :to="link.to" class="panel flex min-w-0 items-center gap-3 p-4 transition-colors hover:border-primary-300 hover:bg-primary-50">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-control bg-primary-50 text-primary-700">
              <component :is="link.icon" class="h-5 w-5" aria-hidden="true" />
            </span>
            <span class="min-w-0">
              <span class="block truncate text-sm font-semibold text-slate-900">{{ link.title }}</span>
              <span class="block truncate text-xs text-slate-600">{{ link.hint }}</span>
            </span>
          </router-link>
        </div>
      </section>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import type { RouteLocationRaw } from 'vue-router'
import {
  AcademicCapIcon, ArrowTrendingUpIcon, BookOpenIcon, CheckCircleIcon, ClipboardDocumentCheckIcon, Cog6ToothIcon, CreditCardIcon,
  DocumentTextIcon, PencilSquareIcon, PhotoIcon, RectangleStackIcon, UsersIcon,
} from '@heroicons/vue/24/outline'
import TrendChart from '@/components/admin/TrendChart.vue'
import ErrorState from '@/components/base/ErrorState.vue'
import PageHeader from '@/components/base/PageHeader.vue'
import Skeleton from '@/components/base/Skeleton.vue'
import { useQueueCounts } from '@/composables/useQueueReview'
import { dashboardAPI } from '@/services/api'
import { useAuthStore } from '@/stores/auth'
import { formatBytes, formatCurrency, formatNumber } from '@/utils/format'

const { t } = useI18n()
const authStore = useAuthStore()
const queueCounts = useQueueCounts()

const loading = ref(true)
const statsError = ref(false)
const stats = ref<Record<string, any>>({})

const n = (key: string) => Number(stats.value[key]) || 0
const count = (key: string, label: string) => `${formatNumber(n(key))} ${t(label)}`

const attention = computed(() => [
  { key: 'teachers', label: t('navigation.teacher_approvals'), count: n('pending_teacher_approvals'), icon: ClipboardDocumentCheckIcon, to: '/admin/teachers' },
  { key: 'payments', label: t('navigation.payment_requests'), count: n('pending_payment_requests'), icon: CreditCardIcon, to: '/admin/payment-requests' },
  { key: 'essays', label: t('navigation.essay_grading'), count: n('ungraded_essays'), icon: PencilSquareIcon, to: '/admin/essay-grading' },
  { key: 'drafts', label: t('dashboard.draft_courses'), count: n('draft_courses'), icon: DocumentTextIcon, to: { path: '/admin/courses', query: { status: 'draft' } } },
])
const attentionTotal = computed(() => attention.value.reduce((sum, item) => sum + item.count, 0))

const cards = computed(() => {
  const delta = (key: string) => Number(stats.value.deltas?.[key]) || 0
  const list: { key: string; label: string; value: number; delta: number; icon: any; to: string; details: { label: string; to?: RouteLocationRaw }[] }[] = [
    {
      key: 'users', label: t('dashboard.total_users'), value: n('total_users'), delta: delta('users'), icon: UsersIcon, to: '/admin/users',
      details: [
        { label: count('total_students', 'dashboard.students'), to: { path: '/admin/users', query: { role: 'student' } } },
        { label: count('total_teachers', 'dashboard.teachers'), to: { path: '/admin/users', query: { role: 'teacher' } } },
      ],
    },
    {
      key: 'courses', label: t('dashboard.total_courses'), value: n('total_courses'), delta: delta('courses'), icon: AcademicCapIcon, to: '/admin/courses',
      details: [{ label: count('total_lessons', 'dashboard.lessons') }, { label: count('total_quizzes', 'dashboard.quizzes') }],
    },
    {
      key: 'media', label: t('dashboard.media_library'), value: n('total_media'), delta: delta('media'), icon: PhotoIcon, to: '/admin/media',
      details: [
        { label: t('dashboard.files_count', { count: formatNumber(n('total_media')) }) },
        { label: t('dashboard.storage_used', { size: `\u2066${formatBytes(n('media_storage_bytes'))}\u2069` }) },
      ],
    },
    {
      key: 'subjects', label: t('navigation.subjects'), value: n('total_subjects'), delta: delta('subjects'), icon: BookOpenIcon, to: '/admin/subjects',
      details: [{ label: count('total_stages', 'dashboard.stages'), to: '/admin/educational-stages' }],
    },
  ]
  return list
})

const shortcuts = computed(() => [
  { to: '/admin/courses/create', icon: AcademicCapIcon, title: t('courses.add_course'), hint: t('dashboard.quick_courses_hint') },
  { to: '/admin/users', icon: UsersIcon, title: t('users.user_management'), hint: t('dashboard.quick_users_hint') },
  { to: '/admin/subjects', icon: BookOpenIcon, title: t('subjects.subject_management'), hint: t('dashboard.quick_subjects_hint') },
  { to: '/admin/educational-stages', icon: RectangleStackIcon, title: t('educational_stages.stage_management'), hint: t('dashboard.quick_stages_hint') },
  { to: '/admin/media', icon: PhotoIcon, title: t('media.media_library'), hint: t('dashboard.quick_media_hint') },
  { to: '/admin/settings', icon: Cog6ToothIcon, title: t('navigation.site_settings'), hint: t('dashboard.quick_settings_hint') },
])

const loadStats = async () => {
  loading.value = true
  statsError.value = false
  try {
    stats.value = (await dashboardAPI.getAdminStats({ period: '30d' })).data.data || {}
    const { pending_teacher_approvals, pending_payment_requests, ungraded_essays, draft_courses } = stats.value
    queueCounts.set({ pending_teacher_approvals, pending_payment_requests, ungraded_essays, draft_courses })
  } catch {
    statsError.value = true
  } finally {
    loading.value = false
  }
}

onMounted(loadStats)
</script>
