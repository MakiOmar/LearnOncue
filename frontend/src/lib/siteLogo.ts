export type LogoSurface = 'dark' | 'light'

export type LogoPresentationSettings = {
  logo_url?: string
  mobile_logo_url?: string
  dark_logo_url?: string
  dark_mobile_logo_url?: string
  logo_display_mode?: string
  logo_height_desktop?: string | number
  logo_height_mobile?: string | number
  logo_show_site_name?: boolean | string | number
}

const clampHeight = (value: unknown, fallback: number): number => {
  const n = typeof value === 'number' ? value : Number.parseInt(String(value ?? ''), 10)
  if (!Number.isFinite(n)) return fallback
  return Math.min(96, Math.max(16, n))
}

const firstSrc = (...values: Array<string | undefined>): string => {
  for (const value of values) {
    const trimmed = String(value || '').trim()
    if (trimmed) return trimmed
  }
  return ''
}

export const parseLogoHeight = (value: unknown, fallback: number): number => clampHeight(value, fallback)

export const effectiveLogoDisplayMode = (settings: LogoPresentationSettings): 'image' | 'text' => {
  const mode = String(settings.logo_display_mode || '').toLowerCase()
  if (mode === 'text') return 'text'
  if (mode === 'image') return 'image'
  return settings.logo_url || settings.dark_logo_url ? 'image' : 'text'
}

export const logoDesktopSrc = (settings: LogoPresentationSettings, surface: LogoSurface = 'dark'): string => {
  if (surface === 'light') {
    return firstSrc(settings.dark_logo_url, settings.logo_url)
  }
  return firstSrc(settings.logo_url, settings.dark_logo_url)
}

export const logoMobileSrc = (settings: LogoPresentationSettings, surface: LogoSurface = 'dark'): string => {
  if (surface === 'light') {
    return firstSrc(
      settings.dark_mobile_logo_url,
      settings.dark_logo_url,
      settings.mobile_logo_url,
      settings.logo_url,
    )
  }
  return firstSrc(settings.mobile_logo_url, settings.logo_url, settings.dark_mobile_logo_url, settings.dark_logo_url)
}

export const logoShowsImage = (settings: LogoPresentationSettings, surface: LogoSurface = 'dark'): boolean =>
  effectiveLogoDisplayMode(settings) === 'image' && Boolean(logoDesktopSrc(settings, surface) || logoMobileSrc(settings, surface))

export const logoUsesDistinctMobileAsset = (settings: LogoPresentationSettings, surface: LogoSurface = 'dark'): boolean =>
  logoMobileSrc(settings, surface) !== logoDesktopSrc(settings, surface)

export const shouldShowSiteNameBesideLogo = (settings: LogoPresentationSettings): boolean => {
  if (effectiveLogoDisplayMode(settings) === 'text') return true
  if (!logoShowsImage(settings)) return true
  const raw = settings.logo_show_site_name
  if (raw === true || raw === 1 || raw === '1') return true
  if (raw === false || raw === 0 || raw === '0') return false
  return false
}

export const logoHeights = (settings: LogoPresentationSettings) => ({
  desktop: parseLogoHeight(settings.logo_height_desktop, 40),
  mobile: parseLogoHeight(settings.logo_height_mobile, 28),
})

/** Light header text means a dark surface; dark header text means a light surface. */
export const logoSurfaceFromHeaderForeground = (foreground: string | null | undefined): LogoSurface =>
  String(foreground || '').toLowerCase() === '#ffffff' ? 'dark' : 'light'
