<template>
  <div class="space-y-6">
    <div class="flex justify-between items-center">
      <h3 class="text-lg font-medium text-gray-900">{{ $t('courses.faqs') }}</h3>
      <div class="flex gap-3">
        <button
          @click="generateDemoFAQs"
          type="button"
          class="px-4 py-2 bg-purple-600 text-white rounded-lg hover:bg-purple-700 flex items-center text-sm"
        >
          <svg class="h-4 w-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
          </svg>
          {{ $t('courses.generate_demo_faqs') }}
        </button>
        <button
          @click="addFAQ"
          class="px-4 py-2 bg-primary-600 text-white rounded-lg hover:bg-primary-700 flex items-center"
        >
          <svg class="h-4 w-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
          </svg>
          {{ $t('courses.add_faq') }}
        </button>
      </div>
    </div>

    <div v-if="localFaqs.length === 0" class="text-center py-12 bg-gray-50 rounded-lg border-2 border-dashed border-gray-300">
      <p class="text-gray-500">{{ $t('courses.no_faqs_yet') }}</p>
      <button
        @click="addFAQ"
        class="mt-4 text-primary-600 hover:text-primary-700 text-sm font-medium"
      >
        {{ $t('courses.add_first_faq') }}
      </button>
    </div>

    <div v-else class="space-y-4">
      <div
        v-for="(faq, index) in localFaqs"
        :key="index"
        class="bg-white border border-gray-200 rounded-lg p-4"
      >
        <div class="space-y-3">
          <input
            v-model="faq.question"
            type="text"
            :placeholder="$t('courses.faq_question')"
            class="w-full px-4 py-2 border border-gray-300 rounded-lg font-medium"
          />
          <textarea
            v-model="faq.answer"
            rows="3"
            :placeholder="$t('courses.faq_answer')"
            class="w-full px-4 py-2 border border-gray-300 rounded-lg"
          ></textarea>
          <div class="flex justify-end">
            <button
              @click.prevent="removeFAQ(index)"
              type="button"
              class="px-3 py-1.5 text-red-600 hover:text-red-800 hover:bg-red-50 rounded text-sm font-medium transition-colors"
            >
              <svg class="h-4 w-4 inline-block mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
              </svg>
              {{ $t('common.remove') }}
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, watch } from 'vue'
import { useI18n } from 'vue-i18n'
import Swal from 'sweetalert2'

const props = withDefaults(defineProps<{
  faqs?: Array<{question: string, answer: string}>
  courseId: string | number
}>(), {
  faqs: () => []
})

const emit = defineEmits(['update:faqs'])

const { t } = useI18n()
const localFaqs = ref<Array<{question: string, answer: string}>>([...(props.faqs || [])])

watch(
  () => props.faqs,
  (newVal) => {
    localFaqs.value = [...(newVal || [])]
  },
  { deep: true }
)

const addFAQ = () => {
  localFaqs.value.push({ question: '', answer: '' })
}

const removeFAQ = (index: number) => {
  localFaqs.value.splice(index, 1)
}

watch(localFaqs, (newVal) => {
  const filteredFaqs = newVal.filter(faq => faq.question.trim() !== '' || faq.answer.trim() !== '')
  emit('update:faqs', filteredFaqs)
}, { deep: true })

const generateDemoFAQs = () => {
  const demoFAQs = [
    {
      question: 'ما هي المدة الزمنية المطلوبة لإكمال هذه الدورة؟',
      answer: 'يمكنك إكمال الدورة خلال 4-6 أسابيع بمعدل 3-5 ساعات أسبوعياً. ومع ذلك، يمكنك التعلم بالوتيرة التي تناسبك حيث أن المحتوى متاح لك بشكل دائم.'
    },
    {
      question: 'هل أحتاج إلى خبرة سابقة؟',
      answer: 'لا، هذه الدورة مصممة للمبتدئين. كل ما تحتاجه هو الرغبة في التعلم والالتزام بإكمال الدروس والتمارين العملية.'
    },
    {
      question: 'هل سأحصل على شهادة عند الانتهاء؟',
      answer: 'نعم، ستحصل على شهادة إتمام معتمدة بعد إنهاء جميع الدروس والاختبارات بنجاح. يمكنك مشاركة هذه الشهادة على LinkedIn أو في سيرتك الذاتية.'
    },
    {
      question: 'ما هي طرق الدفع المتاحة؟',
      answer: 'نقبل جميع بطاقات الائتمان الرئيسية (Visa, MasterCard, American Express)، بالإضافة إلى PayPal والمحافظ الإلكترونية المحلية.'
    },
    {
      question: 'هل يمكنني الوصول للمحتوى بعد إتمام الدورة؟',
      answer: 'نعم، لديك وصول مدى الحياة لجميع محتويات الدورة بما في ذلك التحديثات المستقبلية. يمكنك العودة ومراجعة أي درس في أي وقت.'
    },
    {
      question: 'هل يوجد دعم فني إذا واجهت مشكلة؟',
      answer: 'بالتأكيد! نوفر دعماً فنياً متاحاً على مدار الساعة عبر البريد الإلكتروني والدردشة المباشرة. كما يمكنك طرح الأسئلة في منتدى الطلاب للحصول على مساعدة من المجتمع.'
    },
    {
      question: 'هل يمكنني استرداد أموالي إذا لم تعجبني الدورة؟',
      answer: 'نعم، نقدم ضمان استرداد الأموال لمدة 30 يوماً. إذا لم تكن راضياً عن الدورة لأي سبب، يمكنك طلب استرداد كامل المبلغ خلال أول 30 يوماً من الشراء.'
    }
  ]

  localFaqs.value = [...demoFAQs]

  Swal.fire({
    icon: 'success',
    title: t('courses.demo_data_generated'),
    text: t('courses.demo_faqs_generated', { count: demoFAQs.length }),
    customClass: {
      confirmButton: 'swal2-confirm-custom'
    },
    buttonsStyling: false
  })
}
</script>

