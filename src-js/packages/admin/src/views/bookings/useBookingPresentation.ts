import { DateTime } from 'luxon'
import type { Ref } from 'vue'
import type { BookingListItem } from '@ameliastay/shared'
import {
  bookingStayRange,
  bookingPaymentCaption,
  bookingStatusHint,
} from './bookingListPresentation'
import { bookingStatusLabelKey } from '../bookingStatusPresentation'

export const useBookingPresentation = (timezone: Ref<string>) => {
  const { t, locale } = useI18n()
  const { formatPrice } = utilPrice()
  const now = () => DateTime.now().setZone(timezone.value)
  const status = (row: BookingListItem) =>
    row.status === 'tentative' &&
    bookingStatusHint(row, '', now(), locale.value)?.key === 'holdExpired'
      ? t('calendar.bookingDrawer.overview.holdExpired')
      : t(`calendar.statuses.${bookingStatusLabelKey(row.status)}`)
  const stay = (row: BookingListItem) =>
    bookingStayRange(row.check_in, row.check_out, locale.value, now().year, t('common.emptyValue'))
  const nights = (row: BookingListItem) =>
    t(row.nights === 1 ? 'bookings.oneNight' : 'bookings.nights', { count: row.nights })
  const occupancy = (row: BookingListItem) =>
    [
      t('bookings.adultsShort', { count: row.adults }),
      ...(row.children ? [t('bookings.childrenShort', { count: row.children })] : []),
    ].join(' · ')
  const unit = (row: BookingListItem) =>
    row.accommodation_number
      ? t('bookings.unit', { number: row.accommodation_number })
      : t('bookings.unassigned')
  const money = (cents: number, currency: string) => formatPrice(cents / 100, currency)
  const caption = (row: BookingListItem) => {
    const value = bookingPaymentCaption(row)
    return t(`bookings.paymentCaptions.${value.key}`, { amount: money(value.cents, row.currency) })
  }
  const hint = (row: BookingListItem) => {
    const value = bookingStatusHint(row, now().toISODate()!, now(), locale.value)
    return value ? t(`bookings.hints.${value.key}`, { date: value.date }) : ''
  }
  const groupParts = (date: string, count: number) => {
    const day = DateTime.fromISO(date, { zone: timezone.value }).setLocale(
      locale.value.replaceAll('_', '-'),
    )
    const days = Math.round(day.startOf('day').diff(now().startOf('day'), 'days').days)
    const prefix =
      days === 0 ? t('bookings.presets.today') : days === 1 ? t('bookings.presets.tomorrow') : ''
    const relative = days > 1 ? t('bookings.inDays', { count: days }) : ''
    return {
      title: prefix || day.toFormat('ccc, LLL d'),
      meta: [
        prefix ? day.toFormat('ccc, LLL d') : '',
        relative,
        t(count === 1 ? 'bookings.oneArrival' : 'bookings.arrivals', { count }),
      ]
        .filter(Boolean)
        .join(' · '),
    }
  }
  return { status, stay, nights, occupancy, unit, money, caption, hint, groupParts }
}
