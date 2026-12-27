<template>
  <div>
    <PageHeader :title="$t('quizzes.essay_grading_queue')" :subtitle="$t('queues.essays_subtitle')" />

    <FilterBar
      v-model:search="search"
      :search-label="$t('queues.essays_search')"
      :searching="loading"
      :chips="chips"
      :count="total"
      @clear="clear"
      @remove="removeFilter"
    >
      <FilterSelect v-model="filters.status" :label="$t('common.status')" :options="statusOptions" />
      <FilterSelect
        :model-value="sort.dir"
        :label="$t('ui.sort')"
        :options="sortOptions"
        :all-label="false"
        @update:model-value="sort = { key: 'completed_at', dir: $event === 'desc' ? 'desc' : 'asc' }"
      />
    </FilterBar>

    <DataTable v-model:sort="sort" :columns="columns" :rows="rows" :loading="loading" :error="error" :row-label="name" @retry="load">
      <template #empty>
        <EmptyState v-if="filtered" variant="no-results" :entity="$t('queues.essays_entity')" @clear="clear" />
        <EmptyState v-else variant="clear" :title="$t('quizzes.no_essays_pending')" :description="$t('queues.essays_clear_body')">
          <template #action>
            <button type="button" class="btn-secondary" @click="filters.status = 'graded'">{{ $t('queues.show_graded') }}</button>
          </template>
        </EmptyState>
      </template>
      <template #cell-student="{ row }">
        <p class="font-medium text-slate-900">{{ name(row) }}</p>
        <p class="truncate text-xs font-normal text-slate-600"><bdi dir="ltr">{{ row.user?.email }}</bdi></p>
      </template>
      <template #cell-course="{ row }">
        <p>{{ localizedName(courseOf(row), 'title') || '—' }}</p>
        <p class="text-xs text-slate-600">{{ localizedName(row.quiz, 'title') }}</p>
      </template>
      <template #cell-question="{ row }">
        <p class="line-clamp-2 max-w-xs">{{ localizedName(questions(row)[0], 'question') || '—' }}</p>
        <p v-if="questions(row).length > 1" class="text-xs text-slate-600">{{ $t('ui.and_more', { count: questions(row).length - 1 }) }}</p>
      </template>
      <template #cell-completed_at="{ row }"><span :title="formatAbsoluteDate(row.completed_at)">{{ formatDate(row.completed_at) }}</span></template>
      <template #cell-status="{ row }">
        <span class="chip" :class="needsReview(row) ? 'chip-warning' : 'chip-success'">{{ $t(needsReview(row) ? 'queues.status_ungraded' : 'queues.status_graded') }}</span>
      </template>
      <template #actions="{ row }"><RowActions :label="name(row)" :actions="actionsFor(row)" /></template>
      <template #footer><Pagination v-model:page="page" v-model:per-page="perPage" :last-page="lastPage" /></template>
    </DataTable>

    <FormDialog
      v-model="open"
      :title="$t('queues.grade_title', { name: current ? name(current) : '' })"
      :subtitle="current ? localizedName(current.quiz, 'title') : ''"
      size="lg"
      :saving="saving"
      :submit-label="$t('quizzes.submit_grade')"
      :errors="errors"
      @submit="submit"
      @clear="clearError"
    >
      <section v-for="question in current ? questions(current) : []" :key="question.id" class="space-y-3 border-b border-slate-200 pb-4 last:border-0 last:pb-0">
        <h3 class="font-semibold text-slate-900">{{ localizedName(question, 'question') }}</h3>
        <div class="rounded-control bg-slate-50 p-3">
          <p class="text-xs font-medium text-slate-600">{{ $t('queues.student_answer') }}</p>
          <p class="mt-1 whitespace-pre-wrap break-words text-sm text-slate-900">{{ current.answers?.[question.id] || '—' }}</p>
        </div>
        <div class="form-grid">
          <FormField
            v-slot="{ attrs }"
            :name="`points_${question.id}`"
            :label="$t('queues.score_out_of', { max: formatNumber(question.points) })"
            required
            :error="errors[`points_${question.id}`]"
          >
            <input v-model="grades[`points_${question.id}`]" v-bind="attrs" type="number" min="0" :max="Number(question.points)" step="0.5" inputmode="decimal" class="input-field" />
          </FormField>
          <FormField v-slot="{ attrs }" class="form-grid-full" :name="`feedback_${question.id}`" :label="$t('queues.feedback')" :error="errors[`feedback_${question.id}`]">
            <textarea v-model="grades[`feedback_${question.id}`]" v-bind="attrs" rows="2" maxlength="2000" class="form-textarea" />
          </FormField>
        </div>
      </section>
    </FormDialog>
  </div>
</template>

<script setup lang="ts">
import { computed, reactive, ref } from 'vue'
import { useI18n } from 'vue-i18n'
import { PencilSquareIcon } from '@heroicons/vue/24/outline'
import EmptyState from '@/components/EmptyState.vue'
import DataTable, { type Column } from '@/components/base/DataTable.vue'
import FilterBar from '@/components/base/FilterBar.vue'
import FilterSelect from '@/components/base/FilterSelect.vue'
import FormDialog from '@/components/base/FormDialog.vue'
import FormField from '@/components/base/FormField.vue'
import PageHeader from '@/components/base/PageHeader.vue'
import Pagination from '@/components/base/Pagination.vue'
import RowActions, { type RowAction } from '@/components/base/RowActions.vue'
import { apiErrorMessage, rules, useFormErrors, type Rule } from '@/composables/useFormErrors'
import { useListQuery } from '@/composables/useListQuery'
import { queueChanged, queueChips } from '@/composables/useQueueReview'
import { useToast } from '@/composables/useToast'
import { quizzesAPI } from '@/services/api'
import { formatAbsoluteDate, formatDate, formatNumber, localizedName } from '@/utils/format'

const { t } = useI18n()
const { showToast } = useToast()

const { search, filters, page, perPage, sort, rows, total, lastPage, loading, error, filtered, load, clear, removeFilter } = useListQuery({
  filters: { status: 'ungraded', quiz_id: '' },
  fetch: (params) => quizzesAPI.getEssayQueue(params),
  sort: { key: 'completed_at', dir: 'asc' },
  sortable: ['completed_at'],
})

const name = (row: any) => row.user?.name || '—'
const courseOf = (row: any) => row.quiz?.course || row.quiz?.lesson?.course
const questions = (row: any): any[] => row.quiz?.questions || []
const needsReview = (row: any) => questions(row).some((question) => row.results?.[question.id]?.needs_review)

const statusOptions = computed(() => ['ungraded', 'graded'].map((value) => ({ value, label: t(`queues.status_${value}`) })))
const sortOptions = computed(() => [
  { value: 'asc', label: t('queues.oldest_first') },
  { value: 'desc', label: t('queues.newest_first') },
])
const chips = computed(() =>
  queueChips(filters, 'status', 'ungraded', {
    status: [t('common.status'), statusOptions.value],
    quiz_id: [t('queues.quiz'), rows.value[0] ? [{ value: filters.quiz_id, label: localizedName(rows.value[0].quiz, 'title') }] : []],
  }),
)
const columns = computed<Column[]>(() => [
  { key: 'student', label: t('queues.student') },
  { key: 'course', label: t('courses.course'), hideBelowLg: true },
  { key: 'question', label: t('queues.question') },
  { key: 'completed_at', label: t('queues.submitted_at'), sortable: true },
  { key: 'status', label: t('common.status') },
])

const open = ref(false)
const saving = ref(false)
const current = ref<any>(null)
const grades = reactive<Record<string, string | number>>({})
const { errors, validate, clearError, setErrors } = useFormErrors()

const startGrading = (row: any) => {
  current.value = row
  for (const key of Object.keys(grades)) delete grades[key]
  for (const question of questions(row)) {
    const result = row.results?.[question.id] || {}
    grades[`points_${question.id}`] = result.needs_review ? '' : Number(result.points_earned ?? 0)
    grades[`feedback_${question.id}`] = result.feedback || ''
  }
  clearError()
  open.value = true
}

const actionsFor = (row: any): RowAction[] => [
  { key: 'grade', label: t(needsReview(row) ? 'queues.grade' : 'queues.regrade'), icon: PencilSquareIcon, onSelect: () => startGrading(row) },
]

const submit = async () => {
  const attempt = current.value
  const list = questions(attempt)
  const schema: Record<string, Rule[]> = {}
  for (const question of list) {
    const max = Number(question.points)
    schema[`points_${question.id}`] = [rules.required, rules.min(0), (value) => (Number(value) > max ? t('queues.score_max', { max: formatNumber(max) }) : undefined)]
    schema[`feedback_${question.id}`] = [rules.maxLength(2000)]
  }
  if (!validate(grades, schema)) return

  saving.value = true
  let active: any
  try {
    for (const question of list) {
      active = question
      await quizzesAPI.gradeEssay(attempt.id, {
        question_id: question.id,
        points_earned: Number(grades[`points_${question.id}`]),
        feedback: String(grades[`feedback_${question.id}`] || '').trim() || null,
      })
    }
    open.value = false
    showToast(t('quizzes.grade_saved'), 'success')
    queueChanged()
    await load()
  } catch (err: any) {
    const server = err?.response?.status === 422 ? err.response.data?.errors : null
    if (server?.points_earned || server?.feedback) {
      setErrors({
        ...(server.points_earned ? { [`points_${active.id}`]: server.points_earned } : {}),
        ...(server.feedback ? { [`feedback_${active.id}`]: server.feedback } : {}),
      })
    } else {
      showToast(apiErrorMessage(err), 'error')
    }
  } finally {
    saving.value = false
  }
}
</script>
