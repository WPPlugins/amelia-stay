import {
  apiErrorStatus,
  apiErrorCode,
  apiErrorData,
  icalExternalBlocksSchema,
} from '@ameliastay/shared'
import type { ICalExternalBlock } from '@ameliastay/shared'

export const EXTERNAL_BLOCK_CODE = 'ameliastay_booking_accommodation_external_block'
export const readExternalBlockError = (caught: unknown): { blocks: ICalExternalBlock[] } | null => {
  if (apiErrorStatus(caught) !== 409 || apiErrorCode(caught) !== EXTERNAL_BLOCK_CODE) return null
  const parsed = icalExternalBlocksSchema.safeParse(apiErrorData(caught).external_blocks)
  return { blocks: parsed.success ? parsed.data : [] }
}
