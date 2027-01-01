import type {
  AvailabilityCalendarRequest,
  AvailabilityCalendarResponse,
  BookingConfirmation,
  CheckoutOptionsRequest,
  CheckoutOptionsResponse,
  ConfirmRequest,
  ConfirmResponse,
  InitiateRequest,
  InitiateResponse,
  SearchResultsRequest,
  SearchResultsResponse,
} from './types'

/** Route paths, relative to `restUrl` (which ends with `ameliastay/v1/`). */
export const PUBLIC_ROUTES = {
  searchResults: 'public/search/results',
  availabilityCalendar: 'public/availability/calendar',
  checkoutOptions: 'public/availability/checkout-options',
  initiate: 'public/booking/initiate',
  confirm: 'public/booking/confirm',
  confirmation: 'public/booking/confirmation',
} as const

/** A route answered with an error envelope, a `WP_Error`, or not at all. */
export class PublicApiError extends Error {
  readonly code: string
  readonly status: number
  readonly data: Record<string, unknown>

  constructor(message: string, code: string, status: number, data: Record<string, unknown> = {}) {
    super(message)
    this.name = 'PublicApiError'
    this.code = code
    this.status = status
    this.data = data
  }
}

export interface RequestOptions {
  signal?: AbortSignal
}

export interface PublicClient {
  searchResults: (
    query: SearchResultsRequest,
    options?: RequestOptions,
  ) => Promise<SearchResultsResponse>
  bookingConfirmation: (token: string, options?: RequestOptions) => Promise<BookingConfirmation>
  availabilityCalendar: (
    query: AvailabilityCalendarRequest,
    options?: RequestOptions,
  ) => Promise<AvailabilityCalendarResponse>
  checkoutOptions: (
    query: CheckoutOptionsRequest,
    options?: RequestOptions,
  ) => Promise<CheckoutOptionsResponse>
  initiate: (body: InitiateRequest, options?: RequestOptions) => Promise<InitiateResponse>
  confirm: (body: ConfirmRequest, options?: RequestOptions) => Promise<ConfirmResponse>
}

export interface PublicClientOptions {
  restUrl: string
  fetch?: typeof fetch
}

type Query = Record<string, string | number>

/**
 * Join a route to the REST root. Works with pretty permalinks (`.../wp-json/ameliastay/v1/`)
 * and plain ones (`.../?rest_route=/ameliastay/v1/`).
 */
export const buildRouteUrl = (restUrl: string, path: string, query: Query = {}): string => {
  const base = new URL(restUrl, globalThis.location?.href ?? 'http://localhost/')
  const restRoute = base.searchParams.get('rest_route')
  let url: URL
  if (restRoute !== null) {
    url = new URL(base.toString())
    url.searchParams.set('rest_route', `${restRoute.replace(/\/?$/, '/')}${path}`)
  } else {
    const root = base.pathname.endsWith('/') ? base : new URL(`${base.pathname}/`, base)
    url = new URL(path, root)
  }
  Object.entries(query).forEach(([key, value]) => url.searchParams.set(key, String(value)))

  return url.toString()
}

const isRecord = (value: unknown): value is Record<string, unknown> =>
  typeof value === 'object' && value !== null && !Array.isArray(value)

const ENTITIES: Record<string, string> = {
  amp: '&',
  lt: '<',
  gt: '>',
  quot: '"',
  apos: "'",
}

/**
 * Server messages are HTML-escaped (`esc_html`); the page shows them as text, so the entities
 * are turned back into characters.
 */
export const decodeEntities = (value: string): string =>
  value.replace(/&(#x[0-9a-f]+|#\d+|[a-z]+);/gi, (match, entity: string) => {
    if (entity[0] !== '#') return ENTITIES[entity.toLowerCase()] ?? match
    const code =
      entity[1]?.toLowerCase() === 'x'
        ? parseInt(entity.slice(2), 16)
        : parseInt(entity.slice(1), 10)

    return Number.isFinite(code) && code > 0 && code <= 0x10ffff
      ? String.fromCodePoint(code)
      : match
  })

/** Read the plugin envelope `{success, data, errors}` or a bare `WP_Error` `{code, message, data}`. */
const toError = (body: unknown, status: number): PublicApiError => {
  if (isRecord(body)) {
    const first = Array.isArray(body.errors) && isRecord(body.errors[0]) ? body.errors[0] : body
    if (typeof first.message === 'string' && first.message !== '') {
      return new PublicApiError(
        decodeEntities(first.message),
        typeof first.code === 'string' ? first.code : 'ameliastay_error',
        status,
        isRecord(first.data) ? first.data : {},
      )
    }
  }

  return new PublicApiError('', 'ameliastay_http_error', status)
}

export const createPublicClient = ({
  restUrl,
  fetch: fetcher,
}: PublicClientOptions): PublicClient => {
  const request = async <T>(
    method: 'GET' | 'POST',
    path: string,
    body?: unknown,
    query?: Query,
    options: RequestOptions = {},
  ): Promise<T> => {
    let response: Response
    try {
      response = await (fetcher ?? globalThis.fetch)(buildRouteUrl(restUrl, path, query), {
        method,
        signal: options.signal,
        credentials: 'same-origin',
        headers:
          body === undefined
            ? { Accept: 'application/json' }
            : {
                Accept: 'application/json',
                'Content-Type': 'application/json',
              },
        body: body === undefined ? undefined : JSON.stringify(body),
      })
    } catch (error) {
      if (options.signal?.aborted || (error instanceof Error && error.name === 'AbortError'))
        throw new PublicApiError('', 'ameliastay_aborted', 0)
      throw new PublicApiError('', 'ameliastay_network_error', 0)
    }

    let json: unknown = null
    try {
      json = await response.json()
    } catch (error) {
      if (options.signal?.aborted || (error instanceof Error && error.name === 'AbortError'))
        throw new PublicApiError('', 'ameliastay_aborted', 0)
      json = null
    }

    if (!response.ok || !isRecord(json) || json.success === false) {
      throw toError(json, response.status)
    }

    return ('success' in json ? json.data : json) as T
  }

  return {
    searchResults: (query, options) =>
      request<SearchResultsResponse>(
        'GET',
        PUBLIC_ROUTES.searchResults,
        undefined,
        { ...query },
        options,
      ),
    bookingConfirmation: (token, options) =>
      request<BookingConfirmation>(
        'GET',
        PUBLIC_ROUTES.confirmation,
        undefined,
        { token },
        options,
      ),
    availabilityCalendar: (query, options) =>
      request<AvailabilityCalendarResponse>(
        'GET',
        PUBLIC_ROUTES.availabilityCalendar,
        undefined,
        { ...query },
        options,
      ),
    checkoutOptions: (query, options) =>
      request<CheckoutOptionsResponse>(
        'GET',
        PUBLIC_ROUTES.checkoutOptions,
        undefined,
        { ...query },
        options,
      ),
    initiate: (body, options) =>
      request<InitiateResponse>('POST', PUBLIC_ROUTES.initiate, body, undefined, options),
    confirm: (body, options) =>
      request<ConfirmResponse>('POST', PUBLIC_ROUTES.confirm, body, undefined, options),
  }
}
