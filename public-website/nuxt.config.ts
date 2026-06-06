// https://nuxt.com/docs/api/configuration/nuxt-config
export default defineNuxtConfig({
  devtools: { enabled: true },
  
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
  css: ['~/assets/css/main.css'],

  // App Configuration
  app: {
    head: {
      htmlAttrs: {
        dir: 'rtl',
        lang: 'ar'
      },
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
    },
    resolve: {
      alias: {
        'node:sqlite': './node_modules/node-sqlite-polyfill.js'
      }
    }
  },
  
  // Hooks to suppress known warnings
  hooks: {
    'build:before': () => {
      // Suppress middleware warning
      const originalWarn = console.warn
      console.warn = (...args: any[]) => {
        const message = args[0]
        if (typeof message === 'string' && message.includes('manifest-route-rule')) {
          return
        }
        originalWarn(...args)
      }
    }
  },

  // Nitro configuration to fix Node v21 compatibility
  nitro: {
    compatibilityDate: '2026-06-06',
    devProxy: {
      '/api': {
        target: 'http://127.0.0.1:8000/api',
        changeOrigin: true
      }
    },
    experimental: {
      wasm: false,
      database: false
    },
    externals: {
      inline: ['node:sqlite', 'better-sqlite3', 'db0']
    },
    alias: {
      'node:sqlite': 'unenv/runtime/mock/empty',
      'better-sqlite3': 'unenv/runtime/mock/empty'
    },
    esbuild: {
      options: {
        target: 'esnext'
      }
    },
    unenv: {
      external: ['node:sqlite', 'better-sqlite3']
    }
  },

  // Compatibility settings
  compatibilityDate: '2026-06-06'
})