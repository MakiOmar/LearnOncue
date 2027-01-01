<template>
  <div>
    <PageHeader :breadcrumbs="[{ label: $t('navigation.courses_management'), to: courseBasePath }, { label: $t('courses.create_course') }]" :title="$t('courses.create_course')" :subtitle="$t('courses.create_course_description')">
      <template #actions>
        <router-link :to="courseBasePath" class="btn-ghost">{{ $t('common.cancel') }}</router-link>
      </template>
    </PageHeader>

    <form novalidate class="space-y-6" @submit.prevent="save()" @input="onInput">
      <FormErrorSummary :errors="errors" />
      <CourseForm v-model="form" :errors="errors" :is-teacher="isTeacher" />
      <div class="card">
        <MediaManager
          v-model:thumbnail="form.thumbnail"
          v-model:cover="form.cover_image"
          v-model:thumbnail-alt="form.thumbnail_alt"
          :show-cover="false"
        />
      </div>
      <SaveBar :dirty="dirty">
        <button v-if="form.status !== 'draft'" type="button" class="btn-secondary" :disabled="saving" @click="save('draft')">
          {{ $t('courses.save_as_draft') }}
        </button>
        <button type="submit" class="btn-primary" :class="{ 'btn-loading': saving }" :disabled="saving">{{ $t('courses.create_course') }}</button>
      </SaveBar>
    </form>
  </div>
</template>

<script setup lang="ts">
import { computed, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { useRouter } from 'vue-router'
import FormErrorSummary from '@/components/base/FormErrorSummary.vue'
import PageHeader from '@/components/base/PageHeader.vue'
import SaveBar from '@/components/base/SaveBar.vue'
import CourseForm from '@/components/course/CourseForm.vue'
import MediaManager from '@/components/course/MediaManager.vue'
import { blankCourse, coursePayload, courseSchema } from '@/composables/useCourseForm'
import { activeSiteLocaleCodes } from '@/composables/useSiteLanguages'
import { useDirtyGuard } from '@/composables/useDirtyGuard'
import { apiErrorMessage, useFormErrors } from '@/composables/useFormErrors'
import { useToast } from '@/composables/useToast'
import { optimizedApiService } from '@/services/optimizedApi'
import { useAuthStore } from '@/stores/auth'

const router = useRouter()
const { t, locale } = useI18n()
const { showToast } = useToast()
const auth = useAuthStore()
const isTeacher = computed(() => auth.isTeacher)
const courseBasePath = computed(() => (isTeacher.value ? '/teacher/courses' : '/admin/courses'))

const initial = blankCourse(locale.value)
if (isTeacher.value) initial.instructor_id = auth.user?.id ?? ''
const form = ref({ ...initial })
const snapshot = ref(JSON.stringify(initial))
const dirty = computed(() => JSON.stringify(form.value) !== snapshot.value)
useDirtyGuard(dirty)

const saving = ref(false)
const { errors, validate, clearError, applyServerErrors } = useFormErrors()
const onInput = (event: Event) => {
  const name = (event.target as HTMLInputElement).name
  if (name && errors.value[name]) clearError(name)
}

const save = async (status?: string) => {
  if (saving.value || !validate(form.value, courseSchema(form.value, isTeacher.value))) return
  saving.value = true
  try {
    const payload = coursePayload(
      { ...form.value, status: status || form.value.status },
      activeSiteLocaleCodes(),
    )
    const response: any = await optimizedApiService.courses.create(payload)
    snapshot.value = JSON.stringify(form.value)
    showToast(t('courses.course_created_successfully'), 'success')
    await router.push(`${courseBasePath.value}/${response.data.id}/edit`)
  } catch (error) {
    if (!applyServerErrors(error)) showToast(apiErrorMessage(error, t('courses.save_error')), 'error')
  } finally {
    saving.value = false
  }
}
</script>
