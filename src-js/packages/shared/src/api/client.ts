import type { AmeliaStayConfig } from '../types'

export interface ApiRequestOptions {
  method?: 'GET' | 'POST' | 'PUT' | 'PATCH' | 'DELETE'
  body?: unknown
  params?: Record<string, string>
  /** Extra request headers (e.g. `Idempotency-Key`); the nonce and content type are set here. */
  headers?: Record<string, string>
  responseType?: 'json' | 'blob'
  /**
   * Gives up after this many milliseconds: the request is aborted and the call rejects like a
   * network failure (no status), so a reply that never comes does not hold the caller forever.
   */
  timeoutMs?: number
  /** Optional caller-controlled cancellation signal. */
  signal?: AbortSignal
}

export interface ApiClient {
  request(endpoint: string, options: ApiRequestOptions & { responseType: 'blob' }): Promise<Blob>
  request<T = unknown>(
    endpoint: string,
    options?: Omit<ApiRequestOptions, 'responseType'> & { responseType?: 'json' },
  ): Promise<T>
  get<T = unknown>(endpoint: string, params?: Record<string, string>): Promise<T>
  post<T = unknown>(endpoint: string, body?: unknown): Promise<T>
  put<T = unknown>(endpoint: string, body?: unknown): Promise<T>
  patch<T = unknown>(endpoint: string, body?: unknown): Promise<T>
  delete<T = unknown>(endpoint: string): Promise<T>
}

interface AmeliaStayWindow {
  ameliaStayAdmin?: Partial<AmeliaStayConfig>
}

type ApiClientError = Error & {
  responseBody?: unknown
  status?: number
  statusText?: string
}

function serializeResponseBody(responseBody: unknown): string {
  if (typeof responseBody === 'string') {
    return responseBody
  }

  if (responseBody === null || typeof responseBody === 'undefined') {
    return ''
  }

  try {
    return JSON.stringify(responseBody)
  } catch {
    return '[unserializable response body]'
  }
}

function readWindowConfig(): Partial<AmeliaStayConfig> {
  if (typeof window === 'undefined') {
    return {}
  }

  const globalConfig = (window as Window & AmeliaStayWindow).ameliaStayAdmin

  return globalConfig ?? {}
}

export function createApiClient(config: Partial<AmeliaStayConfig> = {}): ApiClient {
  const resolvedConfig = {
    ...readWindowConfig(),
    ...config,
  }

  const restUrl = resolvedConfig.restUrl ?? ''
  const nonce = resolvedConfig.nonce ?? ''
  const isProductionEnv = Boolean((import.meta as { env?: { PROD?: boolean } }).env?.PROD)
  const sanitizedConfigForWarning: Record<string, unknown> = { ...resolvedConfig }
  for (const key of Object.keys(sanitizedConfigForWarning)) {
    if (key === 'nonce' || /token|secret|password|api[_-]?key/i.test(key)) {
      sanitizedConfigForWarning[key] = '[redacted]'
    }
  }

  if (!restUrl && !isProductionEnv) {
    console.warn(
      '[Amelia Stay] Missing "restUrl" in API config; endpoints will resolve as relative URLs.',
      sanitizedConfigForWarning,
    )
  }

  function request(
    endpoint: string,
    options: ApiRequestOptions & { responseType: 'blob' },
  ): Promise<Blob>
  function request<T = unknown>(
    endpoint: string,
    options?: Omit<ApiRequestOptions, 'responseType'> & { responseType?: 'json' },
  ): Promise<T>
  async function request<T = unknown>(
    endpoint: string,
    options: ApiRequestOptions = {},
  ): Promise<T | Blob> {
    const {
      method = 'GET',
      body,
      params,
      headers: extraHeaders,
      responseType = 'json',
      timeoutMs,
      signal,
    } = options

    const base = restUrl.replace(/\/+$/, '')
    const path = endpoint.replace(/^\/+/, '')
    let url = path ? `${base}/${path}` : base
    const searchParams = new URLSearchParams(params)
    const headers: Record<string, string> = { ...extraHeaders }
    if (path.startsWith('admin/')) {
      searchParams.set('_locale', 'user')
      if (!Object.keys(headers).some((key) => key.toLowerCase() === 'accept')) {
        headers.Accept = 'application/json'
      }
    }
    if (searchParams.size) {
      // Plain permalinks put the route in the query (`?rest_route=/…`): append, do not open a second query.
      url += `${url.includes('?') ? '&' : '?'}${searchParams.toString()}`
    }

    if (nonce) {
      headers['X-WP-Nonce'] = nonce
    }

    if (body !== undefined) {
      headers['Content-Type'] = 'application/json'
    }

    // As WordPress's own client does: some servers refuse PUT, PATCH and DELETE or drop their body.
    const isOverridden = method !== 'GET' && method !== 'POST'
    if (isOverridden) {
      headers['X-HTTP-Method-Override'] = method
    }

    const init: RequestInit = {
      method: isOverridden ? 'POST' : method,
      headers,
      body: body !== undefined ? JSON.stringify(body) : undefined,
    }

    if (!timeoutMs) {
      const fetchInit: RequestInit = signal ? { ...init, signal } : init
      return readResponse<T>(await fetch(url, fetchInit), responseType, signal)
    }

    const controller = new AbortController()
    const abortFromCaller = () => controller.abort(signal?.reason)
    if (signal) {
      if (signal.aborted) {
        abortFromCaller()
      } else {
        signal.addEventListener('abort', abortFromCaller, { once: true })
      }
    }
    const timer = setTimeout(() => controller.abort(), timeoutMs)

    try {
      // The body is read under the timeout too: a reply that stalls halfway is given up as well.
      return await readResponse<T>(
        await fetch(url, { ...init, signal: controller.signal }),
        responseType,
        controller.signal,
      )
    } finally {
      clearTimeout(timer)
      signal?.removeEventListener('abort', abortFromCaller)
    }
  }

  // A body cut off by the timeout is the timeout, not an answer: reject as an aborted request does.
  function throwIfAborted(signal: AbortSignal | undefined): void {
    if (signal?.aborted) {
      throw signal.reason ?? new DOMException('The operation was aborted.', 'AbortError')
    }
  }

  async function readErrorBody(response: Response, signal?: AbortSignal): Promise<unknown> {
    try {
      return await response.clone().json()
    } catch {
      throwIfAborted(signal)
    }

    try {
      return await response.text()
    } catch {
      throwIfAborted(signal)

      return null
    }
  }

  async function readResponse<T>(
    response: Response,
    responseType: 'json' | 'blob',
    signal?: AbortSignal,
  ): Promise<T | Blob> {
    if (!response.ok) {
      const responseBody = await readErrorBody(response, signal)
      const bodySummary = serializeResponseBody(responseBody)
      const error = new Error(
        `API request failed: ${response.status} ${response.statusText}${bodySummary ? ` - ${bodySummary}` : ''}`,
      ) as ApiClientError

      error.status = response.status
      error.statusText = response.statusText
      error.responseBody = responseBody

      throw error
    }

    if (
      response.status === 204 ||
      response.headers.get('Content-Length') === '0' ||
      !response.headers.get('Content-Type')
    ) {
      return undefined as T
    }

    if (responseType === 'blob') {
      return response.blob()
    }

    return response.json() as Promise<T>
  }

  return {
    request,
    get: <T = unknown>(endpoint: string, params?: Record<string, string>) =>
      request<T>(endpoint, { method: 'GET', params }),
    post: <T = unknown>(endpoint: string, body?: unknown) =>
      request<T>(endpoint, { method: 'POST', body }),
    put: <T = unknown>(endpoint: string, body?: unknown) =>
      request<T>(endpoint, { method: 'PUT', body }),
    patch: <T = unknown>(endpoint: string, body?: unknown) =>
      request<T>(endpoint, { method: 'PATCH', body }),
    delete: <T = unknown>(endpoint: string) => request<T>(endpoint, { method: 'DELETE' }),
  }
}
