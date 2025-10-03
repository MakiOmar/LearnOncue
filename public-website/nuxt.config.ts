// https://nuxt.com/docs/api/configuration/nuxt-config
export default defineNuxtConfig({
  devtools: { enabled: true },
  
  // Enable SSR for SEO
  ssr: true,
  
  // Modules
  modules: [
    '@nuxtjs/tailwindcss',
    '@nuxtjs/i18n',
    '@pinia/nuxt',
    '@nuxtjs/seo',
    '@nuxtjs/pwa'
  ],

  // SEO Configuration
  seo: {
    redirectToCanonicalSiteUrl: true
  },

  // Site Configuration
  site: {
    url: process.env.NUXT_PUBLIC_SITE_URL || 'http://localhost:3000',
    name: 'LearnOnCue',
    description: 'Comprehensive educational platform for Egyptian schools',
    defaultLocale: 'en'
  },

  // Internationalization
  i18n: {
    locales: [
      { code: 'en', name: 'English', iso: 'en-US', dir: 'ltr' },
      { code: 'ar', name: 'العربية', iso: 'ar-EG', dir: 'rtl' }
    ],
    defaultLocale: 'en',
    strategy: 'prefix_except_default',
    detectBrowserLanguage: {
      useCookie: true,
      cookieKey: 'i18n_redirected',
      redirectOn: 'root'
    }
  },

  // PWA Configuration
  pwa: {
    registerType: 'autoUpdate',
    workbox: {
      navigateFallback: '/',
      globPatterns: ['**/*.{js,css,html,png,svg,ico}']
    },
    client: {
      installPrompt: true
    },
    devOptions: {
      enabled: true
    }
  },

  // CSS Configuration
  css: ['~/assets/css/main.css'],

  // Runtime Configuration
  runtimeConfig: {
    // Private keys (only available on server-side)
    apiSecret: process.env.API_SECRET,
    
    // Public keys (exposed to client-side)
    public: {
      apiBase: process.env.NUXT_PUBLIC_API_BASE || 'http://localhost:8000/api',
      siteUrl: process.env.NUXT_PUBLIC_SITE_URL || 'http://localhost:3000'
    }
  },

  // Build Configuration
  nitro: {
    prerender: {
      routes: [
        '/',
        '/courses',
        '/teachers',
        '/about',
        '/contact'
      ]
    }
  },

  // App Configuration
  app: {
    head: {
      title: 'LearnOnCue - Educational Platform for Egyptian Schools',
      meta: [
        { charset: 'utf-8' },
        { name: 'viewport', content: 'width=device-width, initial-scale=1' },
        { name: 'description', content: 'Comprehensive educational platform for Egyptian schools with recorded lessons and private tutoring sessions' },
        { name: 'keywords', content: 'education, egyptian schools, online learning, courses, tutoring' },
        { name: 'author', content: 'LearnOnCue' },
        { property: 'og:type', content: 'website' },
        { property: 'og:site_name', content: 'LearnOnCue' },
        { property: 'og:locale', content: 'en_US' },
        { property: 'og:locale:alternate', content: 'ar_EG' },
        { name: 'twitter:card', content: 'summary_large_image' },
        { name: 'twitter:site', content: '@learnoncue' }
      ],
      link: [
        { rel: 'icon', type: 'image/x-icon', href: '/favicon.ico' },
        { rel: 'preconnect', href: 'https://fonts.googleapis.com' },
        { rel: 'preconnect', href: 'https://fonts.gstatic.com', crossorigin: '' }
      ]
    }
  },

  // TypeScript Configuration
  typescript: {
    strict: true,
    typeCheck: true
  },

  // Development Configuration
  devServer: {
    port: 3000
  }
})