<template>
  <div>
    <PageHeader :title="$t('courses.management')" :subtitle="$t('courses.manage_courses_description')">
      <template #actions>
        <button
          v-if="showDemoSeed && !isTeacherView"
          type="button"
          class="btn-secondary"
          :class="{ 'btn-loading': generatingDemo }"
          :disabled="generatingDemo"
          @click="generateDemoCourses"
        >
          {{ generatingDemo ? $t('courses.generating_demo') : $t('courses.generate_demo_courses') }}
        </button>
        <router-link :to="`${courseBasePath}/create`" class="btn-primary">
          <PlusIcon class="h-5 w-5" aria-hidden="true" />{{ $t('courses.add_course') }}
        </router-link>
      </template>
    </PageHeader>

    <FilterBar
      v-model:search="search"
      :search-label="$t('courses.search_courses_placeholder')"
      :searching="loading"
      :chips="chips"
      :count="total"
      @clear="clear"
      @remove="removeFilter"
    >
      <FilterSelect v-if="!isTeacherView" v-model="filters.instructor_id" :label="$t('courses.instructor')" :options="instructorOptions" :all-label="$t('courses.all_teachers')" />
      <FilterSelect v-model="filters.educational_stage_id" :label="$t('courses.educational_stage')" :options="stageOptions" :all-label="$t('courses.all_stages')" />
      <FilterSelect v-model="filters.subject_id" :label="$t('courses.subject')" :options="subjectOptions" :all-label="$t('courses.all_subjects')" />
      <FilterSelect v-model="filters.status" :label="$t('common.status')" :options="statusOptions" :all-label="$t('courses.all_statuses')" />
      <FilterSelect v-model="filters.pricing_type" :label="$t('courses.pricing_type')" :options="pricingOptions" :all-label="$t('courses.all_pricing_types')" />
    </FilterBar>

    <DataTable
      v-model:selected="selected"
      v-model:sort="sort"
      :columns="columns"
      :rows="rows"
      :loading="loading"
      :error="error"
      selectable
      :row-label="title"
      @retry="load"
    >
      <template v-if="selectedRows.length" #toolbar>
        <BulkBar :names="selectedRows.map(title)" :total="rows.length" @clear="selected = []">
          <RowActions :label="$t('users.bulk_actions')" :trigger-label="$t('users.bulk_actions')" :disabled="busy" :actions="bulkActions" />
        </BulkBar>
      </template>
      <template #empty>
        <EmptyState :variant="filtered ? 'no-results' : 'empty'" :entity="$t('ui.entities.courses')" @clear="clear">
          <template v-if="!filtered" #action>
            <router-link :to="`${courseBasePath}/create`" class="btn-secondary">{{ $t('courses.add_course') }}</router-link>
          </template>
        </EmptyState>
      </template>
      <template #cell-title="{ row }">
        <div class="flex min-w-0 items-center gap-3">
          <img v-if="row.thumbnail" :src="row.thumbnail" alt="" class="h-10 w-10 shrink-0 rounded-control object-cover" />
          <span v-else class="flex h-10 w-10 shrink-0 items-center justify-center rounded-control bg-slate-100" aria-hidden="true">
            <BookOpenIcon class="h-5 w-5 text-slate-500" />
          </span>
          <div class="min-w-0">
            <BilingualName :record="row" field="title" />
            <span v-if="row.is_featured" class="chip chip-info mt-1">{{ $t('courses.featured') }}</span>
          </div>
        </div>
      </template>
      <template #cell-instructor="{ row }">{{ row.instructor?.name || '—' }}</template>
      <template #cell-subject="{ row }">
        <p>{{ localizedName(row.subject) || '—' }}</p>
        <p class="text-xs text-slate-600">{{ localizedName(row.educational_stage) }}</p>
      </template>
      <template #cell-price="{ row }">
        <span v-if="row.pricing_type === 'free'">{{ $t('courses.free') }}</span>
        <template v-else-if="row.sale_price && Number(row.sale_price) < Number(row.price)">
          <span>{{ money(row, row.sale_price) }}</span>
          <span class="mx-1 text-slate-400" aria-hidden="true">·</span>
          <span class="text-xs text-slate-600 line-through">{{ money(row, row.price) }}</span>
        </template>
        <span v-else>{{ money(row, row.price) }}</span>
      </template>
      <template #cell-status="{ row }"><PublishChip :status="row.status" /></template>
      <template #cell-students_count="{ row }">{{ formatNumber(row.students_count || 0) }}</template>
      <template #cell-created_at="{ row }">{{ formatDate(row.created_at) }}</template>
      <template #actions="{ row }"><RowActions :label="title(row)" :actions="actionsFor(row)" /></template>
      <template #footer><Pagination v-model:page="page" v-model:per-page="perPage" :last-page="lastPage" /></template>
    </DataTable>
  </div>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { useRouter } from 'vue-router'
import { ArchiveBoxIcon, BookOpenIcon, CheckCircleIcon, EyeIcon, EyeSlashIcon, PencilSquareIcon, PlusIcon, StarIcon, TrashIcon } from '@heroicons/vue/24/outline'
import EmptyState from '@/components/EmptyState.vue'
import BilingualName from '@/components/base/BilingualName.vue'
import BulkBar from '@/components/base/BulkBar.vue'
import DataTable, { type Column } from '@/components/base/DataTable.vue'
import FilterBar from '@/components/base/FilterBar.vue'
import FilterSelect from '@/components/base/FilterSelect.vue'
import PageHeader from '@/components/base/PageHeader.vue'
import Pagination from '@/components/base/Pagination.vue'
import PublishChip from '@/components/base/PublishChip.vue'
import RowActions, { type RowAction } from '@/components/base/RowActions.vue'
import { CACHE_INVALIDATION_RULES } from '@/composables/useCache'
import { apiErrorMessage } from '@/composables/useFormErrors'
import { filterChips, useListQuery } from '@/composables/useListQuery'
import { toOptions, useLookup } from '@/composables/useReferenceCrud'
import { confirmAction, confirmDelete } from '@/composables/useSwal'
import { useToast } from '@/composables/useToast'
import { coursesAPI, educationalStagesAPI, subjectsAPI, usersAPI } from '@/services/api'
import { optimizedApiService } from '@/services/optimizedApi'
import { useAuthStore } from '@/stores/auth'
import { formatCurrency, formatDate, formatNumber, localizedName } from '@/utils/format'
import { courseTranslationsPayload } from '@/utils/translationPayload'
import { publicCourseUrl } from '@/utils/publicSite'

const { t, locale } = useI18n()
const { showToast } = useToast()
const router = useRouter()
const authStore = useAuthStore()
const isTeacherView = computed(() => authStore.isTeacher)
const courseBasePath = computed(() => (isTeacherView.value ? '/teacher/courses' : '/admin/courses'))
const showDemoSeed = import.meta.env.DEV
const generatingDemo = ref(false)
const busy = ref(false)

const { items: instructors } = useLookup(() =>
  isTeacherView.value ? Promise.resolve({ data: [] }) : usersAPI.getAll({ role: 'teacher', per_page: 100, sort_by: 'name', sort_order: 'asc' }),
)
const { items: stages } = useLookup(educationalStagesAPI.getAll)
const { items: subjects } = useLookup(subjectsAPI.getAll)

const { search, filters, page, perPage, sort, rows, total, lastPage, loading, error, selected, selectedRows, filtered, load, clear, removeFilter } = useListQuery({
  filters: { instructor_id: '', educational_stage_id: '', subject_id: '', status: '', pricing_type: '' },
  fetch: (params) => coursesAPI.getAll({ ...params, mine: isTeacherView.value ? 1 : undefined, exclude_description: 1 }),
  sortable: ['title', 'price', 'status', 'students_count', 'created_at'],
})

const title = (row: any) => localizedName(row, 'title')
const money = (row: any, value: any) => formatCurrency(value, row.currency?.code || 'EGP')

const instructorOptions = computed(() => instructors.value.map((user) => ({ value: user.id, label: user.name })))
const stageOptions = computed(() => toOptions(stages.value))
const subjectOptions = computed(() => toOptions(subjects.value))
const statusOptions = computed(() => ['draft', 'published', 'archived'].map((value) => ({ value, label: t(`common.${value}`) })))
const pricingOptions = computed(() => ['free', 'paid'].map((value) => ({ value, label: t(`courses.${value}`) })))
const chips = computed(() =>
  filterChips(filters, {
    instructor_id: [t('courses.instructor'), instructorOptions.value],
    educational_stage_id: [t('courses.educational_stage'), stageOptions.value],
    subject_id: [t('courses.subject'), subjectOptions.value],
    status: [t('common.status'), statusOptions.value],
    pricing_type: [t('courses.pricing_type'), pricingOptions.value],
  }),
)

const columns = computed<Column[]>(() => [
  { key: 'title', label: t('courses.course'), sortable: true },
  ...(isTeacherView.value ? [] : [{ key: 'instructor', label: t('courses.instructor'), hideBelowLg: true }]),
  { key: 'subject', label: t('courses.subject'), hideBelowLg: true },
  { key: 'price', label: t('courses.price'), sortable: true },
  { key: 'status', label: t('common.status'), sortable: true },
  { key: 'students_count', label: t('courses.students'), sortable: true, align: 'end' },
  { key: 'created_at', label: t('common.created_at'), sortable: true, hideBelowLg: true },
])

const deleteCourse = async (course: any) => {
  if (!(await confirmDelete(title(course)))) return
  try {
    await optimizedApiService.courses.delete(course.id)
    showToast(t('courses.delete_success'), 'success')
    await load()
  } catch (err) {
    showToast(apiErrorMessage(err, t('courses.delete_error')), 'error')
  }
}

const setPublishState = async (course: any, action: 'publish' | 'unpublish') => {
  if (busy.value) return
  busy.value = true
  try {
    await coursesAPI.bulkOperations({ action, course_ids: [course.id] })
    optimizedApiService.invalidateCache([...CACHE_INVALIDATION_RULES.COURSE_UPDATED])
    showToast(t('courses.bulk_done', { count: 1 }), 'success')
    await load()
  } catch (err) {
    showToast(apiErrorMessage(err, t('courses.bulk_action_error')), 'error')
  } finally {
    busy.value = false
  }
}

const actionsFor = (course: any): RowAction[] => [
  { key: 'edit', label: t('common.edit'), icon: PencilSquareIcon, onSelect: () => router.push(`${courseBasePath.value}/${course.id}/edit`) },
  { key: 'view', label: t('courses.view_course'), icon: EyeIcon, href: publicCourseUrl(course.slug), hidden: course.status !== 'published' || !course.slug },
  { key: 'publish', label: t('courses.bulk_publish'), icon: CheckCircleIcon, hidden: course.status === 'published', onSelect: () => setPublishState(course, 'publish') },
  { key: 'unpublish', label: t('courses.bulk_unpublish'), icon: EyeSlashIcon, hidden: course.status !== 'published', onSelect: () => setPublishState(course, 'unpublish') },
  { key: 'delete', label: t('common.delete'), icon: TrashIcon, danger: true, onSelect: () => deleteCourse(course) },
]

const bulk = async (action: string) => {
  const targets = selectedRows.value
  if (!targets.length || busy.value) return
  if (action === 'delete' || action === 'archive') {
    const result = await confirmAction({
      title: t(`courses.bulk_${action}_confirm`, { count: targets.length }),
      text: targets.map(title).join(locale.value === 'ar' ? '، ' : ', '),
      confirmText: action === 'delete' ? undefined : t('courses.bulk_archive'),
      confirmColor: action === 'delete' ? 'red' : 'warning',
    })
    if (!result.isConfirmed) return
  }
  busy.value = true
  try {
    const response = await coursesAPI.bulkOperations({ action, course_ids: targets.map((row) => row.id) })
    optimizedApiService.invalidateCache([...CACHE_INVALIDATION_RULES.COURSE_UPDATED])
    showToast(t('courses.bulk_done', { count: response.data.data.affected_count }), 'success')
    await load()
  } catch (err) {
    showToast(apiErrorMessage(err, t('courses.bulk_action_error')), 'error')
  } finally {
    busy.value = false
  }
}

const bulkActions = computed<RowAction[]>(() => [
  { key: 'publish', label: t('courses.bulk_publish'), icon: CheckCircleIcon, onSelect: () => bulk('publish') },
  { key: 'unpublish', label: t('courses.bulk_unpublish'), icon: EyeSlashIcon, onSelect: () => bulk('unpublish') },
  { key: 'archive', label: t('courses.bulk_archive'), icon: ArchiveBoxIcon, onSelect: () => bulk('archive') },
  { key: 'feature', label: t('courses.bulk_feature'), icon: StarIcon, hidden: isTeacherView.value, onSelect: () => bulk('feature') },
  { key: 'unfeature', label: t('courses.bulk_unfeature'), icon: StarIcon, hidden: isTeacherView.value, onSelect: () => bulk('unfeature') },
  { key: 'delete', label: t('courses.bulk_delete'), icon: TrashIcon, danger: true, onSelect: () => bulk('delete') },
])

const generateDemoCourses = async () => {
  const result = await confirmAction({
    title: t('courses.generate_demo_courses'),
    text: t('courses.generate_demo_courses_confirm'),
    icon: 'question',
    confirmText: t('common.yes'),
    cancelText: t('common.no'),
  })
  if (!result.isConfirmed) return

  const firstTeacher = instructors.value[0]
  const firstStage = stages.value[0]
  const firstSubject = subjects.value[0]
  if (!firstTeacher || !firstStage || !firstSubject) {
    showToast(t('courses.demo_courses_error'), 'error')
    return
  }

  const schoolTypeId = firstStage.school_types?.[0]?.id || firstSubject.school_types?.[0]?.id
  const levelId = firstSubject.levels?.[0]?.id
  if (!schoolTypeId || !levelId) {
    showToast(t('courses.demo_courses_error'), 'error')
    return
  }

  const demoCourses = [
    {
      title: 'أساسيات البرمجة بلغة Python',
      title_en: 'Python Programming Fundamentals',
      description: 'دورة شاملة لتعلم أساسيات البرمجة باستخدام لغة Python من الصفر حتى الاحتراف',
      description_en: 'Comprehensive course to learn Python programming from scratch to proficiency',
      prerequisites: ['معرفة أساسية باستخدام الحاسوب، لا يشترط خبرة برمجية سابقة'],
      learning_objectives: ['فهم أساسيات البرمجة، إتقان بناء الجمل في Python، القدرة على كتابة برامج بسيطة'],
      instructor_id: firstTeacher.id,
      educational_stage_id: firstStage.id,
      school_type_id: schoolTypeId,
      level_id: levelId,
      subject_id: firstSubject.id,
      language_code: 'ar',
      price: 99.99,
      pricing_type: 'paid',
      duration_hours: 20,
      status: 'published',
      is_featured: true
    },
    {
      title: 'تطوير تطبيقات الويب الحديثة',
      title_en: 'Modern Web Development',
      description: 'تعلم بناء تطبيقات ويب تفاعلية باستخدام HTML, CSS, JavaScript, و Vue.js',
      description_en: 'Learn to build interactive web applications using HTML, CSS, JavaScript, and Vue.js',
      prerequisites: ['معرفة أساسية بـ HTML و CSS'],
      learning_objectives: ['إنشاء صفحات ويب متجاوبة، استخدام JavaScript بكفاءة، بناء تطبيقات Vue.js'],
      instructor_id: firstTeacher.id,
      educational_stage_id: firstStage.id,
      school_type_id: schoolTypeId,
      level_id: levelId,
      subject_id: firstSubject.id,
      language_code: 'ar',
      price: 149.99,
      pricing_type: 'paid',
      duration_hours: 30,
      status: 'published',
      is_featured: true
    },
    {
      title: 'تصميم قواعد البيانات المتقدم',
      title_en: 'Advanced Database Design',
      description: 'دورة متقدمة في تصميم وإدارة قواعد البيانات باستخدام MySQL و PostgreSQL',
      description_en: 'Advanced course in database design and management using MySQL and PostgreSQL',
      prerequisites: ['معرفة أساسية بـ SQL'],
      learning_objectives: ['تصميم قواعد بيانات فعالة، تحسين الأداء، إدارة البيانات الضخمة'],
      instructor_id: firstTeacher.id,
      educational_stage_id: firstStage.id,
      school_type_id: schoolTypeId,
      level_id: levelId,
      subject_id: firstSubject.id,
      language_code: 'ar',
      price: 0,
      pricing_type: 'free',
      duration_hours: 15,
      status: 'published',
      is_featured: false
    },
    {
      title: 'أمن المعلومات والحماية السيبرانية',
      title_en: 'Information Security & Cybersecurity',
      description: 'تعلم أساسيات أمن المعلومات وحماية الأنظمة من الهجمات السيبرانية',
      description_en: 'Learn information security fundamentals and protect systems from cyber attacks',
      prerequisites: ['معرفة أساسية بالشبكات وأنظمة التشغيل'],
      learning_objectives: ['فهم التهديدات الأمنية، تطبيق معايير الحماية، اكتشاف الثغرات'],
      instructor_id: firstTeacher.id,
      educational_stage_id: firstStage.id,
      school_type_id: schoolTypeId,
      level_id: levelId,
      subject_id: firstSubject.id,
      language_code: 'ar',
      price: 199.99,
      pricing_type: 'paid',
      duration_hours: 25,
      status: 'draft',
      is_featured: false
    }
  ]

  generatingDemo.value = true
  const results = await Promise.allSettled(demoCourses.map(({ title, title_en, description, description_en, ...course }) =>
    optimizedApiService.courses.create({
      ...course,
      translations: courseTranslationsPayload({ title, title_en, description, description_en }),
    }),
  ))
  generatingDemo.value = false
  const count = results.filter((outcome) => outcome.status === 'fulfilled').length
  showToast(count ? t('courses.demo_courses_success', { count }) : t('courses.demo_courses_error'), count ? 'success' : 'error')
  if (count) await load()
}
</script>
