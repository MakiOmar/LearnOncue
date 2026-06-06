import { createI18n } from 'vue-i18n'
import en from '~/locales/en.json'
import ar from '~/locales/ar.json'

export default defineNuxtPlugin(({ vueApp }) => {
  const savedLocale = import.meta.client
    ? (localStorage.getItem('selectedLanguage') || 'ar')
    : 'ar'

  const i18n = createI18n({
    legacy: false,
    globalInjection: true,
    locale: savedLocale,
    fallbackLocale: 'ar',
    messages: {
      en,
      ar
    }
  })

  vueApp.use(i18n)

  return {
    provide: {
      i18n
    }
  }
})

