import { PublicApiError } from '../api/publicClient'
import { t } from './labels'
import type { BookingFormLabelKey, LabelSource } from './labels'

export interface ErrorView {
  kind: 'rateLimited' | 'network' | 'server'
  message: string
  retryAt: number
}
export type Area =
  | 'search'
  | 'calendar'
  | 'results'
  | 'room'
  | 'checkDates'
  | 'details'
  | 'confirmation'
const AREA_LABEL: Record<Area, BookingFormLabelKey> = {
  search: 'errorAreaSearch',
  results: 'errorAreaSearch',
  calendar: 'errorAreaCalendar',
  room: 'errorAreaRoom',
  checkDates: 'errorCheckDates',
  details: 'errorAreaDetails',
  confirmation: 'errorAreaConfirmation',
}
export const toErrorView = (
  error: unknown,
  area: Area,
  source: LabelSource,
  now = Date.now(),
): ErrorView | null => {
  const api = error instanceof PublicApiError ? error : null
  if (api?.code === 'ameliastay_aborted') return null
  if (api?.status === 429 || api?.code === 'ameliastay_rate_limit_exceeded') {
    const retry = Number(api.data.retry_after ?? 5)
    return {
      kind: 'rateLimited',
      message: t(source, 'errorRateLimited'),
      retryAt: now + Math.min(Math.max(Number.isFinite(retry) ? retry : 5, 0), 60) * 1000,
    }
  }
  const network = api?.status === 0
  return {
    kind: network ? 'network' : 'server',
    message: `${t(source, AREA_LABEL[area])} ${t(source, network ? 'errorNetwork' : 'errorServer')}`,
    retryAt: 0,
  }
}
