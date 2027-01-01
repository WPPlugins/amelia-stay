import type { PriceFormat } from '@shared/price-format'
import type { BookingConfirmation } from '../api/types'
import { dateLong, formatCents, guestsLabel, timeLabel } from './format'
import { plural, t } from './labels'
import { losTerms } from './los'
import type { BookingFormLabelKey, LabelSource } from './labels'
import type {
  ConfirmationKind,
  ConfirmationRow,
  ConfirmationState,
  ConfirmationView,
} from './state'

type ConfirmationSource = LabelSource & { locale: string; priceFormat: PriceFormat }

/** The read, rather than the payment controller's local status, ends the checkout record. */
export const isFinalConfirmation = (booking: BookingConfirmation): boolean =>
  booking.status === 'cancelled' ||
  booking.status === 'no_show' ||
  ['paid', 'no_payment_needed', 'due_at_property', 'pending_bank_transfer'].includes(
    booking.payment.status,
  )

/** Keep the property's offset in the instant; the caller applies its timer safety margin. */
export const confirmationHoldDeadline = (
  booking: BookingConfirmation,
  now = Date.now(),
): number | null => {
  if (booking.status !== 'pending' || !booking.payment.hold_expires_at) return null
  const deadline = Date.parse(booking.payment.hold_expires_at)
  return Number.isFinite(deadline) && deadline > now ? deadline : null
}

const kindFor = (booking: BookingConfirmation): ConfirmationKind => {
  // Money captured after the hold ended leaves the booking cancelled but never confirmed: show it.
  if (booking.status === 'cancelled')
    return booking.confirmed_at || booking.amounts.paid_cents > 0 ? 'cancelled' : 'notCompleted'
  if (booking.status === 'no_show') return 'closed'
  if (booking.payment.status === 'processing') return 'processing'
  if (booking.payment.status === 'paid' && booking.status === 'pending') return 'review'
  if (booking.payment.status === 'failed') return 'failed'
  if (booking.payment.status === 'pending_bank_transfer') return 'transfer'
  return 'confirmed'
}

const emptyView = (source: ConfirmationSource, kind: ConfirmationKind): ConfirmationView => ({
  kind,
  title: t(source, kind === 'notFound' ? 'notFoundTitle' : 'loadingBooking'),
  subtitle: kind === 'notFound' ? t(source, 'notFoundText') : '',
  tone: 'danger',
  icon: kind === 'loading' ? '' : '#amst-i-circle-alert',
  reference: '',
  rows: [],
  bankRows: [],
  bankInstructions: '',
  badge: null,
  policy: { payment: '', cancellation: '', text: '' },
  emailNotice: '',
  holdNotice: '',
  showSummary: false,
  showReference: false,
  showPolicy: false,
  showCalendar: false,
  showPayAgain: false,
  showChooseMethod: false,
  showRecheck: false,
  showStartNewSearch: kind === 'notFound',
  showCheckAgain: false,
  showBankDetails: false,
  showBankMissing: false,
  showRefund: false,
})

const summaryRows = (
  source: ConfirmationSource,
  booking: BookingConfirmation,
  kind: ConfirmationKind,
): ConfirmationRow[] => {
  const rows: ConfirmationRow[] = []
  const row = (key: string, label: BookingFormLabelKey, value: string, strong = false) =>
    rows.push({ key, label: t(source, label), value, strong })
  const money = (amount: number) => formatCents(amount, booking.currency, source.priceFormat)
  const stayDate = (date: string, time: string | undefined, key: BookingFormLabelKey) =>
    time
      ? t(source, key, {
          date: dateLong(date, source.locale),
          time: timeLabel(time, source.locale),
        })
      : dateLong(date, source.locale)

  if (booking.accommodation_type) row('room', 'rowRoom', booking.accommodation_type.name)
  if (booking.rate_plan) row('rate', 'rowRate', booking.rate_plan.name)
  row(
    'checkIn',
    'rowCheckIn',
    stayDate(booking.stay.check_in, booking.property?.check_in_time, 'checkInWithTime'),
  )
  row(
    'checkOut',
    'rowCheckOut',
    stayDate(booking.stay.check_out, booking.property?.check_out_time, 'checkOutWithTime'),
  )
  row('nights', 'rowNights', new Intl.NumberFormat(source.locale).format(booking.stay.nights))
  row('guests', 'rowGuests', guestsLabel(source, booking.stay.adults, booking.stay.children))
  if (booking.extras?.length)
    row(
      'extras',
      'extras',
      booking.extras
        .map(({ name, quantity }) =>
          quantity === 1
            ? name
            : t(source, 'extrasItemQuantity', { name, quantity: String(quantity) }),
        )
        .join(', '),
    )
  const discount = booking.amounts.los_discount
  if (discount)
    row(
      'los-discount',
      'losDiscount',
      t(source, 'losConfirmation', {
        amount: money(discount.amount_cents),
        terms: losTerms(source, discount, money),
      }),
      true,
    )
  const coupon = booking.amounts.coupon
  if (coupon)
    row(
      'coupon',
      'promoTitle',
      t(source, 'promoConfirmation', { amount: money(coupon.amount_cents), code: coupon.code }),
      true,
    )
  // The booking's tax and fee amounts are the ones added on top; included taxes are not in them.
  const added = booking.amounts.tax_cents + booking.amounts.fee_cents > 0
  row(
    'total',
    'rowTotal',
    t(source, added ? 'totalTaxesAdded' : 'totalTaxesIncluded', {
      amount: money(booking.amounts.total_cents),
    }),
    true,
  )

  if (['confirmed', 'transfer', 'cancelled'].includes(kind))
    row('paid', 'rowPaidSoFar', money(booking.amounts.paid_cents - booking.amounts.refunded_cents))
  if (kind === 'cancelled' && booking.amounts.refunded_cents > 0)
    row('refunded', 'rowRefunded', money(booking.amounts.refunded_cents))
  // Confirmed with no balance is a full online payment or a stay with nothing to pay at all;
  // a pending payment never reaches this kind. Never announce "€0.00 at the property".
  if (kind === 'confirmed') {
    const dueDate = booking.amounts.balance_due_date
    row(
      'balance',
      'rowBalanceDue',
      booking.amounts.balance_cents <= 0
        ? t(source, 'balanceNothingDue')
        : t(source, dueDate ? 'balanceByDate' : 'balanceAtProperty', {
            amount: money(booking.amounts.balance_cents),
            date: dueDate ? dateLong(dueDate, source.locale) : '',
          }),
    )
  }
  if (kind === 'transfer') {
    const amount = booking.bank_transfer?.amount_cents ?? booking.amounts.due_at_booking_cents
    const rest = Math.max(0, booking.amounts.balance_cents - amount)
    row(
      'balance',
      'rowBalanceDue',
      t(source, rest > 0 ? 'balanceTransfer' : 'balanceTransferOnly', {
        amount: money(amount),
        rest: money(rest),
      }),
    )
  }
  return rows
}

const bankRows = (source: ConfirmationSource, booking: BookingConfirmation): ConfirmationRow[] => {
  const bank = booking.bank_transfer
  if (!bank) return []
  const iban = /^[A-Z]{2}\d{2}[A-Z0-9]{11,30}$/i.test(bank.account_number.replace(/\s/g, ''))
  const row = (key: BookingFormLabelKey, value: string, strong = false): ConfirmationRow => ({
    key,
    label: t(source, key),
    value,
    strong,
  })
  return [
    row('accountHolder', bank.account_holder),
    row(iban ? 'iban' : 'accountNumber', bank.account_number),
    row('bank', bank.bank_name),
    row('paymentReference', bank.payment_reference),
    row('amount', formatCents(bank.amount_cents, booking.currency, source.priceFormat), true),
    ...(bank.due_date ? [row('payByRow', dateLong(bank.due_date, source.locale), true)] : []),
  ]
}

const paymentBadge = (
  source: ConfirmationSource,
  booking: BookingConfirmation,
  kind: ConfirmationKind,
): ConfirmationView['badge'] => {
  const badge = (
    key: BookingFormLabelKey,
    tone: NonNullable<ConfirmationView['badge']>['tone'],
    amount = 0,
    icon = '',
  ) => ({
    label: t(source, key, { amount: formatCents(amount, booking.currency, source.priceFormat) }),
    tone,
    icon,
  })
  if (kind === 'processing')
    return badge('badgeProcessing', 'warning', booking.amounts.due_at_booking_cents)
  if (kind === 'review') return badge('badgePaid', 'success', booking.amounts.paid_cents)
  if (kind === 'failed') return badge('badgeNotPaid', 'danger', 0, '#amst-i-x')
  if (kind === 'transfer')
    return badge(
      'badgeWaitingTransfer',
      'warning',
      booking.bank_transfer?.amount_cents ?? booking.amounts.due_at_booking_cents,
    )
  if (kind !== 'confirmed') return null
  if (booking.payment.status === 'no_payment_needed') return badge('badgePayAtProperty', 'neutral')
  if (booking.payment.status === 'due_at_property')
    return badge(
      booking.amounts.due_at_booking_cents >= booking.amounts.total_cents
        ? 'badgePaymentDue'
        : 'badgeDepositDue',
      'warning',
      booking.amounts.due_at_booking_cents,
    )
  return badge(
    booking.amounts.paid_cents >= booking.amounts.total_cents
      ? 'badgePaidFull'
      : 'badgeDepositPaid',
    'success',
    booking.amounts.paid_cents,
    '#amst-i-check',
  )
}

const header = (
  source: ConfirmationSource,
  booking: BookingConfirmation,
  kind: ConfirmationKind,
  gaveUp: boolean,
): Pick<ConfirmationView, 'title' | 'subtitle' | 'tone' | 'icon'> => {
  const heads: Partial<Record<ConfirmationKind, [BookingFormLabelKey, BookingFormLabelKey?]>> = {
    notCompleted: ['notCompletedTitle', 'notCompletedText'],
    cancelled: ['cancelledTitle'],
    closed: ['closedTitle'],
    failed: ['notCompletedPaymentTitle', 'notCompletedPaymentSubtitle'],
    processing: ['processingTitle', gaveUp ? 'processingGaveUp' : 'processingSubtitle'],
    review: ['reviewTitle', 'reviewSubtitle'],
  }
  const keys = heads[kind]
  const tone = ['closed', 'processing', 'review'].includes(kind) ? 'warning' : 'danger'
  if (keys)
    return {
      title: t(source, keys[0]),
      subtitle: keys[1] ? t(source, keys[1]) : '',
      tone,
      icon: tone === 'warning' ? '#amst-i-clock' : '#amst-i-circle-alert',
    }
  const amount = booking.bank_transfer?.amount_cents ?? booking.amounts.due_at_booking_cents
  const subtitle =
    kind === 'transfer'
      ? t(
          source,
          amount >= booking.amounts.total_cents ? 'transferSubtitleFull' : 'transferSubtitle',
          {
            amount: formatCents(amount, booking.currency, source.priceFormat),
          },
        )
      : booking.property
        ? t(source, booking.guest?.first_name ? 'confirmedSubtitle' : 'confirmedSubtitleNoName', {
            property: booking.property.name,
            name: booking.guest?.first_name ?? '',
          })
        : ''
  return { title: t(source, 'confirmedTitle'), subtitle, tone: 'success', icon: '#amst-i-check' }
}

/** All booking content comes from this read, including after a reload or redirect. */
export const buildConfirmationView = (
  source: ConfirmationSource,
  confirmation: ConfirmationState | null,
  hasRecord: boolean,
  now = Date.now(),
  /** False when the method of the booking left the site: its payment cannot be tried again. */
  canPayAgain = true,
): ConfirmationView => {
  if (confirmation?.status === 'notFound') return emptyView(source, 'notFound')
  if (confirmation?.status !== 'ready' || !confirmation.booking) return emptyView(source, 'loading')
  const booking = confirmation.booking
  const kind = kindFor(booking)
  const view = { ...emptyView(source, kind), ...header(source, booking, kind, confirmation.gaveUp) }
  if (kind === 'notCompleted') return { ...view, showStartNewSearch: true }

  const hasPolicy = ['confirmed', 'transfer', 'cancelled', 'closed'].includes(kind)
  const deadline = confirmationHoldDeadline(booking, now)
  const payment = hasPolicy ? (booking.policy.payment ?? '') : ''
  const cancellation = hasPolicy ? (booking.policy.cancellation ?? '') : ''
  const text = hasPolicy && !payment && !cancellation ? booking.policy.text : ''
  const showCalendar =
    ['confirmed', 'transfer'].includes(kind) &&
    booking.status !== 'checked_out' &&
    !!booking.property &&
    !!booking.accommodation_type
  const emailKey =
    kind === 'confirmed'
      ? 'emailSent'
      : kind === 'transfer'
        ? booking.bank_transfer
          ? 'bankEmailSent'
          : 'emailSent'
        : null
  return {
    ...view,
    reference: kind === 'failed' ? '' : booking.booking_number,
    rows: summaryRows(source, booking, kind),
    bankRows: kind === 'transfer' ? bankRows(source, booking) : [],
    bankInstructions: kind === 'transfer' ? (booking.bank_transfer?.instructions ?? '') : '',
    badge: paymentBadge(source, booking, kind),
    policy: { payment, cancellation, text },
    emailNotice: booking.guest
      ? kind === 'failed'
        ? t(source, 'noEmailYet')
        : emailKey
          ? t(source, emailKey, { email: booking.guest.email })
          : ''
      : '',
    holdNotice:
      kind === 'failed' && hasRecord
        ? deadline
          ? plural(source, 'holdMinutes', Math.ceil((deadline - now) / 60_000))
          : t(source, 'holdGone')
        : '',
    showSummary: true,
    showReference: kind !== 'failed',
    showPolicy: !!(payment || cancellation || text),
    showCalendar,
    showPayAgain: kind === 'failed' && hasRecord && deadline !== null && canPayAgain,
    showChooseMethod: kind === 'failed' && hasRecord && deadline !== null,
    showRecheck: kind === 'failed' && hasRecord && deadline === null,
    showStartNewSearch:
      ['confirmed', 'transfer', 'cancelled'].includes(kind) || (kind === 'failed' && !hasRecord),
    showCheckAgain: kind === 'processing' && confirmation.gaveUp,
    showBankDetails: kind === 'transfer' && booking.bank_transfer !== null,
    showBankMissing: kind === 'transfer' && booking.bank_transfer === null,
    showRefund: kind === 'cancelled' && booking.payment.status === 'paid',
  }
}
