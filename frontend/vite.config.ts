import { fileURLToPath, URL } from 'node:url'

import { defineConfig, type Plugin } from 'vite'
import vue from '@vitejs/plugin-vue'
import vueDevTools from 'vite-plugin-vue-devtools'

const BLANK_FAVICON_HREF = 'data:,'
const LOCAL_API_ORIGIN = 'http://127.0.0.1:8000'

const escapeAttr = (value: string) =>
  value.replace(/&/g, '&amp;').replace(/"/g, '&quot;').replace(/</g, '&lt;')

const settingsEndpoint = () => {
  const api = String(process.env.VITE_API_URL || '').trim()
  if (/^https?:\/\//i.test(api)) return `${api.replace(/\/$/, '')}/settings`
  return `${LOCAL_API_ORIGIN}/api/settings`
}

const readConfiguredFavicon = async (): Promise<string> => {
  const controller = new AbortController()
  const timer = setTimeout(() => controller.abort(), 1500)
  try {
    const response = await fetch(settingsEndpoint(), {
      signal: controller.signal,
      headers: { Accept: 'application/json' },
    })
    if (!response.ok) return ''
    const payload = (await response.json()) as { data?: { favicon_url?: string } }
    return String(payload?.data?.favicon_url || '').trim()
  } catch {
    return ''
  } finally {
    clearTimeout(timer)
  }
}

const siteFaviconHtmlPlugin = (): Plugin => ({
  name: 'site-favicon-html',
  transformIndexHtml: {
    order: 'pre',
    async handler(html) {
      const href = escapeAttr((await readConfiguredFavicon()) || BLANK_FAVICON_HREF)
      const tag = `<link rel="icon" href="${href}">`
      if (/<link\s+rel=["']icon["'][^>]*>/i.test(html)) {
        return html.replace(/<link\s+rel=["']icon["'][^>]*>/i, tag)
      }
      return html.replace(/<\/head>/i, `    ${tag}\n  </head>`)
    },
  },
})

// https://vite.dev/config/
export default defineConfig({
  base: '/dashboard/',
  plugins: [
    siteFaviconHtmlPlugin(),
    vue(),
    ...(process.env.NODE_ENV === 'development' ? [vueDevTools()] : []),
  ],
  resolve: {
    alias: {
      '@': fileURLToPath(new URL('./src', import.meta.url))
    },
  },
  optimizeDeps: {
    exclude: ['vue-demi']
  },
  server: {
    port: 5173,
    host: true,
    fs: {
      strict: false
    },
    proxy: {
      '/api': {
        target: LOCAL_API_ORIGIN,
        changeOrigin: true
      }
    }
  },
  define: {
    global: 'globalThis',
  },
  css: {
    devSourcemap: true
  }
})
