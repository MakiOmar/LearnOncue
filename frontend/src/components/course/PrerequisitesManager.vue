<template>
  <div class="space-y-8">
    <!-- Demo Button -->
    <div class="flex justify-end">
      <button
        @click="generateDemoData"
        type="button"
        class="px-4 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700 inline-flex items-center text-sm"
      >
        <svg class="h-4 w-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
        </svg>
        {{ $t('courses.generate_demo_prerequisites') }}
      </button>
    </div>

    <!-- Prerequisites Section -->
    <div>
      <h3 class="text-lg font-medium text-gray-900 mb-4">{{ $t('courses.prerequisites') }}</h3>
      <div class="space-y-3">
        <div
          v-for="(prereq, index) in localPrerequisites"
          :key="index"
          class="flex items-center space-x-3"
        >
          <input
            v-model="localPrerequisites[index]"
            type="text"
            class="flex-1 px-4 py-2 border border-gray-300 rounded-lg"
            :placeholder="$t('courses.prerequisite_placeholder')"
          />
          <button
            @click="removePrerequisite(index)"
            type="button"
            class="text-red-600 hover:text-red-800 p-2"
          >
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
            </svg>
          </button>
        </div>
        <button
          @click="addPrerequisite"
          type="button"
          class="text-primary-600 hover:text-primary-700 text-sm font-medium flex items-center"
        >
          <svg class="h-4 w-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
          </svg>
          {{ $t('courses.add_prerequisite') }}
        </button>
      </div>
    </div>

    <!-- Learning Objectives/Requirements Section -->
    <div>
      <h3 class="text-lg font-medium text-gray-900 mb-4">{{ $t('courses.learning_objectives') }}</h3>
      <div class="space-y-3">
        <div
          v-for="(req, index) in localRequirements"
          :key="index"
          class="flex items-center space-x-3"
        >
          <input
            v-model="localRequirements[index]"
            type="text"
            class="flex-1 px-4 py-2 border border-gray-300 rounded-lg"
            :placeholder="$t('courses.learning_objective_placeholder')"
          />
          <button
            @click="removeRequirement(index)"
            type="button"
            class="text-red-600 hover:text-red-800 p-2"
          >
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
            </svg>
          </button>
        </div>
        <button
          @click="addRequirement"
          type="button"
          class="text-primary-600 hover:text-primary-700 text-sm font-medium flex items-center"
        >
          <svg class="h-4 w-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
          </svg>
          {{ $t('courses.add_learning_objective') }}
        </button>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import Swal from 'sweetalert2'

const props = withDefaults(defineProps<{
  prerequisites?: string[]
  requirements?: string[]
}>(), {
  prerequisites: () => [],
  requirements: () => []
})

const emit = defineEmits(['update:prerequisites', 'update:requirements'])

const { t } = useI18n()
const localPrerequisites = ref([...(props.prerequisites || [])])
const localRequirements = ref([...(props.requirements || [])])

watch(
  () => props.prerequisites,
  (newVal) => {
    localPrerequisites.value = [...(newVal || [])]
  },
  { deep: true }
)

watch(
  () => props.requirements,
  (newVal) => {
    localRequirements.value = [...(newVal || [])]
  },
  { deep: true }
)

const addPrerequisite = () => {
  localPrerequisites.value.push('')
}

const removePrerequisite = (index: number) => {
  localPrerequisites.value.splice(index, 1)
}

const addRequirement = () => {
  localRequirements.value.push('')
}

const removeRequirement = (index: number) => {
  localRequirements.value.splice(index, 1)
}

const generateDemoData = () => {
  const demoPrerequisites = [
    'معرفة أساسية باستخدام الحاسوب والإنترنت',
    'القدرة على القراءة والفهم باللغة العربية',
    'رغبة في التعلم والتطوير الذاتي',
    'وجود جهاز حاسوب أو هاتف ذكي للوصول للمحتوى'
  ]

  const demoObjectives = [
    'فهم المفاهيم الأساسية والمبادئ الرئيسية للموضوع',
    'القدرة على تطبيق المعرفة المكتسبة في مواقف عملية',
    'تطوير مهارات التفكير النقدي وحل المشكلات',
    'اكتساب الثقة في استخدام الأدوات والتقنيات المطلوبة',
    'القدرة على العمل بشكل مستقل وإكمال المشاريع بنجاح'
  ]

  localPrerequisites.value = [...demoPrerequisites]
  localRequirements.value = [...demoObjectives]

  Swal.fire({
    icon: 'success',
    title: t('courses.demo_data_generated'),
    text: t('courses.demo_prerequisites_generated', { 
      count: demoPrerequisites.length, 
      objectives: demoObjectives.length 
    }),
    customClass: {
      confirmButton: 'swal2-confirm-custom'
    },
    buttonsStyling: false
  })
}

watch(localPrerequisites, (newVal) => {
  emit('update:prerequisites', newVal.filter(p => p.trim() !== ''))
}, { deep: true })

watch(localRequirements, (newVal) => {
  emit('update:requirements', newVal.filter(r => r.trim() !== ''))
}, { deep: true })
</script>

