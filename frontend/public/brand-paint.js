/* Pre-paint brand tokens from cached settings (mirrors src/lib/brandColors.ts). */
;(function () {
  var DEFAULT_PRIMARY = '#0c2c58'
  var DEFAULT_ACCENT = '#34841c'

  function hex6(color) {
    return typeof color === 'string' && /^#[0-9a-f]{6}$/i.test(color) ? color.toLowerCase() : null
  }

  function parseRgb(hex) {
    return [1, 3, 5].map(function (i) {
      return parseInt(hex.slice(i, i + 2), 16)
    })
  }

  function toHex(rgb) {
    return (
      '#' +
      rgb
        .map(function (v) {
          return Math.max(0, Math.min(255, Math.round(v))).toString(16).padStart(2, '0')
        })
        .join('')
    )
  }

  function luminance(rgb) {
    var parts = rgb.map(function (value) {
      var c = value / 255
      return c <= 0.03928 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4)
    })
    return 0.2126 * parts[0] + 0.7152 * parts[1] + 0.0722 * parts[2]
  }

  function contrastWithWhite(hex, fallback) {
    var base = hex6(hex) || hex6(fallback) || DEFAULT_ACCENT
    var rgb = parseRgb(base)
    while (1.05 / (luminance(rgb) + 0.05) < 4.6) {
      rgb = rgb.map(function (v) {
        return Math.floor(v * 0.95)
      })
    }
    return toHex(rgb)
  }

  function contrastRatio(fg, bg) {
    var l1 = luminance(parseRgb(fg))
    var l2 = luminance(parseRgb(bg))
    var lighter = Math.max(l1, l2)
    var darker = Math.min(l1, l2)
    return (lighter + 0.05) / (darker + 0.05)
  }

  function passesAaOnWhite(hex) {
    return contrastRatio(hex, '#ffffff') >= 4.5
  }

  function darken(hex, factor) {
    var rgb = parseRgb(hex)
    return toHex(
      rgb.map(function (v) {
        return v * (1 - factor)
      }),
    )
  }

  function mixWithWhite(hex, whiteFraction) {
    var rgb = parseRgb(hex)
    var w = Math.max(0, Math.min(1, whiteFraction))
    return toHex(
      rgb.map(function (v) {
        return v * (1 - w) + 255 * w
      }),
    )
  }

  function actionColor(primary, accent) {
    var p = hex6(primary) || DEFAULT_PRIMARY
    var a = hex6(accent) || DEFAULT_ACCENT
    if (passesAaOnWhite(a)) return contrastWithWhite(a, DEFAULT_ACCENT)
    if (passesAaOnWhite(p)) return contrastWithWhite(p, DEFAULT_PRIMARY)
    return contrastWithWhite(a, DEFAULT_ACCENT)
  }

  function applyBrandPaint(brand) {
    if (!brand || !document.documentElement) return
    var tokens = {
      brandPrimary: hex6(brand.primary_color) || DEFAULT_PRIMARY,
      brandAccent: hex6(brand.accent_color) || DEFAULT_ACCENT,
    }
    var accent = actionColor(tokens.brandPrimary, tokens.brandAccent)
  var el = document.documentElement
    el.style.setProperty('--brand-primary', tokens.brandPrimary)
    el.style.setProperty('--brand-accent', tokens.brandAccent)
    el.style.setProperty('--accent', accent)
    el.style.setProperty('--accent-hover', darken(accent, 0.1))
    el.style.setProperty('--accent-active', darken(accent, 0.18))
    el.style.setProperty('--accent-muted-bg', mixWithWhite(accent, 0.92))
    el.style.setProperty('--accent-muted-fg', darken(accent, 0.35))
    el.style.setProperty('--accent-focus-ring', mixWithWhite(accent, 0.75))
  }

  window.__applyBrandPaint = applyBrandPaint
})()