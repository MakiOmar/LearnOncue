<template>
  <div class="space-y-6">
    <div class="flex flex-wrap justify-between items-center gap-3">
      <h3 class="text-lg font-medium text-gray-900">{{ $t('courses.quizzes') }}</h3>
      <div class="flex flex-wrap gap-2">
        <button
          v-if="showDemoSeed"
          @click="generateDemoQuizzes"
          :disabled="generatingDemo"
          type="button" class="btn-ghost"
          :title="$t('quizzes.generate_demo_tooltip')"
        >
          <svg class="h-4 w-4" :class="{ 'animate-spin': generatingDemo }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
          </svg>
          {{ generatingDemo ? $t('quizzes.generating') : $t('quizzes.generate_demo') }}
        </button>
        <button
          @click="openCreateModal"
          type="button" class="btn-secondary"
        >
          <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
          </svg>
          {{ $t('courses.add_quiz') }}
        </button>
      </div>
    </div>

    <!-- Loading State -->
    <div v-if="loading" class="text-center py-12">
      <div class="inline-block animate-spin rounded-full h-8 w-8 border-b-2 border-primary-600"></div>
      <p class="mt-2 text-gray-500">{{ $t('common.loading') }}</p>
    </div>

    <!-- Empty State -->
    <div v-else-if="quizzes.length === 0" class="text-center py-12 bg-gray-50 rounded-lg border-2 border-dashed border-gray-300">
      <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path>
      </svg>
      <p class="mt-2 text-sm text-gray-500">{{ $t('quizzes.no_quizzes_yet') }}</p>
      <button
        @click="openCreateModal"
        type="button" class="btn-secondary mt-4"
      >
        {{ $t('quizzes.add_first_quiz') }}
      </button>
    </div>

    <!-- Quizzes List -->
    <div v-else class="space-y-3">
      <div
        v-for="quiz in quizzes"
        :key="quiz.id"
        class="bg-white border border-gray-200 rounded-lg p-4 hover:shadow-md transition-shadow"
      >
        <div class="flex items-center justify-between">
          <div class="flex-1">
            <h4 class="font-medium text-gray-900">{{ quiz.title }}</h4>
            <p v-if="quiz.description" class="text-sm text-gray-600 mt-1">{{ quiz.description }}</p>
            <div class="flex items-center space-x-4 mt-2 text-sm text-gray-500">
              <span v-if="quiz.questions_count">
                {{ quiz.questions_count }} {{ $t('quizzes.questions') }}
              </span>
              <span v-if="quiz.time_limit_minutes">
                <svg class="inline h-4 w-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                {{ quiz.time_limit_minutes }} {{ $t('quizzes.minutes') }}
              </span>
              <span v-if="quiz.passing_score">
                {{ $t('quizzes.passing_score') }}: {{ quiz.passing_score }}%
              </span>
              <span v-if="quiz.type">
                <span class="px-2 py-1 text-xs rounded-full" :class="{
                  'bg-blue-100 text-blue-800': quiz.type === 'practice',
                  'bg-green-100 text-green-800': quiz.type === 'graded',
                  'bg-purple-100 text-purple-800': quiz.type === 'survey',
                  'bg-yellow-100 text-yellow-800': quiz.type === 'assessment'
                }">
                  {{ $t(`quizzes.type_${quiz.type}`) }}
                </span>
              </span>
            </div>
          </div>
          <div class="flex space-x-2">
            <button
              @click="editQuiz(quiz)"
              class="text-blue-600 hover:text-blue-800 p-2"
              :title="$t('common.edit')"
            >
              <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
              </svg>
            </button>
            <button
              @click="confirmDeleteQuiz(quiz)"
              class="text-red-600 hover:text-red-800 p-2"
              :title="$t('common.delete')"
            >
              <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
              </svg>
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Quiz Create/Edit Modal -->
    <div v-if="showModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 flex items-center justify-center p-4 overflow-y-auto">
      <div class="bg-white rounded-lg shadow-xl max-w-6xl w-full max-h-[90vh] flex flex-col">
        <!-- Modal Header -->
        <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between flex-shrink-0">
          <h3 class="text-xl font-semibold text-gray-900">
            {{ isEditing ? $t('quizzes.edit_quiz') : $t('quizzes.create_quiz') }}
          </h3>
          <button
            @click="closeModal"
            class="text-gray-400 hover:text-gray-500"
          >
            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
            </svg>
          </button>
        </div>

        <!-- Tabs -->
        <div class="border-b border-gray-200 flex-shrink-0">
          <nav class="flex px-6">
            <button
              @click="activeModalTab = 'info'"
              :class="[
                'py-3 px-4 border-b-2 font-medium text-sm transition-colors',
                activeModalTab === 'info' 
                  ? 'border-blue-500 text-blue-600' 
                  : 'border-transparent text-gray-500 hover:text-gray-700'
              ]"
            >
              {{ $t('quizzes.quiz_info') }}
            </button>
            <button
              @click="activeModalTab = 'questions'"
              :class="[
                'py-3 px-4 border-b-2 font-medium text-sm transition-colors',
                activeModalTab === 'questions' 
                  ? 'border-blue-500 text-blue-600' 
                  : 'border-transparent text-gray-500 hover:text-gray-700'
              ]"
            >
              {{ $t('quizzes.questions') }} ({{ quizForm.questions.length }})
            </button>
            <button
              @click="activeModalTab = 'preview'"
              :class="[
                'py-3 px-4 border-b-2 font-medium text-sm transition-colors',
                activeModalTab === 'preview'
                  ? 'border-blue-500 text-blue-600'
                  : 'border-transparent text-gray-500 hover:text-gray-700'
              ]"
            >
              {{ $t('quizzes.preview') }}
            </button>
            <button
              v-if="isEditing"
              @click="openAnalyticsTab"
              :class="[
                'py-3 px-4 border-b-2 font-medium text-sm transition-colors',
                activeModalTab === 'analytics'
                  ? 'border-blue-500 text-blue-600'
                  : 'border-transparent text-gray-500 hover:text-gray-700'
              ]"
            >
              {{ $t('quizzes.analytics') }}
            </button>
          </nav>
        </div>

        <!-- Modal Body -->
        <div class="flex-1 overflow-y-auto px-6 py-4">
          <!-- Quiz Info Tab -->
          <div v-if="activeModalTab === 'info'" class="space-y-6">
          <!-- Basic Info -->
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="md:col-span-2">
              <label class="block text-sm font-medium text-gray-700 mb-2">
                {{ $t('quizzes.title') }} <span class="text-red-500">*</span>
              </label>
              <input
                v-model="quizForm.title"
                type="text"
                required
                dir="rtl"
                lang="ar"
                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                :placeholder="$t('quizzes.title_placeholder')"
              />
            </div>

            <div class="md:col-span-2">
              <label class="block text-sm font-medium text-gray-700 mb-2">
                {{ $t('courses.title_en', 'Title (English)') }}
              </label>
              <input
                v-model="quizForm.title_en"
                type="text"
                dir="ltr"
                lang="en"
                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
              />
            </div>

            <div class="md:col-span-2">
              <label class="block text-sm font-medium text-gray-700 mb-2">
                {{ $t('quizzes.description') }}
              </label>
              <textarea
                v-model="quizForm.description"
                rows="3"
                dir="rtl"
                lang="ar"
                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                :placeholder="$t('quizzes.description_placeholder')"
              ></textarea>
            </div>

            <div class="md:col-span-2">
              <label class="block text-sm font-medium text-gray-700 mb-2">
                {{ $t('courses.description_en', 'Description (English)') }}
              </label>
              <textarea
                v-model="quizForm.description_en"
                rows="2"
                dir="ltr"
                lang="en"
                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
              ></textarea>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                {{ $t('quizzes.type') }} <span class="text-red-500">*</span>
              </label>
              <select
                v-model="quizForm.type"
                required
                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
              >
                <option value="practice">{{ $t('quizzes.type_practice') }}</option>
                <option value="graded">{{ $t('quizzes.type_graded') }}</option>
                <option value="survey">{{ $t('quizzes.type_survey') }}</option>
                <option value="assessment">{{ $t('quizzes.type_assessment') }}</option>
              </select>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                {{ $t('quizzes.time_limit') }}
              </label>
              <input
                v-model.number="quizForm.time_limit_minutes"
                type="number"
                min="0"
                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                :placeholder="$t('quizzes.time_limit_placeholder')"
              />
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                {{ $t('quizzes.max_attempts') }}
              </label>
              <input
                v-model.number="quizForm.max_attempts"
                type="number"
                min="-1"
                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                :placeholder="$t('quizzes.max_attempts_placeholder')"
              />
              <p class="mt-1 text-xs text-gray-500">{{ $t('quizzes.max_attempts_help') }}</p>
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                {{ $t('quizzes.passing_score') }}
              </label>
              <input
                v-model.number="quizForm.passing_score"
                type="number"
                min="0"
                max="100"
                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                :placeholder="$t('quizzes.passing_score_placeholder')"
              />
            </div>

            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2">
                {{ $t('quizzes.question_pool_count') }}
              </label>
              <input
                v-model.number="quizForm.settings.question_pool_count"
                type="number"
                min="0"
                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                :placeholder="$t('quizzes.question_pool_count_placeholder')"
              />
            </div>
          </div>

          <!-- Quiz Settings -->
          <div class="border-t pt-4">
            <h4 class="text-md font-medium text-gray-900 mb-3">{{ $t('quizzes.settings') }}</h4>
            <div class="space-y-2">
              <label class="flex items-center">
                <input
                  v-model="quizForm.shuffle_questions"
                  type="checkbox"
                  class="h-4 w-4 text-blue-600 rounded"
                />
                <span class="ml-2 text-sm text-gray-700">{{ $t('quizzes.shuffle_questions') }}</span>
              </label>
              <label class="flex items-center">
                <input
                  v-model="quizForm.shuffle_options"
                  type="checkbox"
                  class="h-4 w-4 text-blue-600 rounded"
                />
                <span class="ml-2 text-sm text-gray-700">{{ $t('quizzes.shuffle_options') }}</span>
              </label>
              <label class="flex items-center">
                <input
                  v-model="quizForm.show_correct_answers"
                  type="checkbox"
                  class="h-4 w-4 text-blue-600 rounded"
                />
                <span class="ml-2 text-sm text-gray-700">{{ $t('quizzes.show_correct_answers') }}</span>
              </label>
              <label class="flex items-center">
                <input
                  v-model="quizForm.show_explanations"
                  type="checkbox"
                  class="h-4 w-4 text-blue-600 rounded"
                />
                <span class="ml-2 text-sm text-gray-700">{{ $t('quizzes.show_explanations') }}</span>
              </label>
              <label class="flex items-center">
                <input
                  v-model="quizForm.allow_review"
                  type="checkbox"
                  class="h-4 w-4 text-blue-600 rounded"
                />
                <span class="ml-2 text-sm text-gray-700">{{ $t('quizzes.allow_review') }}</span>
              </label>
            </div>
          </div>

          <!-- Status -->
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">
              {{ $t('quizzes.status') }}
            </label>
            <select
              v-model="quizForm.status"
              class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
            >
              <option value="draft">{{ $t('quizzes.draft') }}</option>
              <option value="published">{{ $t('quizzes.published') }}</option>
            </select>
          </div>
          </div>

          <!-- Questions Tab -->
          <div v-if="activeModalTab === 'questions'" class="space-y-4">
            <!-- Add Question Button -->
            <div class="flex justify-between items-center">
              <h4 class="text-md font-medium text-gray-900">{{ $t('quizzes.quiz_questions') }}</h4>
              <button
                @click="addQuestion"
                type="button"
                class="px-3 py-1.5 bg-green-600 text-white text-sm rounded-lg hover:bg-green-700 flex items-center"
              >
                <svg class="h-4 w-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                </svg>
                {{ $t('quizzes.add_question') }}
              </button>
            </div>

            <!-- Questions List -->
            <div v-if="quizForm.questions.length === 0" class="text-center py-8 bg-gray-50 rounded-lg border-2 border-dashed border-gray-300">
              <p class="text-gray-500 text-sm">{{ $t('quizzes.no_questions_yet') }}</p>
              <button
                @click="addQuestion"
                type="button"
                class="mt-2 text-blue-600 hover:text-blue-700 text-sm"
              >
                {{ $t('quizzes.add_first_question') }}
              </button>
            </div>

            <div v-else class="space-y-4">
              <div
                v-for="(question, qIndex) in quizForm.questions"
                :key="qIndex"
                class="border border-gray-200 rounded-lg p-4 bg-gray-50"
              >
                <!-- Question Header -->
                <div class="flex items-start justify-between mb-3">
                  <div class="flex items-center gap-2">
                    <span class="text-sm font-medium text-gray-700">{{ $t('quizzes.question') }} #{{ qIndex + 1 }}</span>
                    <button type="button" class="text-xs text-gray-500 hover:text-gray-800" :disabled="qIndex === 0" @click="moveQuestion(qIndex, -1)">↑</button>
                    <button type="button" class="text-xs text-gray-500 hover:text-gray-800" :disabled="qIndex === quizForm.questions.length - 1" @click="moveQuestion(qIndex, 1)">↓</button>
                  </div>
                  <button
                    @click="removeQuestion(qIndex)"
                    type="button"
                    class="text-red-600 hover:text-red-800"
                  >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                    </svg>
                  </button>
                </div>

                <div class="space-y-3">
                  <!-- Question Type -->
                  <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">
                      {{ $t('quizzes.question_type') }}
                    </label>
                    <select
                      v-model="question.type"
                      class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                    >
                      <option value="multiple_choice">{{ $t('quizzes.multiple_choice') }}</option>
                      <option value="true_false">{{ $t('quizzes.true_false') }}</option>
                      <option value="fill_blank">{{ $t('quizzes.fill_blank') }}</option>
                      <option value="essay">{{ $t('quizzes.essay') }}</option>
                      <option value="matching">{{ $t('quizzes.matching') }}</option>
                      <option value="ordering">{{ $t('quizzes.ordering') }}</option>
                      <option value="drag_drop">{{ $t('quizzes.drag_drop') }}</option>
                    </select>
                  </div>

                  <!-- Question Text -->
                  <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">
                      {{ $t('quizzes.question_text') }}
                    </label>
                    <textarea
                      v-model="question.question"
                      rows="2"
                      dir="rtl"
                      lang="ar"
                      class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                      :placeholder="$t('quizzes.question_text_placeholder')"
                    ></textarea>
                  </div>
                  <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">
                      {{ $t('quizzes.question_text') }} (EN)
                    </label>
                    <textarea
                      v-model="question.question_en"
                      rows="2"
                      dir="ltr"
                      lang="en"
                      class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                    ></textarea>
                  </div>

                  <!-- Points -->
                  <div class="grid grid-cols-2 gap-3">
                    <div>
                      <label class="block text-xs font-medium text-gray-700 mb-1">
                        {{ $t('quizzes.points') }}
                      </label>
                      <input
                        v-model.number="question.points"
                        type="number"
                        min="0"
                        class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                      />
                    </div>
                    <div>
                      <label class="block text-xs font-medium text-gray-700 mb-1">{{ $t('quizzes.section') }}</label>
                      <input
                        :value="question.settings?.section || ''"
                        type="text"
                        class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg"
                        @input="setQuestionSetting(question, 'section', ($event.target as HTMLInputElement).value)"
                      />
                    </div>
                    <div>
                      <label class="block text-xs font-medium text-gray-700 mb-1">{{ $t('quizzes.pool_group') }}</label>
                      <input
                        :value="question.settings?.pool_group || ''"
                        type="text"
                        class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg"
                        @input="setQuestionSetting(question, 'pool_group', ($event.target as HTMLInputElement).value)"
                      />
                    </div>
                    <div>
                      <label class="block text-xs font-medium text-gray-700 mb-1">{{ $t('quizzes.negative_points') }}</label>
                      <input
                        :value="question.settings?.negative_points || ''"
                        type="number"
                        min="0"
                        step="0.5"
                        class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg"
                        @input="setQuestionSetting(question, 'negative_points', Number(($event.target as HTMLInputElement).value) || 0)"
                      />
                    </div>
                  </div>

                  <!-- Fill blank accepted answers -->
                  <div v-if="question.type === 'fill_blank'">
                    <label class="block text-xs font-medium text-gray-700 mb-1">{{ $t('quizzes.accepted_answers') }}</label>
                    <input
                      :value="(question.settings?.answers || []).join(', ')"
                      type="text"
                      class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg"
                      :placeholder="$t('quizzes.accepted_answers_placeholder')"
                      @input="setFillBlankAnswers(question, ($event.target as HTMLInputElement).value)"
                    />
                  </div>

                  <!-- Matching / drag_drop pairs -->
                  <div v-if="question.type === 'matching' || question.type === 'drag_drop'">
                    <label class="block text-xs font-medium text-gray-700 mb-1">{{ $t('quizzes.matching_pairs') }}</label>
                    <div v-for="(opt, oIdx) in question.options" :key="oIdx" class="grid grid-cols-2 gap-2 mb-2">
                      <input v-model="opt.option_text" type="text" class="px-2 py-1 text-sm border rounded" :placeholder="$t('quizzes.left_item')" />
                      <input v-model="opt.explanation" type="text" class="px-2 py-1 text-sm border rounded" :placeholder="$t('quizzes.right_match')" />
                    </div>
                    <button type="button" class="text-xs text-blue-600" @click="addOption(qIndex)">{{ $t('quizzes.add_option') }}</button>
                  </div>

                  <!-- Ordering items -->
                  <div v-if="question.type === 'ordering'">
                    <label class="block text-xs font-medium text-gray-700 mb-1">{{ $t('quizzes.ordering_items') }}</label>
                    <div v-for="(opt, oIdx) in question.options" :key="oIdx" class="flex gap-2 mb-2">
                      <span class="text-xs text-gray-500 pt-2">{{ oIdx + 1 }}</span>
                      <input v-model="opt.option_text" type="text" class="flex-1 px-2 py-1 text-sm border rounded" />
                    </div>
                    <button type="button" class="text-xs text-blue-600" @click="addOption(qIndex)">{{ $t('quizzes.add_option') }}</button>
                  </div>

                  <!-- Options (for multiple choice and true/false) -->
                  <div v-if="question.type === 'multiple_choice' || question.type === 'true_false'">
                    <div class="flex items-center justify-between mb-2">
                      <label class="block text-xs font-medium text-gray-700">
                        {{ $t('quizzes.answer_options') }}
                      </label>
                      <button
                        v-if="question.type === 'multiple_choice'"
                        @click="addOption(qIndex)"
                        type="button"
                        class="text-xs text-blue-600 hover:text-blue-700"
                      >
                        + {{ $t('quizzes.add_option') }}
                      </button>
                    </div>

                    <div class="space-y-2">
                      <div
                        v-for="(option, oIndex) in question.options"
                        :key="oIndex"
                        class="flex items-center space-x-2"
                      >
                        <input
                          type="radio"
                          :name="`question-${qIndex}`"
                          :checked="option.is_correct"
                          @change="setCorrectOption(qIndex, oIndex)"
                          class="h-4 w-4 text-blue-600"
                        />
                        <input
                          v-model="option.option_text"
                          type="text"
                          dir="rtl"
                          lang="ar"
                          class="flex-1 px-3 py-1.5 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                          :placeholder="$t('quizzes.option_text_placeholder', { number: oIndex + 1 })"
                        />
                        <input
                          v-model="option.option_text_en"
                          type="text"
                          dir="ltr"
                          lang="en"
                          class="flex-1 px-3 py-1.5 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                          placeholder="EN"
                        />
                        <button
                          v-if="question.type === 'multiple_choice' && question.options.length > 2"
                          @click="removeOption(qIndex, oIndex)"
                          type="button"
                          class="text-red-600 hover:text-red-800"
                        >
                          <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                          </svg>
                        </button>
                      </div>
                    </div>
                  </div>

                  <!-- Explanation -->
                  <div>
                    <label class="block text-xs font-medium text-gray-700 mb-1">
                      {{ $t('quizzes.explanation') }} ({{ $t('common.optional') }})
                    </label>
                    <textarea
                      v-model="question.explanation"
                      rows="2"
                      class="w-full px-3 py-2 text-sm border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500"
                      :placeholder="$t('quizzes.explanation_placeholder')"
                    ></textarea>
                  </div>
                </div>
              </div>
            </div>

            <QuizMarksSummary
              class="mt-4"
              :question-count="quizForm.questions.length"
              :total-points="totalMarks"
              :label="$t('quizzes.summary')"
              :questions-label="$t('quizzes.questions')"
              :marks-label="$t('quizzes.total_marks')"
            />
          </div>

          <!-- Preview Tab -->
          <div v-if="activeModalTab === 'preview'">
            <QuizPreview :questions="quizForm.questions" :empty-text="$t('quizzes.no_questions_yet')" />
          </div>

          <!-- Analytics Tab -->
          <div v-if="activeModalTab === 'analytics'" class="space-y-4">
            <div v-if="!isEditing" class="text-gray-500 text-sm">{{ $t('quizzes.analytics_save_first') }}</div>
            <div v-else-if="statsLoading" class="text-gray-500">{{ $t('common.loading') }}</div>
            <div v-else-if="quizStats" class="grid grid-cols-2 md:grid-cols-3 gap-4">
              <div class="border rounded-lg p-4 text-center">
                <p class="text-2xl font-bold text-blue-600">{{ quizStats.total_attempts }}</p>
                <p class="text-sm text-gray-500">{{ $t('quizzes.total_attempts') }}</p>
              </div>
              <div class="border rounded-lg p-4 text-center">
                <p class="text-2xl font-bold text-green-600">{{ quizStats.completed_attempts }}</p>
                <p class="text-sm text-gray-500">{{ $t('quizzes.completed_attempts') }}</p>
              </div>
              <div class="border rounded-lg p-4 text-center">
                <p class="text-2xl font-bold text-primary-600">{{ Number(quizStats.average_percentage || 0).toFixed(1) }}%</p>
                <p class="text-sm text-gray-500">{{ $t('quizzes.average_score') }}</p>
              </div>
              <div class="border rounded-lg p-4 text-center">
                <p class="text-2xl font-bold text-purple-600">{{ quizStats.pass_rate }}%</p>
                <p class="text-sm text-gray-500">{{ $t('quizzes.pass_rate') }}</p>
              </div>
              <div class="border rounded-lg p-4 text-center">
                <p class="text-2xl font-bold text-gray-800">{{ quizStats.total_questions }}</p>
                <p class="text-sm text-gray-500">{{ $t('quizzes.questions') }}</p>
              </div>
              <div class="border rounded-lg p-4 text-center">
                <p class="text-2xl font-bold text-gray-800">{{ quizStats.total_points }}</p>
                <p class="text-sm text-gray-500">{{ $t('quizzes.total_marks') }}</p>
              </div>
            </div>
            <div v-if="isEditing && editingQuizId" class="flex flex-wrap gap-2 pt-2">
              <button type="button" class="px-3 py-2 text-sm bg-purple-600 text-white rounded-lg" @click="exportAttemptsCsv">
                {{ $t('quizzes.export_attempts') }}
              </button>
              <router-link
                :to="{ name: essayGradingRoute, query: { quiz_id: editingQuizId } }"
                class="px-3 py-2 text-sm border border-gray-300 rounded-lg hover:bg-gray-50"
              >
                {{ $t('quizzes.essay_grading_queue') }}
              </router-link>
            </div>
            <QuizAttemptAllowances v-if="isEditing && editingQuizId" :key="editingQuizId" :quiz-id="editingQuizId" />
          </div>
        </div>

        <!-- Modal Footer -->
        <div class="px-6 py-4 border-t border-gray-200 bg-gray-50 flex justify-end space-x-3 flex-shrink-0">
          <button
            @click="closeModal"
            type="button"
            class="px-4 py-2 text-gray-700 border border-gray-300 rounded-lg hover:bg-gray-50"
          >
            {{ $t('common.cancel') }}
          </button>
          <button
            @click="saveQuiz"
            :disabled="saving"
            class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 disabled:opacity-50 flex items-center"
          >
            <svg v-if="saving" class="animate-spin h-4 w-4 mr-2" fill="none" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
              <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
            {{ saving ? $t('common.saving') : $t('common.save') }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted, computed } from 'vue'
import { useI18n } from 'vue-i18n'
import api, { quizzesAPI } from '@/services/api'
import {
  omitKeys,
  quizOptionTranslationsPayload,
  quizQuestionTranslationsPayload,
  quizTranslationsPayload,
  translationField,
} from '@/utils/translationPayload'
import { activeSiteLocaleCodes } from '@/composables/useSiteLanguages'
import { useAuthStore } from '@/stores/auth'
import Swal from 'sweetalert2'
import QuizAttemptAllowances from '@/components/quiz/QuizAttemptAllowances.vue'
import QuizMarksSummary from '@/components/quiz/QuizMarksSummary.vue'
import QuizPreview from '@/components/quiz/QuizPreview.vue'

const props = defineProps<{
  courseId: string | number
}>()

const { t } = useI18n()
const authStore = useAuthStore()
const showDemoSeed = import.meta.env.DEV
const essayGradingRoute = computed(() => (authStore.isAdmin ? 'admin-essay-grading' : 'teacher-essay-grading'))

const loading = ref(false)
const saving = ref(false)
const showModal = ref(false)
const isEditing = ref(false)
const quizzes = ref<any[]>([])
const generatingDemo = ref(false)
const removedQuestionIds = ref<number[]>([])

const quizForm = ref({
  title: '',
  title_en: '',
  description: '',
  description_en: '',
  type: 'practice',
  time_limit_minutes: null,
  max_attempts: -1,
  passing_score: 70,
  shuffle_questions: false,
  shuffle_options: false,
  show_correct_answers: true,
  show_explanations: true,
  allow_review: true,
  status: 'draft',
  settings: {} as Record<string, any>,
  questions: [] as any[]
})

const quizStats = ref<any>(null)
const statsLoading = ref(false)

const activeModalTab = ref('info')
const editingQuizId = ref<number | null>(null)

const totalMarks = computed(() =>
  quizForm.value.questions.reduce((sum, q) => sum + (Number(q.points) || 0), 0)
)

const setFillBlankAnswers = (question: any, value: string) => {
  question.settings = {
    ...(question.settings || {}),
    answers: value.split(',').map((s) => s.trim()).filter(Boolean),
  }
}

const setQuestionSetting = (question: any, key: string, value: any) => {
  question.settings = { ...(question.settings || {}), [key]: value }
}

const moveQuestion = (index: number, direction: number) => {
  const newIndex = index + direction
  if (newIndex < 0 || newIndex >= quizForm.value.questions.length) return
  const questions = [...quizForm.value.questions]
  ;[questions[index], questions[newIndex]] = [questions[newIndex], questions[index]]
  questions.forEach((q, i) => { q.order_index = i + 1 })
  quizForm.value.questions = questions
}

const openAnalyticsTab = async () => {
  activeModalTab.value = 'analytics'
  if (editingQuizId.value) await loadQuizStats()
}

const loadQuizStats = async () => {
  if (!editingQuizId.value) return
  statsLoading.value = true
  try {
    const res = await quizzesAPI.getStats(editingQuizId.value)
    quizStats.value = res.data?.data || res.data
  } finally {
    statsLoading.value = false
  }
}

const exportAttemptsCsv = async () => {
  if (!editingQuizId.value) return
  const res = await quizzesAPI.exportAttempts(editingQuizId.value)
  const blob = new Blob([res.data], { type: 'text/csv' })
  const url = window.URL.createObjectURL(blob)
  const a = document.createElement('a')
  a.href = url
  a.download = `quiz-${editingQuizId.value}-attempts.csv`
  a.click()
  window.URL.revokeObjectURL(url)
}

const loadQuizzes = async () => {
  loading.value = true
  try {
    const response = await api.get(`/courses/${props.courseId}/quizzes`)
    quizzes.value = response.data?.data || response.data || []
  } catch (error: any) {
    console.error('Failed to load quizzes:', error)
  } finally {
    loading.value = false
  }
}

const openCreateModal = () => {
  isEditing.value = false
  editingQuizId.value = null
  removedQuestionIds.value = []
  activeModalTab.value = 'info'
  quizForm.value = {
    title: '',
    title_en: '',
    description: '',
    description_en: '',
    type: 'practice',
    time_limit_minutes: null,
    max_attempts: -1,
    passing_score: 70,
    shuffle_questions: false,
    shuffle_options: false,
    show_correct_answers: true,
    show_explanations: true,
    allow_review: true,
    status: 'draft',
    settings: {},
    questions: []
  }
  showModal.value = true
}

// Question Management
const addQuestion = () => {
  quizForm.value.questions.push({
    question: '',
    question_en: '',
    type: 'multiple_choice',
    points: 10,
    explanation: '',
    explanation_en: '',
    settings: {},
    options: [
      { option_text: '', option_text_en: '', is_correct: true, order_index: 1 },
      { option_text: '', option_text_en: '', is_correct: false, order_index: 2 },
      { option_text: '', option_text_en: '', is_correct: false, order_index: 3 },
      { option_text: '', option_text_en: '', is_correct: false, order_index: 4 }
    ],
    order_index: quizForm.value.questions.length + 1
  })
}

const removeQuestion = (index: number) => {
  const [removed] = quizForm.value.questions.splice(index, 1)
  if (removed?.id) {
    removedQuestionIds.value.push(removed.id)
  }
  quizForm.value.questions.forEach((q, i) => {
    q.order_index = i + 1
  })
}

const addOption = (questionIndex: number) => {
  const question = quizForm.value.questions[questionIndex]
  question.options.push({
    option_text: '',
    option_text_en: '',
    is_correct: false,
    order_index: question.options.length + 1
  })
}

const removeOption = (questionIndex: number, optionIndex: number) => {
  const question = quizForm.value.questions[questionIndex]
  question.options.splice(optionIndex, 1)
  // Update order indices
  question.options.forEach((o: any, i: number) => {
    o.order_index = i + 1
  })
}

const setCorrectOption = (questionIndex: number, optionIndex: number) => {
  const question = quizForm.value.questions[questionIndex]
  // Set all to false first
  question.options.forEach((o: any) => {
    o.is_correct = false
  })
  // Set selected as correct
  question.options[optionIndex].is_correct = true
}

const editQuiz = async (quiz: any) => {
  isEditing.value = true
  editingQuizId.value = quiz.id
  removedQuestionIds.value = []
  activeModalTab.value = 'info'

  try {
    const response = await api.get(`/quizzes/${quiz.id}`)
    const quizData = response.data?.data || response.data

    const questionsResponse = await quizzesAPI.getQuestions(quiz.id)
    const questions = (questionsResponse.data?.data || questionsResponse.data || [])
      .slice()
      .sort((a: any, b: any) => (a.order_index || 0) - (b.order_index || 0))

    quizForm.value = {
      title: translationField(quizData, 'ar', 'title') || quizData.title || '',
      title_en: translationField(quizData, 'en', 'title'),
      description: translationField(quizData, 'ar', 'description') || quizData.description || '',
      description_en: translationField(quizData, 'en', 'description'),
      type: quizData.type || 'practice',
      time_limit_minutes: quizData.time_limit_minutes,
      max_attempts: quizData.max_attempts ?? -1,
      passing_score: quizData.passing_score || 70,
      shuffle_questions: quizData.shuffle_questions ?? false,
      shuffle_options: quizData.shuffle_options ?? false,
      show_correct_answers: quizData.show_correct_answers ?? true,
      show_explanations: quizData.show_explanations ?? true,
      allow_review: quizData.allow_review ?? true,
      status: quizData.status || 'draft',
      settings: quizData.settings || {},
      questions: questions.map((q: any) => ({
        id: q.id,
        question: translationField(q, 'ar', 'question') || q.question || '',
        question_en: translationField(q, 'en', 'question'),
        type: q.type || 'multiple_choice',
        points: q.points || 10,
        explanation: translationField(q, 'ar', 'explanation') || q.explanation || '',
        explanation_en: translationField(q, 'en', 'explanation'),
        settings: q.settings || {},
        options: (q.options || []).map((o: any) => ({
          ...o,
          option_text: translationField(o, 'ar', 'option_text') || o.option_text || '',
          option_text_en: translationField(o, 'en', 'option_text'),
          explanation: translationField(o, 'ar', 'explanation') || o.explanation || '',
        })),
        order_index: q.order_index || 0
      }))
    }
    
    showModal.value = true
  } catch (error: any) {
    console.error('Failed to load quiz details:', error)
    Swal.fire({
      icon: 'error',
      title: t('common.error'),
      text: t('quizzes.error_loading'),
    })
  }
}

const closeModal = () => {
  showModal.value = false
  isEditing.value = false
  editingQuizId.value = null
  removedQuestionIds.value = []
}

const questionPayload = (questionData: any, index: number) => {
  const { options, id: _questionId, ...qData } = questionData
  const questionTranslations = quizQuestionTranslationsPayload(questionData, activeSiteLocaleCodes())
  return {
    ...omitKeys(qData as Record<string, unknown>, ['question', 'question_en', 'explanation', 'explanation_en']),
    order_index: index + 1,
    ...(questionTranslations ? { translations: questionTranslations } : {}),
    options: (options || []).map((o: any, j: number) => {
      const optionTranslations = quizOptionTranslationsPayload(o, activeSiteLocaleCodes())
      return {
        ...omitKeys(o as Record<string, unknown>, ['option_text', 'option_text_en', 'explanation', 'explanation_en']),
        order_index: j + 1,
        is_correct:
          questionData.type === 'matching' || questionData.type === 'drag_drop' ? true : o.is_correct,
        ...(optionTranslations ? { translations: optionTranslations } : {}),
      }
    }),
  }
}

const saveQuiz = async () => {
  saving.value = true
  const wasEditing = isEditing.value
  try {
    const { questions, ...quizData } = quizForm.value
    const translations = quizTranslationsPayload(quizForm.value, activeSiteLocaleCodes())
    const data = {
      ...omitKeys(quizData as Record<string, unknown>, ['title', 'title_en', 'description', 'description_en']),
      course_id: props.courseId,
      ...(translations ? { translations } : {}),
    }

    let quizId: number

    if (wasEditing && editingQuizId.value) {
      await api.put(`/quizzes/${editingQuizId.value}`, data)
      quizId = editingQuizId.value
    } else {
      const response = await api.post(`/courses/${props.courseId}/quizzes`, data)
      quizId = response.data?.data?.id || response.data?.id
    }

    const failures: string[] = []

    for (const questionId of [...removedQuestionIds.value]) {
      try {
        await quizzesAPI.deleteQuestion(questionId)
        removedQuestionIds.value = removedQuestionIds.value.filter((id) => id !== questionId)
      } catch (error: any) {
        failures.push(error.response?.data?.message || t('quizzes.error_saving'))
      }
    }

    if (failures.length) {
      await loadQuizzes()
      Swal.fire({
        icon: 'error',
        title: t('common.error'),
        text: t('quizzes.error_saving_questions', { count: failures.length }),
      })
      return
    }

    if (questions.length > 0 && quizId) {
      await Promise.all(questions.map(async (questionData, i) => {
        const payload = questionPayload(questionData, i)
        try {
          if (questionData.id) {
            await quizzesAPI.updateQuestion(questionData.id, payload)
          } else {
            const created = await quizzesAPI.createQuestion(quizId, payload)
            questionData.id = created.data?.data?.id || created.data?.id
          }
        } catch (error: any) {
          failures.push(questionData.question || String(i + 1))
        }
      }))
    }

    await loadQuizzes()

    if (failures.length) {
      Swal.fire({
        icon: 'error',
        title: t('common.error'),
        text: t('quizzes.error_saving_questions', { count: failures.length }),
      })
      return
    }

    closeModal()

    Swal.fire({
      icon: 'success',
      title: t('common.success'),
      text: wasEditing ? t('quizzes.quiz_updated') : t('quizzes.quiz_created'),
      toast: true,
      position: 'top-end',
      showConfirmButton: false,
      timer: 3000,
      timerProgressBar: true
    })
  } catch (error: any) {
    console.error('Failed to save quiz:', error)
    Swal.fire({
      icon: 'error',
      title: t('common.error'),
      text: error.response?.data?.message || t('quizzes.error_saving'),
    })
  } finally {
    saving.value = false
  }
}

const generateDemoQuizzes = async () => {
  const result = await Swal.fire({
    title: t('quizzes.generate_demo_confirm_title'),
    text: t('quizzes.generate_demo_confirm_text'),
    icon: 'question',
    showCancelButton: true,
    confirmButtonText: t('quizzes.generate_demo_confirm'),
    cancelButtonText: t('common.cancel'),
  })

  if (!result.isConfirmed) return

  generatingDemo.value = true
  
  const demoQuizzes = [
    {
      title: 'اختبار تدريبي: الجمع والطرح',
      description: 'اختبار تدريبي لممارسة عمليات الجمع والطرح الأساسية. لا يؤثر على الدرجة النهائية.',
      type: 'practice',
      time_limit_minutes: 20,
      max_attempts: -1,
      passing_score: 70,
      shuffle_questions: true,
      shuffle_options: true,
      show_correct_answers: true,
      show_explanations: true,
      allow_review: true,
      status: 'published',
      questions: [
        {
          question: 'كم ناتج جمع 5 + 3؟',
          type: 'multiple_choice',
          points: 10,
          explanation: 'عند جمع 5 و 3 نحصل على 8',
          options: [
            { option_text: '6', is_correct: false },
            { option_text: '7', is_correct: false },
            { option_text: '8', is_correct: true },
            { option_text: '9', is_correct: false }
          ]
        },
        {
          question: 'ما ناتج طرح 12 - 5؟',
          type: 'multiple_choice',
          points: 10,
          explanation: '12 ناقص 5 يساوي 7',
          options: [
            { option_text: '5', is_correct: false },
            { option_text: '6', is_correct: false },
            { option_text: '7', is_correct: true },
            { option_text: '8', is_correct: false }
          ]
        }
      ]
    },
    {
      title: 'اختبار محدد الدرجات: جدول الضرب',
      description: 'اختبار نهائي يحتسب ضمن الدرجة النهائية. اختبر معرفتك بجدول الضرب.',
      type: 'graded',
      time_limit_minutes: 30,
      max_attempts: 2,
      passing_score: 80,
      shuffle_questions: true,
      shuffle_options: true,
      show_correct_answers: false,
      show_explanations: false,
      allow_review: true,
      status: 'published',
      questions: [
        {
          question: 'كم ناتج ضرب 7 × 8؟',
          type: 'multiple_choice',
          points: 20,
          explanation: '7 مضروب في 8 يساوي 56',
          options: [
            { option_text: '54', is_correct: false },
            { option_text: '56', is_correct: true },
            { option_text: '58', is_correct: false },
            { option_text: '60', is_correct: false }
          ]
        },
        {
          question: 'ما ناتج 9 × 6؟',
          type: 'multiple_choice',
          points: 20,
          explanation: '9 مضروب في 6 يساوي 54',
          options: [
            { option_text: '52', is_correct: false },
            { option_text: '54', is_correct: true },
            { option_text: '56', is_correct: false },
            { option_text: '58', is_correct: false }
          ]
        }
      ]
    },
    {
      title: 'اختبار صواب/خطأ: الأعداد الطبيعية',
      description: 'اختبار سريع على الأعداد الطبيعية باستخدام أسئلة صواب وخطأ.',
      type: 'practice',
      time_limit_minutes: 10,
      max_attempts: -1,
      passing_score: 60,
      shuffle_questions: false,
      shuffle_options: false,
      show_correct_answers: true,
      show_explanations: true,
      allow_review: true,
      status: 'published',
      questions: [
        {
          question: 'الصفر هو عدد طبيعي',
          type: 'true_false',
          points: 10,
          explanation: 'خطأ - الأعداد الطبيعية تبدأ من 1 وليس من الصفر',
          options: [
            { option_text: 'صواب', is_correct: false },
            { option_text: 'خطأ', is_correct: true }
          ]
        },
        {
          question: 'جميع الأعداد الطبيعية أعداد موجبة',
          type: 'true_false',
          points: 10,
          explanation: 'صواب - الأعداد الطبيعية هي 1، 2، 3، ... وكلها موجبة',
          options: [
            { option_text: 'صواب', is_correct: true },
            { option_text: 'خطأ', is_correct: false }
          ]
        }
      ]
    },
    {
      title: 'استطلاع رأي: طريقة التعلم المفضلة',
      description: 'استطلاع رأي لمعرفة طريقة التعلم المفضلة لديك. لا توجد إجابات صحيحة أو خاطئة.',
      type: 'survey',
      time_limit_minutes: 5,
      max_attempts: 1,
      passing_score: 0,
      shuffle_questions: false,
      shuffle_options: false,
      show_correct_answers: false,
      show_explanations: false,
      allow_review: false,
      status: 'published',
      questions: [
        {
          question: 'ما هي طريقة التعلم المفضلة لديك؟',
          type: 'multiple_choice',
          points: 0,
          explanation: '',
          options: [
            { option_text: 'مقاطع الفيديو', is_correct: true },
            { option_text: 'القراءة والنصوص', is_correct: true },
            { option_text: 'التمارين العملية', is_correct: true },
            { option_text: 'الدروس المباشرة', is_correct: true }
          ]
        },
        {
          question: 'كم ساعة تخصص للدراسة يوميًا؟',
          type: 'multiple_choice',
          points: 0,
          explanation: '',
          options: [
            { option_text: 'أقل من ساعة', is_correct: true },
            { option_text: '1-2 ساعة', is_correct: true },
            { option_text: '2-4 ساعات', is_correct: true },
            { option_text: 'أكثر من 4 ساعات', is_correct: true }
          ]
        }
      ]
    }
  ]

  try {
    let successCount = 0
    for (const quizData of demoQuizzes) {
      try {
        const quizResponse = await api.post(`/courses/${props.courseId}/quizzes`, {
          type: quizData.type,
          course_id: props.courseId,
          time_limit_minutes: quizData.time_limit_minutes,
          max_attempts: quizData.max_attempts,
          passing_score: quizData.passing_score,
          shuffle_questions: quizData.shuffle_questions,
          shuffle_options: quizData.shuffle_options,
          show_correct_answers: quizData.show_correct_answers,
          show_explanations: quizData.show_explanations,
          allow_review: quizData.allow_review,
          status: quizData.status,
          translations: quizTranslationsPayload(quizData),
        })

        const quizId = quizResponse.data?.data?.id || quizResponse.data?.id

        if (quizId && quizData.questions) {
          for (let i = 0; i < quizData.questions.length; i++) {
            const questionData = quizData.questions[i]
            try {
              await api.post(`/quizzes/${quizId}/questions`, {
                type: questionData.type,
                points: questionData.points,
                order_index: i + 1,
                translations: quizQuestionTranslationsPayload(questionData),
                options: (questionData.options || []).map((optionData: any, j: number) => ({
                  is_correct: optionData.is_correct,
                  order_index: j + 1,
                  translations: quizOptionTranslationsPayload(optionData),
                })),
              })
            } catch (error) {
              console.error('Failed to create question:', questionData.question, error)
            }
          }
        }

        successCount++
      } catch (error) {
        console.error('Failed to create quiz:', quizData.title, error)
      }
    }

    await loadQuizzes()
    
    Swal.fire({
      icon: 'success',
      title: t('quizzes.demo_generated_title'),
      text: t('quizzes.demo_generated_text', { count: successCount }),
    })
  } catch (error: any) {
    console.error('Failed to generate demo quizzes:', error)
    Swal.fire({
      icon: 'error',
      title: t('common.error'),
      text: error.response?.data?.message || t('quizzes.demo_generation_failed'),
    })
  } finally {
    generatingDemo.value = false
  }
}

const confirmDeleteQuiz = async (quiz: any) => {
  const result = await Swal.fire({
    title: t('common.delete_named', { name: quiz.title }),
    text: t('quizzes.delete_confirm', { title: quiz.title }),
    focusCancel: true,
    customClass: { confirmButton: 'swal-confirm-delete' },
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: t('common.delete'),
    cancelButtonText: t('common.cancel'),
  })

  if (!result.isConfirmed) return

  try {
    await api.delete(`/quizzes/${quiz.id}`)
    await loadQuizzes()
    
    Swal.fire({
      icon: 'success',
      title: t('common.success'),
      text: t('quizzes.quiz_deleted'),
      toast: true,
      position: 'top-end',
      showConfirmButton: false,
      timer: 3000,
      timerProgressBar: true
    })
  } catch (error: any) {
    console.error('Failed to delete quiz:', error)
    Swal.fire({
      icon: 'error',
      title: t('common.error'),
      text: error.response?.data?.message || t('quizzes.error_deleting'),
    })
  }
}

onMounted(() => {
  loadQuizzes()
})
</script>
