import { type BlockTransform, type ShortcodeTransform, createBlock } from '@wordpress/blocks'
import {
  normalizeAccommodationTypeIds,
  parseAccommodationShortcodeAttributes,
  parsePositiveInt,
  parseShortcodeAttributes,
} from './options'

export const bookingBlockTransforms: { from: Array<ShortcodeTransform | BlockTransform> } = {
  from: [
    {
      type: 'shortcode',
      tag: 'ameliastay_booking',
      transform: ({ named }) => createBlock('ameliastay/booking', parseShortcodeAttributes(named)),
    },
    {
      type: 'block',
      blocks: ['ameliastay/accommodation'],
      transform: (attrs) => {
        const typeId = parsePositiveInt(attrs.accommodationTypeId)
        return createBlock('ameliastay/booking', {
          propertyId: parsePositiveInt(attrs.propertyId),
          accommodationTypeId: 0,
          accommodationTypeIds: typeId > 0 ? [typeId] : [],
          ratePlanId: parsePositiveInt(attrs.ratePlanId),
        })
      },
    },
  ],
}

export const accommodationBlockTransforms: { from: Array<ShortcodeTransform | BlockTransform> } = {
  from: [
    {
      type: 'shortcode',
      tag: 'ameliastay_accommodation',
      transform: ({ named }) =>
        createBlock('ameliastay/accommodation', parseAccommodationShortcodeAttributes(named)),
    },
    {
      type: 'block',
      blocks: ['ameliastay/booking'],
      transform: (attrs) => {
        const ids = normalizeAccommodationTypeIds(
          attrs.accommodationTypeIds,
          attrs.accommodationTypeId,
        )
        return createBlock('ameliastay/accommodation', {
          propertyId: parsePositiveInt(attrs.propertyId),
          accommodationTypeId: ids.length === 1 ? (ids[0] ?? 0) : 0,
          ratePlanId: parsePositiveInt(attrs.ratePlanId),
        })
      },
    },
  ],
}
