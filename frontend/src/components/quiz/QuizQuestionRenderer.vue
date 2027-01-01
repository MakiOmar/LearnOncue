<template>
  <div class="quiz-question-renderer">
    <!-- Multiple choice -->
    <div v-if="question.type === 'multiple_choice'" class="space-y-3">
      <div
        v-for="option in question.options"
        :key="option.id"
        class="flex items-center p-4 border border-gray-200 rounded-lg cursor-pointer hover:bg-gray-50 transition-colors"
        :class="{ 'border-primary-500 bg-primary-50': isSelected(option.id) }"
        @click="emitAnswer(option.id)"
      >
        <input
          type="radio"
          :checked="modelValue === option.id"
          class="h-4 w-4 text-primary-600"
          @change="emitAnswer(option.id)"
        />
        <span class="ml-3 text-gray-900">{{ option.option_text }}</span>
      </div>
    </div>

    <!-- True / false (option IDs) -->
    <div v-else-if="question.type === 'true_false'" class="space-y-3">
      <div
        v-for="option in question.options"
        :key="option.id"
        class="flex items-center p-4 border border-gray-200 rounded-lg cursor-pointer hover:bg-gray-50"
        :class="{ 'border-primary-500 bg-primary-50': modelValue === option.id }"
        @click="emitAnswer(option.id)"
      >
        <input type="radio" :checked="modelValue === option.id" class="h-4 w-4" />
        <span class="ml-3">{{ option.option_text }}</span>
      </div>
    </div>

    <!-- Fill blank -->
    <div v-else-if="question.type === 'fill_blank'">
      <input
        :value="modelValue"
        type="text"
        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500"
        :placeholder="placeholder"
        @input="emitAnswer(($event.target as HTMLInputElement).value)"
      />
    </div>

    <!-- Essay -->
    <div v-else-if="question.type === 'essay'">
      <textarea
        :value="modelValue"
        rows="6"
        class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-primary-500"
        :placeholder="placeholder"
        @input="emitAnswer(($event.target as HTMLTextAreaElement).value)"
      />
    </div>

    <!-- Matching -->
    <div v-else-if="question.type === 'matching'" class="space-y-3">
      <div v-for="option in question.options" :key="option.id" class="flex items-center gap-3">
        <span class="w-1/3 font-medium text-gray-800">{{ option.option_text }}</span>
        <select
          :value="matchingValue(option.option_text)"
          class="flex-1 px-3 py-2 border border-gray-300 rounded-lg"
          @change="setMatch(option.option_text, ($event.target as HTMLSelectElement).value)"
        >
          <option value="">{{ matchPlaceholder }}</option>
          <option v-for="right in matchTargets" :key="right" :value="right">{{ right }}</option>
        </select>
      </div>
    </div>

    <!-- Ordering -->
    <div v-else-if="question.type === 'ordering'" class="space-y-2">
      <div
        v-for="(optionId, idx) in orderList"
        :key="optionId"
        class="flex items-center gap-2 p-3 border border-gray-200 rounded-lg bg-white"
      >
        <span class="text-sm text-gray-500 w-6">{{ idx + 1 }}</span>
        <span class="flex-1">{{ optionLabel(optionId) }}</span>
        <button v-if="idx > 0" type="button" class="text-xs text-primary-600" @click="moveUp(idx)">↑</button>
        <button v-if="idx < orderList.length - 1" type="button" class="text-xs text-primary-600" @click="moveDown(idx)">↓</button>
      </div>
    </div>

    <!-- Drag drop (same as matching UI) -->
    <div v-else-if="question.type === 'drag_drop'" class="space-y-3">
      <div v-for="option in question.options" :key="option.id" class="flex items-center gap-3">
        <span class="w-1/3 font-medium">{{ option.option_text }}</span>
        <select
          :value="matchingValue(option.option_text)"
          class="flex-1 px-3 py-2 border border-gray-300 rounded-lg"
          @change="setMatch(option.option_text, ($event.target as HTMLSelectElement).value)"
        >
          <option value="">{{ matchPlaceholder }}</option>
          <option v-for="cat in categories" :key="cat" :value="cat">{{ cat }}</option>
        </select>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, watch, ref } from 'vue'

const props = defineProps<{
  question: any
  modelValue?: any
  placeholder?: string
  matchPlaceholder?: string
  readonly?: boolean
}>()

const emit = defineEmits<{ 'update:modelValue': [value: any] }>()

const orderList = ref<number[]>([])

watch(
  () => props.question,
  (q) => {
    if (q?.type === 'ordering') {
      orderList.value = Array.isArray(props.modelValue) && props.modelValue.length
        ? [...props.modelValue]
        : (q.options || []).map((o: any) => o.id)
      if (!props.modelValue) emit('update:modelValue', [...orderList.value])
    }
  },
  { immediate: true }
)

// The teacher preview passes raw questions, which carry no match_targets.
const matchTargets = computed(() =>
  props.question.match_targets
    ?? (props.question.options || []).map((o: any) => o.explanation).filter(Boolean)
)

const categories = computed(() => props.question.settings?.categories || matchTargets.value)

const isSelected = (id: number) => props.modelValue === id

const emitAnswer = (val: any) => {
  if (props.readonly) return
  emit('update:modelValue', val)
}

const matchingValue = (left: string) => {
  const map = props.modelValue || {}
  return map[left] || ''
}

const setMatch = (left: string, right: string) => {
  if (props.readonly) return
  emit('update:modelValue', { ...(props.modelValue || {}), [left]: right })
}

const optionLabel = (id: number) =>
  props.question.options?.find((o: any) => o.id === id)?.option_text || `#${id}`

const moveUp = (idx: number) => {
  const list = [...orderList.value]
  ;[list[idx - 1], list[idx]] = [list[idx], list[idx - 1]]
  orderList.value = list
  emit('update:modelValue', list)
}

const moveDown = (idx: number) => {
  const list = [...orderList.value]
  ;[list[idx], list[idx + 1]] = [list[idx + 1], list[idx]]
  orderList.value = list
  emit('update:modelValue', list)
}
</script>
