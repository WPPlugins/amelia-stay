/** Shared accommodation-page presentation contract; state getters use the `page` prefix. */
export interface RoomPageModel {
  beforeDates: boolean
  hasDates: boolean
  available: boolean
  unavailable: boolean
  loading: boolean
  priceLine: string
  dateLabel: string
  dateSubline: string
  stickyTitle: string
  stickySubline: string
  stickyAction: string
  bookLabel: string
  statusTitle: string
  statusText: string
  statusIcon: string
  showAllPhotos: string
}
