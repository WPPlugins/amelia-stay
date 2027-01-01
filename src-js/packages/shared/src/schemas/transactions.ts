import * as z from 'zod'
import { calendarBookingDrawerStatusSchema } from './calendar-booking-drawer'

/**
 * Finance → Transactions contract (AMST-157), designed in AMST-90.
 *
 * Every money movement is one immutable ledger record (AMST-156). Amounts are
 * positive integer cents in the booking currency; a refund is its own record
 * linked to the payment it returns, and the UI renders it negative.
 * Dates are ISO 8601 with the property's UTC offset; date filters are
 * property-local calendar dates.
 */

export const transactionTypeSchema = z.enum(['payment', 'deposit', 'refund'])

export const transactionStatusSchema = z.enum([
  'pending',
  'completed',
  'failed',
  'refunded',
  'partially_refunded',
  'voided',
])

export const transactionMethodSchema = z.enum([
  'card',
  'paypal',
  'woocommerce',
  'cash',
  'external_terminal',
  'bank_transfer',
])

export const transactionGatewaySchema = z.enum(['stripe', 'paypal', 'square', 'woocommerce'])

export const transactionListOrderBySchema = z.enum(['transaction_date', 'amount'])

export const transactionListOrderSchema = z.enum(['asc', 'desc'])

export const transactionPartySchema = z.object({
  id: z.number().int().positive(),
  name: z.string(),
})

export const transactionBookingRefSchema = z.object({
  id: z.number().int().positive(),
  booking_number: z.string(),
})

const currencySchema = z.string().regex(/^[A-Z]{3}$/)
const centsSchema = z.number().int().nonnegative()
const propertyDateSchema = z.iso.date()

export const transactionListItemSchema = z.object({
  id: z.number().int().positive(),
  type: transactionTypeSchema,
  status: transactionStatusSchema,
  method: transactionMethodSchema,
  gateway: transactionGatewaySchema.nullable(),
  /** Always positive. A refund row is rendered as a negative amount. */
  amount_cents: centsSchema,
  /** Completed refunds of this payment. Always 0 on a refund row. */
  refunded_cents: centsSchema,
  currency: currencySchema,
  /** Received date for manual entries, gateway time otherwise. Property offset. */
  transaction_date: z.iso.datetime({ offset: true }),
  booking: transactionBookingRefSchema,
  guest: transactionPartySchema.nullable(),
  /** On a refund row: the payment it returns. Null on payments. */
  payment: z
    .object({
      id: z.number().int().positive(),
      transaction_date: z.iso.datetime({ offset: true }),
      amount_cents: centsSchema,
    })
    .nullable(),
  gateway_reference: z.string().nullable(),
  /**
   * Reference shown on manual and WooCommerce rows (receipt or transfer reference staff entered, or
   * `#<order number> · <method title>` for WooCommerce); null for other gateway records.
   */
  reference: z.string().nullable(),
  /** Recorded by staff (cash, terminal, bank transfer) rather than a gateway. */
  is_manual: z.boolean(),
  /**
   * Why a failed payment failed, or null. `gateway_unavailable`: the payment could not be
   * verified because its gateway was not available on the site when the cleanup checked it.
   */
  failure_reason: z.string().nullable(),
  /** Actions the row menu offers; the detail's allowed_actions adds reasons and balances. */
  available_actions: z.array(z.enum(['mark_received', 'refund', 'record_refund', 'void'])),
})

export const transactionListParamsSchema = z.object({
  property_id: z.number().int().positive(),
  page: z.number().int().positive(),
  per_page: z.number().int().positive(),
  /** Booking number, guest name or email, gateway reference. */
  search: z.string().optional(),
  /** Inclusive, property-local calendar dates. */
  date_from: propertyDateSchema.optional(),
  date_to: propertyDateSchema.optional(),
  types: z.array(transactionTypeSchema).optional(),
  methods: z.array(transactionMethodSchema).optional(),
  statuses: z.array(transactionStatusSchema).optional(),
  order_by: transactionListOrderBySchema.optional(),
  order: transactionListOrderSchema.optional(),
  /** Only payments of the last 30 days that could not be verified (the page notice's link). */
  unverified: z.boolean().optional(),
})

export const transactionListResponseSchema = z.object({
  items: z.array(transactionListItemSchema),
  total: z.number().int().nonnegative(),
  page: z.number().int().positive(),
  per_page: z.number().int().positive(),
})

/** All list filters apply to totals across all matching records, without pagination. */
export const transactionSummaryParamsSchema = transactionListParamsSchema.pick({
  property_id: true,
  search: true,
  date_from: true,
  date_to: true,
  types: true,
  methods: true,
  statuses: true,
  unverified: true,
})

export const transactionSummarySchema = z.object({
  currency: currencySchema,
  /** Completed, refunded and partially refunded payments, gross. Voided excluded. */
  collected_cents: centsSchema,
  /** Completed refunds. Pending refunds are not counted (AMST-154). */
  refunded_cents: centsSchema,
  /** Pending payments, e.g. bank transfers not yet received. */
  pending_cents: centsSchema,
  /**
   * Currencies of matching records left out of the totals. Totals are only in
   * the property currency; older records keep theirs if the currency changed.
   */
  excluded_currencies: z.array(currencySchema),
  /** The property has at least one active booking, so Record payment can be offered. */
  has_bookings: z.boolean(),
  /** Payments of the last 30 days that could not be verified, whatever the filters are. */
  unverified_payments: z.number().int().nonnegative(),
})

export const transactionActionUnavailableReasonSchema = z.enum([
  'insufficient_permission',
  'not_pending',
  'not_completed',
  'not_bank_transfer',
  'not_manual',
  'not_gateway',
  'has_refunds',
  'refund_record',
  'voided',
  'fully_refunded',
  /** Adjust balance: the booking is upcoming or in house, so it is repriced by editing instead (AMST-159). */
  'booking_status',
  /** Adjust balance: nothing is owed. */
  'no_balance_due',
])

export const transactionActionCapabilitySchema = z.object({
  available: z.boolean(),
  requires_confirmation: z.boolean(),
  unavailable_reason: transactionActionUnavailableReasonSchema.nullable(),
  /** Booking balance due if the action is confirmed. Null when the action is unavailable. */
  balance_due_after_cents: centsSchema.nullable(),
  /**
   * Amount still owed back to the guest if the action is confirmed. For record_refund
   * the server assumes the suggested amount (the refund due, capped by the payment);
   * the dialog recomputes it from the amount entered. Null when unavailable.
   */
  refund_due_after_cents: centsSchema.nullable(),
})

export const transactionAllowedActionsSchema = z.object({
  /** Pending bank transfer → completed. */
  mark_received: transactionActionCapabilitySchema,
  /** Completed gateway payment, full amount only in MVP. */
  refund: transactionActionCapabilitySchema,
  /** Completed manual payment with money left: a refund staff paid out by hand (AMST-184). */
  record_refund: transactionActionCapabilitySchema,
  /**
   * Write off part of what the booking owes, without any money moving (AMST-159). Offered
   * when the price is final (finished stay, cancelled or no-show) and a balance is due;
   * balance_due_after_cents is 0, the full write-off the dialog starts from.
   */
  adjust_balance: transactionActionCapabilitySchema,
  /** Manual entries only, reason required. */
  void: transactionActionCapabilitySchema,
})

export const transactionActivityActionSchema = z.enum([
  'created',
  'marked_received',
  'refund_requested',
  'refunded',
  'refund_recorded',
  'refund_failed',
  'failed',
  'voided',
  /** The booking balance was written off, alone or together with this refund (AMST-159). */
  'balance_adjusted',
  /** The write-off waits for the gateway to confirm this refund. */
  'balance_adjustment_pending',
  /** The waiting write-off was never recorded: the refund failed or nothing was due any more. */
  'balance_adjustment_dropped',
])

export const transactionActivityItemSchema = z.object({
  id: z.number().int().positive(),
  action: transactionActivityActionSchema,
  /** Null for system and gateway events. */
  actor: transactionPartySchema.nullable(),
  occurred_at: z.iso.datetime({ offset: true }),
  /** Void reason, or the reason of a balance adjustment. */
  note: z.string().nullable(),
  /** Refunded amount of a refund_recorded entry, written-off amount of a balance_adjusted entry; null otherwise. */
  amount_cents: centsSchema.nullable(),
  method: transactionMethodSchema.nullable(),
})

export const transactionBookingContextSchema = transactionBookingRefSchema.extend({
  status: calendarBookingDrawerStatusSchema,
  check_in: propertyDateSchema,
  check_out: propertyDateSchema,
  total_amount_cents: centsSchema,
  balance_due_cents: centsSchema,
  /** Amount owed back to the guest (net collected above what the booking charges). */
  refund_due_cents: centsSchema,
  /** Balance adjustments already recorded on the booking; they lower what it owes (AMST-159). */
  adjustments_cents: centsSchema.default(0),
  /** Collected minus refunded, the figure the balance and refund due are measured against. */
  net_collected_cents: centsSchema.default(0),
  /**
   * The stay is over (checked out, or past departure in the property's timezone), so a
   * refund that reopens a balance may settle it with an adjustment in the same request.
   */
  stay_finished: z.boolean().default(false),
  currency: currencySchema,
})

export const transactionDetailSchema = transactionListItemSchema.extend({
  booking: transactionBookingContextSchema,
  /** External receipt or transfer reference on manual entries; `#<order number> · <method title>` on WooCommerce rows. */
  reference: z.string().nullable(),
  note: z.string().nullable(),
  /** Staff member who recorded the entry or started the refund. Null for guest checkout. */
  recorded_by: transactionPartySchema.nullable(),
  created_at: z.iso.datetime({ offset: true }),
  received_at: z.iso.datetime({ offset: true }).nullable(),
  failure_reason: z.string().nullable(),
  gateway_reference_url: z.url().nullable(),
  voided_at: z.iso.datetime({ offset: true }).nullable(),
  voided_by: transactionPartySchema.nullable(),
  void_reason: z.string().nullable(),
  /** Refunds of a payment, or the original payment of a refund. */
  related: z.array(transactionListItemSchema),
  activity: z.array(transactionActivityItemSchema),
  allowed_actions: transactionAllowedActionsSchema,
})

const requestIdSchema = z.uuid()

export const transactionMarkReceivedRequestSchema = z.object({
  property_id: z.number().int().positive(),
  /** Amount that arrived; may differ from the expected one, at most the balance due. */
  amount_cents: z.number().int().positive().max(4294967295).optional(),
  received_at: z.iso.datetime({ offset: true }),
  reference: z.string().max(255),
  note: z.string().max(1000),
  request_id: requestIdSchema,
})

/**
 * Settle the balance a refund on a finished stay reopens, in the same request (AMST-159).
 * The reason is required when adjust_balance is set; the server records exactly the
 * balance the refund reopens.
 */
const refundAdjustmentSchema = {
  adjust_balance: z.boolean().optional(),
  adjustment_reason: z.string().trim().max(1000).optional(),
}

export const transactionRefundRequestSchema = z.object({
  property_id: z.number().int().positive(),
  request_id: requestIdSchema,
  ...refundAdjustmentSchema,
})

/** Money already returned to the guest by hand; nothing is sent to a gateway (AMST-184). */
export const transactionRecordRefundRequestSchema = z.object({
  property_id: z.number().int().positive(),
  amount_cents: z.number().int().positive().max(4294967295),
  method: z.enum(['cash', 'external_terminal', 'bank_transfer']),
  /** When the money was returned, property offset. */
  refunded_at: z.iso.datetime({ offset: true }),
  reference: z.string().max(255),
  note: z.string().max(1000),
  request_id: requestIdSchema,
  ...refundAdjustmentSchema,
})

/** Write off part of what the booking owes; the reason is kept on the booking (AMST-159). */
export const transactionAdjustBalanceRequestSchema = z.object({
  property_id: z.number().int().positive(),
  amount_cents: z.number().int().positive().max(4294967295),
  reason: z.string().trim().min(1).max(1000),
  request_id: requestIdSchema,
})

export const transactionVoidRequestSchema = z.object({
  property_id: z.number().int().positive(),
  reason: z.string().trim().min(1).max(1000),
  request_id: requestIdSchema,
})

export const transactionBookingLookupParamsSchema = z.object({
  property_id: z.number().int().positive(),
  search: z.string(),
})

export const transactionBookingLookupItemSchema = transactionBookingContextSchema.extend({
  guest_name: z.string().nullable(),
  net_collected_cents: centsSchema,
  /** Only confirmed and checked-in bookings with a balance due can take a payment. */
  can_record_payment: z.boolean(),
  unavailable_reason: z.enum(['booking_status', 'fully_paid']).nullable(),
})

export const transactionBookingLookupResponseSchema = z.object({
  items: z.array(transactionBookingLookupItemSchema),
})
