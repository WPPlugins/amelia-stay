import { shallowRef, watch } from 'vue'
import type { BookingDateType, BookingView } from '@ameliastay/shared'
import { useDateRangeFilter } from '@admin/composables/useDateRangeFilter'
import { bookingDateField, bookingDatePresets } from './bookingListPresentation'

export interface BookingDateFilterProps {
  view: BookingView
  dateField: BookingDateType
  dateFrom: string
  dateTo: string
  today: string
}

/** The shared date range chip plus the bookings date field, which is a draft until applied. */
export const useBookingDateFilter = (
  props: Readonly<BookingDateFilterProps>,
  startOfWeek: () => number,
  commit: (field: BookingDateType, from: string, to: string) => void,
) => {
  const field = shallowRef(props.dateField)
  const range = useDateRangeFilter(
    () => ({
      presets: bookingDatePresets[props.view],
      dateFrom: props.dateFrom,
      dateTo: props.dateTo,
      today: props.today,
    }),
    startOfWeek,
    (from, to) =>
      commit(bookingDateField(props.view, from || to ? field.value : props.dateField), from, to),
  )

  watch(range.visible, (open) => {
    if (open) field.value = props.dateField
  })
  watch(() => props.view, range.reset)

  return { ...range, field }
}
