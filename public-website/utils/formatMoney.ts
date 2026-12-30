export type MoneyCurrency = {
  symbol?: string | null
  code?: string | null
  position?: 'before' | 'after' | string | null
  decimal_places?: number | null
}

export function formatMoneyAmount(price: number | string | null | undefined, currency?: MoneyCurrency | null): string {
  if (price === null || price === undefined || price === '') {
    return ''
  }
  const amount = Number(price)
  if (!Number.isFinite(amount)) {
    return ''
  }
  const decimals = typeof currency?.decimal_places === 'number' ? currency.decimal_places : 2
  const formatted = amount.toFixed(decimals)
  const symbol = (currency?.symbol || currency?.code || '').trim()
  if (!symbol) {
    return formatted
  }
  if (currency?.position === 'before') {
    return `${symbol}${formatted}`
  }

  return `${formatted} ${symbol}`
}