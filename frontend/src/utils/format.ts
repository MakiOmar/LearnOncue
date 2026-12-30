import { i18n } from '@/i18n'

const DAY = 86_400_000

const intlLocale = () => `${i18n.global.locale.value === 'ar' ? 'ar-EG' : 'en-GB'}-u-nu-latn`

export function formatNumber(value: number | string | null | undefined, options: Intl.NumberFormatOptions = {}) {
  if (value === null || value === undefined || value === '') return '—'
  const number = Number(value)
  return Number.isFinite(number) ? new Intl.NumberFormat(intlLocale(), options).format(number) : '—'
}

type MoneyCurrency = {
  symbol?: string | null
  code?: string | null
  position?: string | null
  decimal_places?: number | null
}

export function formatMoney(
  value: number | string | null | undefined,
  currency?: MoneyCurrency | string | null,
) {
  if (value === null || value === undefined || value === '') return '—'
  const amount = Number(value)
  if (!Number.isFinite(amount)) return '—'

  if (typeof currency === 'string' && currency) {
    return formatCurrency(value, currency)
  }

  const meta = currency as MoneyCurrency | null | undefined
  const decimals = typeof meta?.decimal_places === 'number' ? meta.decimal_places : 2
  const formatted = formatNumber(amount, { minimumFractionDigits: decimals, maximumFractionDigits: decimals })
  const symbol = (meta?.symbol || meta?.code || '').trim()
  if (!symbol) return formatted
  if (meta?.position === 'before') return `${symbol}${formatted}`
  return `${formatted} ${symbol}`
}

export function formatCurrency(value: number | string | null | undefined, currency?: string | null) {
  const amount = formatNumber(value, { minimumFractionDigits: 0, maximumFractionDigits: 2 })
  return currency && amount !== '—' ? `${amount} ${currency}` : amount
}

export function formatAbsoluteDate(value: string | Date | null | undefined) {
  if (!value) return '—'
  const date = new Date(value)
  if (Number.isNaN(date.getTime())) return '—'
  return new Intl.DateTimeFormat(intlLocale(), { day: '2-digit', month: 'short', year: 'numeric' }).format(date)
}

export function formatDate(value: string | Date | null | undefined) {
  if (!value) return '—'
  const date = new Date(value)
  if (Number.isNaN(date.getTime())) return '—'
  const elapsed = Date.now() - date.getTime()
  if (elapsed < 0 || elapsed >= 7 * DAY) return formatAbsoluteDate(date)
  const relative = new Intl.RelativeTimeFormat(intlLocale(), { numeric: 'auto' })
  if (elapsed >= DAY) return relative.format(-Math.floor(elapsed / DAY), 'day')
  if (elapsed >= 3_600_000) return relative.format(-Math.floor(elapsed / 3_600_000), 'hour')
  return relative.format(-Math.floor(elapsed / 60_000), 'minute')
}

export function formatBytes(bytes: number | string | null | undefined) {
  let size = Number(bytes) || 0
  const units = ['B', 'KB', 'MB', 'GB']
  let unit = 0
  while (size >= 1024 && unit < units.length - 1) {
    size /= 1024
    unit++
  }
  return `${formatNumber(size, { maximumFractionDigits: unit ? 1 : 0 })} ${units[unit]}`
}

export function localizedName(record: any, field = 'name') {
  if (!record) return ''
  const direct = record[field]
  return typeof direct === 'string' ? direct : ''
}
