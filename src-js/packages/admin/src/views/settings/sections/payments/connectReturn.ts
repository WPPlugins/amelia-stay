import type { LocationQuery } from 'vue-router'

export type ConnectProvider = 'square'
export type ConnectReturn = {
  provider: ConnectProvider
  messageKey: string
  type: 'success' | 'error' | 'warning'
}

const providers: ConnectProvider[] = ['square']
const connectErrors: Record<ConnectProvider, readonly string[]> = {
  square: [
    'access_denied',
    'exchange_failed',
    'expired',
    'invalid',
    'forbidden',
    'no_location',
    'connection_failed',
    'save_failed',
  ],
}

const single = (value: LocationQuery[string] | undefined): string | null =>
  typeof value === 'string' ? value : null

/**
 * Message for the outcome a connect callback put in the query (`square=connected`,
 * `square_error=…`), or null when the page was not opened by one. Unknown error codes
 * are shown as a generic failure.
 */
export const connectReturn = (
  query: LocationQuery,
  currentPropertyId: number | null,
): ConnectReturn | null => {
  for (const provider of providers) {
    const connected = single(query[provider]) === 'connected'
    const raw = query[`${provider}_error`]
    const error = raw === undefined ? null : (single(raw) ?? '')
    if (!connected && error === null) continue

    const keys = `settings.payments.${provider}`
    const propertyId = Number(single(query.property_id))
    if (connected && propertyId > 0 && propertyId !== currentPropertyId) {
      return { provider, messageKey: `${keys}.otherProperty`, type: 'warning' }
    }
    if (connected) return { provider, messageKey: `${keys}.connected`, type: 'success' }

    const code = connectErrors[provider].find((known) => known === error) ?? 'connection_failed'
    return { provider, messageKey: `${keys}.connectErrors.${code}`, type: 'error' }
  }

  return null
}
