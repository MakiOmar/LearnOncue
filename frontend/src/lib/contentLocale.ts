const API_BASE_URL = import.meta.env.VITE_API_URL || '/api'
const STORAGE_KEY = 'contentLocale'
const ACTIVE_KEY = 'active_content_locales'

export type ContentLanguage = {
  code: string
  name?: string
  native_name?: string
  is_active?: boolean
  is_default?: boolean
}

let activeCodes: string[] = readCachedActiveCodes()
let defaultCode = 'ar'

function readCachedActiveCodes(): string[] {
  try {
    const parsed = JSON.parse(sessionStorage.getItem(ACTIVE_KEY) || 'null')
    return Array.isArray(parsed) ? parsed.filter((code) => typeof code === 'string' && code) : []
  } catch {
    return []
  }
}

function writeCachedActiveCodes(codes: string[]) {
  try {
    sessionStorage.setItem(ACTIVE_KEY, JSON.stringify(codes))
  } catch {
    // ignore quota / private mode
  }
}

function uiLocale(): string {
  return document.documentElement.lang === 'en' ? 'en' : 'ar'
}

export function storedContentLocale(): string {
  try {
    return localStorage.getItem(STORAGE_KEY) || uiLocale()
  } catch {
    return uiLocale()
  }
}

export function requestContentLocale(): string {
  const stored = storedContentLocale()
  if (activeCodes.length && !activeCodes.includes(stored)) {
    return defaultCode
  }
  return stored
}

export function setStoredContentLocale(code: string) {
  try {
    localStorage.setItem(STORAGE_KEY, code)
  } catch {
    // ignore quota / private mode
  }
}

export function rememberActiveContentLocales(languages: ContentLanguage[]) {
  const active = languages.filter((row) => row.is_active !== false && row.code)
  activeCodes = active.map((row) => row.code)
  defaultCode = active.find((row) => row.is_default)?.code || activeCodes[0] || 'ar'
  writeCachedActiveCodes(activeCodes)

  const stored = storedContentLocale()
  if (!activeCodes.length) {
    return
  }
  if (!localStorage.getItem(STORAGE_KEY) || !activeCodes.includes(stored)) {
    setStoredContentLocale(defaultCode)
  }
}

export async function bootstrapContentLocale(): Promise<ContentLanguage[]> {
  try {
    const response = await fetch(`${API_BASE_URL}/languages`, {
      headers: { Accept: 'application/json' },
    })
    if (!response.ok) {
      throw new Error('languages')
    }
    const payload = await response.json()
    const rows = Array.isArray(payload?.data) ? (payload.data as ContentLanguage[]) : []
    rememberActiveContentLocales(rows)
    return rows.filter((row) => row.is_active !== false)
  } catch {
    const stored = localStorage.getItem(STORAGE_KEY)
    if (stored && activeCodes.length && !activeCodes.includes(stored)) {
      setStoredContentLocale(defaultCode)
    } else if (stored && !activeCodes.length && stored !== uiLocale()) {
      try {
        localStorage.removeItem(STORAGE_KEY)
      } catch {
        // ignore
      }
    }
    return []
  }
}
