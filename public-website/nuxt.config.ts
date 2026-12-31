// https://nuxt.com/docs/api/configuration/nuxt-config
export default defineNuxtConfig({
  // Disable devtools in production builds (can break preview SSR)
  devtools: { enabled: process.env.NODE_ENV !== 'production' },
  
  // Enable SSR for SEO
  ssr: true,
  
  // Suppress known Nuxt middleware warnings
  router: {
    options: {
      strict: false
    }
  },
  
  // Modules
  modules: [
    '@nuxtjs/tailwindcss',
    '@nuxtjs/google-fonts'
  ],

  // Google Fonts Configuration
  googleFonts: {
    families: {
      Cairo: [300, 400, 500, 600, 700, 800, 900]
    },
    display: 'swap',
    preload: true,
    download: true
  },

  // CSS Configuration
  css: ['~/assets/css/main.css', '~/assets/css/home-redesign.css'],

  // App Configuration
  app: {
    head: {
      meta: [
        { charset: 'utf-8' },
        { name: 'viewport', content: 'width=device-width, initial-scale=1' },
        { name: 'format-detection', content: 'telephone=no' }
      ]
    }
  },

  // Runtime Configuration
  runtimeConfig: {
    // Private keys (only available on server-side)
    apiSecret: process.env.API_SECRET,
    
    // Public keys (exposed to client-side)
    public: {
      // Browser requests use same-origin /api (proxied to Laravel in dev)
      apiBase: process.env.NUXT_PUBLIC_API_BASE || '/api',
      // SSR/server-side requests hit Laravel directly
      apiServerBase: process.env.NUXT_PUBLIC_API_SERVER_BASE || 'http://127.0.0.1:8000/api',
      siteUrl: process.env.NUXT_PUBLIC_SITE_URL || 'http://localhost:3000'
    }
  },

  // TypeScript Configuration
  typescript: {
    strict: false,
    typeCheck: false
  },

  // Development Configuration
  devServer: {
    port: 3000
  },

  // Disable problematic features
  experimental: {
    payloadExtraction: false
  },

  // Vite configuration to fix module issues
  vite: {
    optimizeDeps: {
      exclude: ['@unhead/vue']
    }
  },

  // Nitro configuration
  nitro: {
    compatibilityDate: '2024-11-01',
    devProxy: {
      '/api': {
        target: 'http://127.0.0.1:8000/api',
        changeOrigin: true
      },
      '/dashboard': {
        target: 'http://127.0.0.1:5173/dashboard',
        changeOrigin: true
      }
    },
    // Local `nuxt dev` proxies /api and /dashboard. Production Apache/Passenger
    // serves those paths, so the built server must not forward them to localhost.
    routeRules: {
      ...(process.env.NODE_ENV === 'production' ? {
        '/**': {
          headers: {
            'X-Content-Type-Options': 'nosniff',
            'X-Frame-Options': 'SAMEORIGIN',
            'Referrer-Policy': 'strict-origin-when-cross-origin',
            'Permissions-Policy': 'camera=(), microphone=(), geolocation=(), payment=()',
            'Strict-Transport-Security': 'max-age=31536000; includeSubDomains'
          }
        }
      } : {
        '/api/**': { proxy: 'http://127.0.0.1:8000/api/**' },
        '/dashboard/**': { proxy: 'http://127.0.0.1:5173/dashboard/**' }
      }),
      '/courses/*/checkout': { headers: { 'Cache-Control': 'private, no-store' } },
      '/payments/**': { headers: { 'Cache-Control': 'private, no-store' } },
      '/payment-requests/**': { headers: { 'Cache-Control': 'private, no-store' } },
      '/purchases': { headers: { 'Cache-Control': 'private, no-store' } },
      '/student/**': { headers: { 'Cache-Control': 'private, no-store' } },
      '/profile': { headers: { 'Cache-Control': 'private, no-store' } }
    }
  },

  // Compatibility settings
  compatibilityDate: '2024-11-01',

  hooks: {
    'pages:extend'(pages) {
      const englishMirrors = pages
        .filter((page) => page.path && !page.path.startsWith('/en'))
        .map((page) => ({
          ...page,
          path: page.path === '/' ? '/en' : `/en${page.path}`,
          name: page.name ? `${String(page.name)}___en` : undefined,
        }))

      pages.push(...englishMirrors)
    },
  },
})