<template>
  <div class="space-y-6">
    <h3 class="text-lg font-medium text-gray-900 mb-4">{{ $t('courses.seo_settings') }}</h3>
    
    <div class="grid grid-cols-1 gap-6">
      <!-- Meta Title -->
      <div>
        <label for="seo-meta_title" class="form-label">
          {{ $t('courses.meta_title') }}
        </label>
        <input id="seo-meta_title"
          v-model="model.meta_title"
          type="text"
          maxlength="60"
          class="input-field"
          :placeholder="$t('courses.meta_title_placeholder')"
        />
        <p class="mt-1 text-xs text-slate-600">
          {{ model.meta_title?.length || 0 }}/60 {{ $t('courses.characters') }}
        </p>
      </div>

      <!-- Meta Description -->
      <div>
        <label for="seo-meta_description" class="form-label">
          {{ $t('courses.meta_description') }}
        </label>
        <textarea id="seo-meta_description"
          v-model="model.meta_description"
          rows="3"
          maxlength="160"
          class="form-textarea"
          :placeholder="$t('courses.meta_description_placeholder')"
        ></textarea>
        <p class="mt-1 text-xs text-slate-600">
          {{ model.meta_description?.length || 0 }}/160 {{ $t('courses.characters') }}
        </p>
      </div>

      <!-- Meta Keywords -->
      <div>
        <label for="seo-meta_keywords" class="form-label">
          {{ $t('courses.meta_keywords') }}
        </label>
        <input id="seo-meta_keywords"
          v-model="model.meta_keywords"
          type="text"
          class="input-field"
          :placeholder="$t('courses.meta_keywords_placeholder')"
        />
        <p class="mt-1 text-xs text-slate-600">{{ $t('courses.meta_keywords_help') }}</p>
      </div>

      <!-- Open Graph -->
      <div class="border-t border-gray-200 pt-6">
        <h4 class="text-md font-medium text-gray-900 mb-4">{{ $t('courses.open_graph') }}</h4>
        
        <div class="space-y-4">
          <div>
            <label for="seo-og_title" class="form-label">
              {{ $t('courses.og_title') }}
            </label>
            <input id="seo-og_title"
              v-model="model.og_title"
              type="text"
              class="input-field"
            />
          </div>

          <div>
            <label for="seo-og_description" class="form-label">
              {{ $t('courses.og_description') }}
            </label>
            <textarea id="seo-og_description"
              v-model="model.og_description"
              rows="2"
              class="form-textarea"
            ></textarea>
          </div>

          <div>
            <label for="seo-og_image" class="form-label">
              {{ $t('courses.og_image') }}
            </label>
            <input id="seo-og_image"
              v-model="model.og_image"
              type="url"
              class="input-field"
            />
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
const model = defineModel<{
  meta_title: string
  meta_description: string
  meta_keywords: string
  og_title: string
  og_description: string
  og_image: string
}>({ required: true })
</script>
