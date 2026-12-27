const HEX6 = /^#[0-9a-f]{6}$/i

export function normalizeHex(color: string | null | undefined): string | null {
  if (!color || !HEX6.test(color)) return null
  return color.toLowerCase()
}

function parseRgb(hex: string): [number, number, number] {
  return [1, 3, 5].map((i) => parseInt(hex.slice(i, i + 2), 16)) as [number, number, number]
}

function toHex(rgb: [number, number, number]): string {
  return `#${rgb.map((v) => Math.max(0, Math.min(255, Math.round(v))).toString(16).padStart(2, '0')).join('')}`
}

const luminance = (rgb: number[]) => {
  const [r, g, b] = rgb.map((value) => {
    const c = value / 255
    return c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4
  })
  return 0.2126 * r + 0.7152 * g + 0.0722 * b
}

export function contrastWithWhite(color: string | null | undefined, fallback = '#0f766e') {
  const hex = normalizeHex(color) || normalizeHex(fallback) || '#0f766e'
  let rgb = parseRgb(hex)
  while (1.05 / (luminance(rgb) + 0.05) < 4.6) {
    rgb = rgb.map((value) => Math.floor(value * 0.95)) as [number, number, number]
  }
  return toHex(rgb)
}

function contrastRatio(fg: string, bg: string) {
  const l1 = luminance(parseRgb(fg))
  const l2 = luminance(parseRgb(bg))
  const lighter = Math.max(l1, l2)
  const darker = Math.min(l1, l2)
  return (lighter + 0.05) / (darker + 0.05)
}

export function passesAaOnWhite(hex: string) {
  return contrastRatio(hex, '#ffffff') >= 4.5
}

export function darken(hex: string, factor = 0.12): string {
  const rgb = parseRgb(hex)
  return toHex(rgb.map((v) => v * (1 - factor)) as [number, number, number])
}

export function mixWithWhite(hex: string, whiteFraction: number): string {
  const rgb = parseRgb(hex)
  const w = Math.max(0, Math.min(1, whiteFraction))
  return toHex(rgb.map((v) => v * (1 - w) + 255 * w) as [number, number, number])
}

/** Filled buttons and focus rings: prefer accent when it carries white text, else primary. */
export function actionColor(primary: string | null | undefined, accent: string | null | undefined, fallbacks: { primary: string; accent: string }) {
  const p = normalizeHex(primary) || fallbacks.primary
  const a = normalizeHex(accent) || fallbacks.accent
  if (passesAaOnWhite(a)) return contrastWithWhite(a, fallbacks.accent)
  if (passesAaOnWhite(p)) return contrastWithWhite(p, fallbacks.primary)
  return contrastWithWhite(a, fallbacks.accent)
}

export type BrandColorTokens = {
  brandPrimary: string
  brandAccent: string
  accent: string
  accentHover: string
  accentActive: string
  accentMutedBg: string
  accentMutedFg: string
  accentFocusRing: string
}

export const PLATFORM_COLOR_DEFAULTS = {
  primary: '#0c2c58',
  accent: '#34841c',
} as const

export const PLATFORM_NAME_FALLBACK = {
  en: 'Learning platform',
  ar: 'منصة تعليمية',
} as const

export function computeBrandTokens(
  primary: string | null | undefined,
  accentColor: string | null | undefined,
): BrandColorTokens {
  const brandPrimary = normalizeHex(primary) || PLATFORM_COLOR_DEFAULTS.primary
  const brandAccent = normalizeHex(accentColor) || PLATFORM_COLOR_DEFAULTS.accent
  const action = actionColor(brandPrimary, brandAccent, {
    primary: PLATFORM_COLOR_DEFAULTS.primary,
    accent: PLATFORM_COLOR_DEFAULTS.accent,
  })
  const accentMutedBg = mixWithWhite(action, 0.92)
  const accentMutedFg = darken(action, 0.35)
  return {
    brandPrimary,
    brandAccent,
    accent: action,
    accentHover: darken(action, 0.1),
    accentActive: darken(action, 0.18),
    accentMutedBg,
    accentMutedFg,
    accentFocusRing: mixWithWhite(action, 0.75),
  }
}

export function foregroundOnBackground(color: string | null | undefined): '#ffffff' | '#0f172a' {
  const hex = normalizeHex(color) || PLATFORM_COLOR_DEFAULTS.primary
  return luminance(parseRgb(hex)) > 0.45 ? '#0f172a' : '#ffffff'
}

export function applyBrandTokensToElement(el: HTMLElement, tokens: BrandColorTokens) {
  el.style.setProperty('--brand-primary', tokens.brandPrimary)
  el.style.setProperty('--brand-accent', tokens.brandAccent)
  el.style.setProperty('--accent', tokens.accent)
  el.style.setProperty('--accent-hover', tokens.accentHover)
  el.style.setProperty('--accent-active', tokens.accentActive)
  el.style.setProperty('--accent-muted-bg', tokens.accentMutedBg)
  el.style.setProperty('--accent-muted-fg', tokens.accentMutedFg)
  el.style.setProperty('--accent-focus-ring', tokens.accentFocusRing)
}