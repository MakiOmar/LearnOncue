import { describe, expect, it } from 'vitest'
import { BLANK_FAVICON_HREF, siteFaviconHref } from './siteFavicon'

describe('siteFaviconHref', () => {
  it('returns the configured favicon URL', () => {
    expect(siteFaviconHref(' https://cdn.example.test/favicon.png ')).toBe(
      'https://cdn.example.test/favicon.png',
    )
  })

  it('does not fall back to the default icon file', () => {
    expect(siteFaviconHref('')).toBe(BLANK_FAVICON_HREF)
    expect(siteFaviconHref(null)).toBe(BLANK_FAVICON_HREF)
    expect(siteFaviconHref(undefined)).toBe(BLANK_FAVICON_HREF)
    expect(BLANK_FAVICON_HREF).not.toContain('favicon.ico')
  })
})
