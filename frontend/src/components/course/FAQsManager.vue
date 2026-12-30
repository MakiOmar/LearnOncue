<template>
  <div class="space-y-6">
    <div class="flex flex-wrap justify-between items-center gap-3">
      <h3 class="text-lg font-medium text-gray-900">{{ $t('courses.faqs') }}</h3>
      <div class="flex flex-wrap gap-2">
        <button
          @click="generateDemoFAQs"
          type="button"
          class="btn-ghost"
        >
          <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
          </svg>
          {{ $t('courses.generate_demo_faqs') }}
        </button>
        <button
          @click="addFAQ"
          type="button" class="btn-secondary"
        >
          <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
          </svg>
          {{ $t('courses.add_faq') }}
        </button>
      </div>
    </div>

    <div v-if="!faqs || faqs.length === 0" class="text-center py-12 bg-gray-50 rounded-lg border-2 border-dashed border-gray-300">
      <p class="text-slate-600">{{ $t('courses.no_faqs_yet') }}</p>
      <button
        @click="addFAQ"
        type="button" class="btn-secondary mt-4"
      >
        {{ $t('courses.add_first_faq') }}
      </button>
    </div>

    <div v-else class="space-y-4">
      <div
        v-for="(faq, index) in faqs"
        :key="index"
        class="bg-white border border-gray-200 rounded-lg p-4"
      >
        <div class="space-y-3">
          <input
            v-model="faq.question"
            type="text"
            :placeholder="$t('courses.faq_question')" :aria-label="$t('courses.faq_question')"
            class="input-field font-medium"
          />
          <textarea
            v-model="faq.answer"
            rows="3"
            :placeholder="$t('courses.faq_answer')" :aria-label="$t('courses.faq_answer')"
            class="form-textarea"
          ></textarea>
          <div class="flex justify-end">
            <button
              @click.prevent="removeFAQ(index)"
              type="button"
              class="btn-ghost text-red-700"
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
import { useI18n } from 'vue-i18n'
import Swal from 'sweetalert2'

defineProps<{
  courseId: string | number
}>()

const faqs = defineModel<Array<{ question: string; answer: string }>>('faqs', {
  default: () => [],
})

const { t } = useI18n()

const addFAQ = () => {
  if (!faqs.value) {
    faqs.value = []
  }
  faqs.value.push({ question: '', answer: '' })
}

const removeFAQ = (index: number) => {
  faqs.value?.splice(index, 1)
}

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

  faqs.value = [...demoFAQs]

  Swal.fire({
    icon: 'success',
    title: t('courses.demo_data_generated'),
    text: t('courses.demo_faqs_generated', { count: demoFAQs.length }),
  })
}
</script>
