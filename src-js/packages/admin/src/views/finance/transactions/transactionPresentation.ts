import { DateTime } from 'luxon'
import type {
  RefundablePayment,
  TransactionDetail,
  TransactionListItem,
  TransactionMethod,
  TransactionStatus,
  TransactionType,
} from '@ameliastay/shared'

export type TransactionPeriod = 'today' | 'last_7_days' | 'this_month' | 'last_month' | 'this_year'
export type TransactionActionPayload =
  | {
      action: 'mark_received'
      amountCents: number
      receivedAt: string
      reference: string
      note: string
    }
  /** adjustmentReason is set when the refund also settles the balance it reopens (AMST-159). */
  | { action: 'refund'; adjustmentReason: string | null }
  | { action: 'adjust_balance'; amountCents: number; reason: string }
  | { action: 'void'; reason: string }
export type TransactionBadgeColor = 'dusk' | 'leaf' | 'orange' | 'red' | 'yellow'

export const transactionPeriods: TransactionPeriod[] = [
  'today',
  'last_7_days',
  'this_month',
  'last_month',
  'this_year',
]
export const transactionTypes: TransactionType[] = ['payment', 'deposit', 'refund']
/** The methods the filter always offers; a method that only saved rows have is added from the rows. */
export const transactionMethods: TransactionMethod[] = [
  'card',
  'cash',
  'external_terminal',
  'bank_transfer',
]
export const transactionStatuses: TransactionStatus[] = [
  'pending',
  'completed',
  'failed',
  'refunded',
  'partially_refunded',
  'voided',
]

/** Translation key segments under `finance.transactions`. */
export const transactionStatusLabelKeys: Record<TransactionStatus, string> = {
  pending: 'pending',
  completed: 'completed',
  failed: 'failed',
  refunded: 'refunded',
  partially_refunded: 'partiallyRefunded',
  voided: 'voided',
}

export const transactionMethodLabelKeys: Record<TransactionMethod, string> = {
  card: 'card',
  paypal: 'paypal',
  woocommerce: 'woocommerce',
  cash: 'cash',
  external_terminal: 'externalTerminal',
  bank_transfer: 'bankTransfer',
}

export const transactionPeriodLabelKeys: Record<TransactionPeriod, string> = {
  today: 'today',
  last_7_days: 'last7Days',
  this_month: 'thisMonth',
  last_month: 'lastMonth',
  this_year: 'thisYear',
}

const statusColors: Record<TransactionStatus, TransactionBadgeColor> = {
  pending: 'yellow',
  completed: 'leaf',
  failed: 'red',
  refunded: 'dusk',
  partially_refunded: 'orange',
  voided: 'dusk',
}

/**
 * Gateway title of a WooCommerce row, read from its reference "#<order number> · <method title>"; '' for every other
 * row and for a reference without a title.
 */
export const woocommerceGatewayTitle = (
  item: Pick<TransactionListItem, 'method' | 'reference'>,
): string => {
  if (item.method !== 'woocommerce' || !item.reference) return ''
  const separator = item.reference.indexOf(' · ')
  return separator < 0 ? '' : item.reference.slice(separator + 3).trim()
}

export const transactionStatusColor = (status: TransactionStatus): TransactionBadgeColor =>
  statusColors[status]

/**
 * A payment the cleanup could not verify because its gateway was not available on the site;
 * it reads "Could not be verified" instead of "Failed".
 */
export const isUnverifiedTransaction = (
  item: Pick<TransactionListItem, 'status' | 'failure_reason'>,
): boolean => item.status === 'failed' && item.failure_reason === 'gateway_unavailable'

const manualMethods: RefundablePayment['method'][] = ['cash', 'external_terminal', 'bank_transfer']

/** The payment a Record refund dialog returns money from, or null when the record cannot be refunded by hand. */
export const refundablePaymentFromDetail = (
  detail: TransactionDetail,
): RefundablePayment | null => {
  const method = manualMethods.find((value) => value === detail.method)
  const refundable = detail.amount_cents - detail.refunded_cents
  if (!method || detail.type === 'refund' || refundable <= 0) return null

  return {
    id: detail.id,
    method,
    amount_cents: detail.amount_cents,
    refundable_cents: refundable,
    currency: detail.currency,
    received_at: detail.received_at ?? detail.transaction_date,
  }
}

/**
 * Balance a refund reopens on a booking (AMST-159): the part of the refund not covered by
 * what was owed back to the guest. The server records exactly this amount when the
 * refund also adjusts the balance.
 */
export const reopenedBalanceCents = (refundDueCents: number, refundCents: number): number =>
  Math.max(0, refundCents - Math.max(0, refundDueCents))

/** Refunds leave the property, so they read as negative amounts. */
export const signedTransactionCents = (
  item: Pick<TransactionListItem, 'amount_cents' | 'type'>,
): number => (item.type === 'refund' ? -item.amount_cents : item.amount_cents)

/** Inclusive property-local calendar dates for a period preset. */
export const transactionPeriodRange = (
  period: TransactionPeriod,
  timezone: string,
  now: DateTime = DateTime.now(),
): { date_from: string; date_to: string } => {
  const today = now.setZone(timezone)
  const ranges: Record<TransactionPeriod, [DateTime, DateTime]> = {
    today: [today, today],
    last_7_days: [today.minus({ days: 6 }), today],
    this_month: [today.startOf('month'), today],
    last_month: [
      today.minus({ months: 1 }).startOf('month'),
      today.minus({ months: 1 }).endOf('month'),
    ],
    this_year: [today.startOf('year'), today],
  }
  const [from, to] = ranges[period]

  return { date_from: from.toISODate()!, date_to: to.toISODate()! }
}

/** Date and time in the property's own offset, as delivered by the API. */
export const transactionDateTime = (value: string): DateTime =>
  DateTime.fromISO(value, { setZone: true })

/** RFC 4122 v4 id that makes a retried action idempotent on the server. */
export const createRequestId = (): string => {
  const bytes = crypto.getRandomValues(new Uint8Array(16))
  bytes[6] = (bytes[6]! & 0x0f) | 0x40
  bytes[8] = (bytes[8]! & 0x3f) | 0x80

  return Array.from(bytes, (byte) => byte.toString(16).padStart(2, '0'))
    .join('')
    .replace(/^(.{8})(.{4})(.{4})(.{4})(.{12})$/, '$1-$2-$3-$4-$5')
}
