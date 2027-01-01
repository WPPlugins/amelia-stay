import type { BookingExtraLine } from '@ameliastay/shared'
export const useExtraCaption = () => {
  const { t } = useI18n()
  const { formatPrice } = utilPrice()
  return (line: BookingExtraLine, currency: string) => {
    const prefix = 'calendar.bookingDrawer.extras.'
    if (!line.unit_price_cents) return t(prefix + 'free')
    const price = formatPrice(line.unit_price_cents / 100, currency)
    const guests = t(prefix + 'guests', line.persons)
    const nights = t(prefix + 'nights', line.nights)
    switch (line.charge_type) {
      case 'per_person_per_night':
        return t(prefix + 'personNight', { guests, nights, price })
      case 'per_person':
        return t(prefix + 'person', { guests, price })
      case 'per_night':
        return t(prefix + 'night', { nights, price })
      case 'per_item':
        return t(prefix + 'quantity', { quantity: line.quantity, price })
      default:
        return price
    }
  }
}
