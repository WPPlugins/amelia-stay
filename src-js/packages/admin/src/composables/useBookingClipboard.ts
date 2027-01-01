import { copyTextWithFeedback } from '@admin/utils/global/copyTextWithFeedback'

/** Shared row/drawer clipboard actions; copying never opens or mutates a booking. */
export const useBookingClipboard = () => {
  const { t } = useI18n()
  const { getRedirectLink } = utilRedirect()
  const copyReference = (reference: string) =>
    copyTextWithFeedback(
      reference,
      t('calendar.bookingDrawer.messages.referenceCopied'),
      t('calendar.bookingDrawer.messages.copyFailed'),
    )
  const copyLink = (id: number, checkIn: string) => {
    const query = new URLSearchParams({ booking: String(id), date: checkIn })
    const link = getRedirectLink(WP_AMELIA_STAY_CALENDAR_PAGE, `/?${query.toString()}`)
    return copyTextWithFeedback(
      new URL(link, window.location.href).href,
      t('calendar.bookingDrawer.messages.linkCopied'),
      t('calendar.bookingDrawer.messages.copyFailed'),
    )
  }
  return { copyReference, copyLink }
}
