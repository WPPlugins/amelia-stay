import './editor.scss'
import { registerBlockType } from '@wordpress/blocks'
import accommodationMetadata from '../../../../src/Infrastructure/WP/Block/Accommodation/block.json'
import bookingMetadata from '../../../../src/Infrastructure/WP/Block/Booking/block.json'
import { AccommodationBlockEdit } from './accommodation-edit'
import { getBookingBlockConfig } from './config'
import { BookingBlockEdit } from './edit'
import { bookingBlockIcon } from './icon'
import { accommodationBlockTransforms, bookingBlockTransforms } from './transforms'
import type { AccommodationBlockAttributes, BookingBlockAttributes } from './types'

const { labels, keywords } = getBookingBlockConfig()

registerBlockType<BookingBlockAttributes>(bookingMetadata.name, {
  apiVersion: bookingMetadata.apiVersion,
  title: labels.blockTitle,
  category: bookingMetadata.category,
  description: labels.blockDescription,
  keywords,
  attributes: bookingMetadata.attributes,
  supports: bookingMetadata.supports,
  example: bookingMetadata.example,
  icon: bookingBlockIcon,
  edit: BookingBlockEdit,
  save: () => null,
  transforms: bookingBlockTransforms,
})

registerBlockType<AccommodationBlockAttributes>(accommodationMetadata.name, {
  apiVersion: accommodationMetadata.apiVersion,
  title: labels.accommodationBlockTitle,
  category: accommodationMetadata.category,
  description: labels.accommodationBlockDescription,
  keywords,
  attributes: accommodationMetadata.attributes,
  supports: accommodationMetadata.supports,
  example: accommodationMetadata.example,
  icon: bookingBlockIcon,
  edit: AccommodationBlockEdit,
  save: () => null,
  transforms: accommodationBlockTransforms,
})
