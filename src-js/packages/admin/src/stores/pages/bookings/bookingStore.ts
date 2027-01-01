import { useBookings } from '@admin/views/bookings/useBookings'
import { bookingViews } from '@admin/views/bookings/bookingListPresentation'
import type { BookingView } from '@ameliastay/shared'

export const useBookingStore = defineStore('bookings', () => {
  const { t } = useI18n()
  const { windowSettings } = storeToRefs(useWindowSettingsStore())
  const property = computed(() => windowSettings.value.currentProperty)
  const list = useBookings(property, t)
  const userId = windowSettings.value.currentUserId
  const preferenceKey = userId && userId > 0 ? `amst:bookings:view:${userId}` : null
  try {
    const saved = preferenceKey ? localStorage.getItem(preferenceKey) : null
    if (bookingViews.includes(saved as BookingView)) list.setView(saved as BookingView)
  } catch {
    /* Storage can be unavailable in private browsing. */
  }
  watch(
    () => list.filters.view,
    (view) => {
      try {
        if (preferenceKey) localStorage.setItem(preferenceKey, view ?? 'upcoming')
      } catch {
        /* Keep the view usable without storage. */
      }
    },
  )
  return list
})
