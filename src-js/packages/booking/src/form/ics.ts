import type { BookingConfirmation } from '../api/types'
import { timeLabel } from './format'
import { t } from './labels'
import type { LabelSource } from './labels'

const escapeText = (value: string): string =>
  value
    .replace(/\\/g, '\\\\')
    .replace(/\r\n|\r|\n/g, '\\n')
    .replace(/;/g, '\\;')
    .replace(/,/g, '\\,')

/** RFC 5545 folds at 75 octets, without splitting a UTF-8 character. */
const foldLine = (line: string): string => {
  const encoder = new TextEncoder()
  let folded = ''
  let octets = 0
  for (const character of line) {
    const size = encoder.encode(character).length
    if (octets + size > 75) {
      folded += '\r\n '
      octets = 1
    }
    folded += character
    octets += size
  }
  return folded
}

/** A stay is an all-day, half-open date range; no browser timezone conversion is involved. */
export const buildBookingIcs = (
  booking: BookingConfirmation,
  source: LabelSource & { locale: string },
  host: string,
  now = new Date(),
): string => {
  const property = booking.property
  const summary = t(source, 'icsSummary', {
    property: property?.name ?? '',
    room: booking.accommodation_type?.name ?? '',
  })
  const description = t(source, 'icsDescription', {
    number: booking.booking_number,
    from: property?.check_in_time ? timeLabel(property.check_in_time, source.locale) : '',
    until: property?.check_out_time ? timeLabel(property.check_out_time, source.locale) : '',
  })
  return (
    [
      'BEGIN:VCALENDAR',
      'VERSION:2.0',
      'PRODID:-//Amelia Stay//Booking//EN',
      'CALSCALE:GREGORIAN',
      'BEGIN:VEVENT',
      `UID:${escapeText(`${booking.booking_number}@${host}`)}`,
      `DTSTAMP:${now
        .toISOString()
        .replace(/[-:]/g, '')
        .replace(/\.\d{3}/, '')}`,
      `DTSTART;VALUE=DATE:${booking.stay.check_in.replace(/-/g, '')}`,
      `DTEND;VALUE=DATE:${booking.stay.check_out.replace(/-/g, '')}`,
      `SUMMARY:${escapeText(summary)}`,
      `DESCRIPTION:${escapeText(description)}`,
      'END:VEVENT',
      'END:VCALENDAR',
    ]
      .map(foldLine)
      .join('\r\n') + '\r\n'
  )
}
