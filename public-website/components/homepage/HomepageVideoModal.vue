<template>
  <Teleport to="body">
    <div
      v-if="modelValue && videoUrl"
      class="fixed inset-0 z-[100] flex items-center justify-center bg-navy/70 px-4"
      role="dialog"
      aria-modal="true"
      @click.self="close"
    >
      <div class="relative w-full max-w-3xl bg-black rounded-2xl overflow-hidden shadow-card-hover">
        <button
          type="button"
          class="absolute top-3 left-3 z-10 w-9 h-9 rounded-full bg-white/90 text-navy font-bold"
          :aria-label="$t('common.close')"
          @click="close"
        >
          ×
        </button>
        <div class="aspect-video">
          <iframe v-if="embedUrl" :src="embedUrl" class="w-full h-full" allowfullscreen title="Video" />
        </div>
      </div>
    </div>
  </Teleport>
</template>

<script setup lang="ts">
const props = defineProps<{ modelValue: boolean; videoUrl: string }>()
const emit = defineEmits<{ 'update:modelValue': [boolean] }>()

const embedUrl = computed(() => {
  const url = props.videoUrl.trim()
  if (!url) return ''
  if (url.includes('youtube.com/watch')) {
    const id = new URL(url).searchParams.get('v')
    return id ? `https://www.youtube.com/embed/${id}` : url
  }
  if (url.includes('youtu.be/')) {
    const id = url.split('youtu.be/')[1]?.split(/[?#]/)[0]
    return id ? `https://www.youtube.com/embed/${id}` : url
  }
  return url
})

const close = () => emit('update:modelValue', false)
</script>