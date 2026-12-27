<template>
  <div>
    <PageHeader :breadcrumbs="[{ label: $t('navigation.courses_management'), to: courseBasePath }, { label: $t('courses.edit_course') }]" :title="$t('courses.edit_course')" :subtitle="course ? localizedName(course, 'title') : undefined">
      <template #actions>
        <router-link :to="courseBasePath" class="btn-ghost">{{ $t('common.back') }}</router-link>
        <a
          v-if="course?.slug && course.status === 'published'"
          :href="publicCourseUrl(course.slug)"
          target="_blank"
          rel="noopener noreferrer"
          class="btn-secondary"
        >
          <ArrowTopRightOnSquareIcon class="h-5 w-5" aria-hidden="true" />{{ $t('courses.view_course') }}
        </a>
      </template>
      <template v-if="course && !loadError" #tabs>
        <div role="tablist" :aria-label="$t('courses.edit_course')" class="flex flex-wrap gap-1 border-b border-slate-200">
          <button
            v-for="tab in tabs"
            :id="`course-tab-${tab.id}`"
            :key="tab.id"
            type="button"
            role="tab"
            :aria-selected="activeTab === tab.id"
            aria-controls="course-tab-panel"
            class="-mb-px min-h-10 border-b-2 px-3 text-sm font-medium"
            :class="activeTab === tab.id ? 'border-primary-600 text-primary-700' : 'border-transparent text-slate-600 hover:text-slate-900'"
            @click="activeTab = tab.id"
          >
            {{ $t(tab.label) }}
          </button>
        </div>
      </template>
    </PageHeader>

    <div v-if="loading" class="card space-y-4" role="status" :aria-label="$t('ui.loading')">
      <Skeleton v-for="row in 6" :key="row" h="40px" />
    </div>

    <div v-else-if="loadError" class="panel">
      <ErrorState :message="$t('courses.error_loading_course')" @retry="load" />
    </div>

    <template v-else-if="course">
      <div id="course-tab-panel" role="tabpanel" :aria-labelledby="`course-tab-${activeTab}`">
        <form id="course-form" novalidate class="space-y-6" @submit.prevent="save" @input="onInput">
          <FormErrorSummary :errors="errors" />
          <CourseForm
            v-show="activeTab === 'basic'"
            v-model="form"
            :errors="errors"
            :is-teacher="isTeacher"
            :instructor="course.instructor"
            editing
          />
        </form>
        <div v-if="activeTab !== 'basic'" class="card">
          <LessonsManager v-if="activeTab === 'lessons'" :course-id="courseId" />
          <QuizzesManager v-else-if="activeTab === 'quizzes'" :course-id="courseId" />
          <PrerequisitesManager v-else-if="activeTab === 'prerequisites'" v-model:prerequisites="form.prerequisites" v-model:requirements="form.learning_objectives" />
          <FAQsManager v-else-if="activeTab === 'faqs'" v-model:faqs="form.faqs" :course-id="courseId" />
          <MediaManager v-else-if="activeTab === 'media'" v-model:thumbnail="form.thumbnail" v-model:cover="form.cover_image" />
          <SEOManager v-else-if="activeTab === 'seo'" v-model="form.seo" />
          <CourseSettingsManager
            v-else-if="activeTab === 'settings'"
            v-model:settings="form.settings"
            v-model:is-certificate-available="form.is_certificate_available"
            v-model:certificate-template="form.certificate_template"
            :course-id="courseId"
          />
        </div>
      </div>
      <SaveBar :dirty="dirty">
        <button type="button" class="btn-secondary" :disabled="saving || !dirty" @click="reset">{{ $t('common.discard') }}</button>
        <button type="submit" form="course-form" class="btn-primary" :class="{ 'btn-loading': saving }" :disabled="saving">{{ $t('common.save_changes') }}</button>
      </SaveBar>
    </template>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { useRoute } from 'vue-router'
import { ArrowTopRightOnSquareIcon } from '@heroicons/vue/24/outline'
import ErrorState from '@/components/base/ErrorState.vue'
import FormErrorSummary from '@/components/base/FormErrorSummary.vue'
import PageHeader from '@/components/base/PageHeader.vue'
import SaveBar from '@/components/base/SaveBar.vue'
import Skeleton from '@/components/base/Skeleton.vue'
import CourseForm from '@/components/course/CourseForm.vue'
import CourseSettingsManager from '@/components/course/CourseSettingsManager.vue'
import FAQsManager from '@/components/course/FAQsManager.vue'
import LessonsManager from '@/components/course/LessonsManager.vue'
import MediaManager from '@/components/course/MediaManager.vue'
import PrerequisitesManager from '@/components/course/PrerequisitesManager.vue'
import QuizzesManager from '@/components/course/QuizzesManager.vue'
import SEOManager from '@/components/course/SEOManager.vue'
import { blankCourse, courseFields, coursePayload, courseSchema, type CourseFields } from '@/composables/useCourseForm'
import { useDirtyGuard } from '@/composables/useDirtyGuard'
import { apiErrorMessage, useFormErrors } from '@/composables/useFormErrors'
import { useToast } from '@/composables/useToast'
import { coursesAPI } from '@/services/api'
import { optimizedApiService } from '@/services/optimizedApi'
import { localizedName } from '@/utils/format'
import { publicCourseUrl } from '@/utils/publicSite'

const route = useRoute()
const { t } = useI18n()
const { showToast } = useToast()
const isTeacher = route.path.startsWith('/teacher')
const courseBasePath = isTeacher ? '/teacher/courses' : '/admin/courses'
const courseId = Number(route.params.id)

const tabs = [
  { id: 'basic', label: 'courses.basic_info' },
  { id: 'lessons', label: 'courses.lessons' },
  { id: 'quizzes', label: 'courses.quizzes' },
  { id: 'prerequisites', label: 'courses.prerequisites_requirements' },
  { id: 'faqs', label: 'courses.faqs' },
  { id: 'media', label: 'courses.media' },
  { id: 'seo', label: 'courses.seo' },
  { id: 'settings', label: 'courses.settings' },
]
const activeTab = ref('basic')

const toForm = (course: any) => ({
  ...(course ? courseFields(course) : blankCourse()),
  is_certificate_available: !!course?.is_certificate_available,
  certificate_template: course?.certificate_template || '',
  thumbnail: course?.thumbnail || '',
  cover_image: course?.cover_image || '',
  prerequisites: (course?.prerequisites || []) as string[],
  learning_objectives: (course?.learning_objectives || []) as string[],
  target_audience: (course?.target_audience || []) as string[],
  faqs: (Array.isArray(course?.faqs) ? course.faqs : []) as { question: string; answer: string }[],
  seo: { meta_title: '', meta_description: '', meta_keywords: '', og_title: '', og_description: '', og_image: '', ...(course?.seo || {}) },
  settings: {
    max_students: null as number | null,
    auto_enroll: true,
    require_approval: false,
    access_duration: null as number | null,
    access_duration_unit: 'months',
    drip_content: false,
    completion_percentage: 100,
    require_quiz_pass: false,
    ...(course?.settings || {}),
  },
})

const course = ref<any>(null)
const form = ref(toForm(null))
const snapshot = ref(JSON.stringify(form.value))
const loading = ref(true)
const loadError = ref(false)
const saving = ref(false)
const dirty = computed(() => !!course.value && !loadError.value && JSON.stringify(form.value) !== snapshot.value)
useDirtyGuard(dirty)

const { errors, validate, clearError, applyServerErrors } = useFormErrors()
const onInput = (event: Event) => {
  const name = (event.target as HTMLInputElement).name
  if (name && errors.value[name]) clearError(name)
}

const load = async () => {
  loading.value = !course.value
  loadError.value = false
  try {
    const response = await coursesAPI.getById(courseId)
    course.value = response.data.data
    form.value = toForm(JSON.parse(JSON.stringify(course.value)))
    snapshot.value = JSON.stringify(form.value)
  } catch {
    loadError.value = true
  } finally {
    loading.value = false
  }
}

const reset = () => {
  form.value = JSON.parse(snapshot.value)
  clearError()
}

const filled = (items: string[]) => (items || []).filter((item) => item?.trim())

const syncedLocale = (previous: any, payload: any, field: string) => {
  const next: Record<string, string> = {}
  if (!previous[`${field}_ar`] || previous[`${field}_ar`] === previous[field]) next[`${field}_ar`] = payload[field]
  if (previous[`${field}_en`] && previous[`${field}_en`] === previous[field]) next[`${field}_en`] = payload[field]
  return next
}

const save = async () => {
  if (saving.value) return
  const schema = courseSchema(form.value as CourseFields, isTeacher)
  if (Object.keys(schema).some((key) => schema[key].some((rule) => rule((form.value as any)[key], form.value)))) activeTab.value = 'basic'
  if (!validate(form.value, schema)) return
  saving.value = true
  try {
    const payload = coursePayload(form.value)
    const previous = course.value
    await optimizedApiService.courses.update(courseId, {
      ...payload,
      ...syncedLocale(previous, payload, 'title'),
      ...syncedLocale(previous, payload, 'description'),
      faqs: payload.faqs.filter((faq) => faq.question?.trim() || faq.answer?.trim()),
      prerequisites: filled(payload.prerequisites),
      learning_objectives: filled(payload.learning_objectives),
      target_audience: filled(payload.target_audience),
    })
    snapshot.value = JSON.stringify(form.value)
    showToast(t('courses.course_updated_successfully'), 'success')
    await load()
  } catch (error) {
    if (applyServerErrors(error)) activeTab.value = errors.value.seo ? 'seo' : errors.value.settings ? 'settings' : 'basic'
    else showToast(apiErrorMessage(error, t('courses.error_updating_course')), 'error')
  } finally {
    saving.value = false
  }
}

onMounted(load)
</script>
