import type * as z from 'zod'
import type {
  bookingSettlementActionSchema,
  bookingSettlementExpectationSchema,
  bookingSettlementPreviewRequestSchema,
  bookingSettlementRefundSplitSchema,
  bookingSettlementRuleSchema,
  bookingSettlementSchema,
} from '../schemas/booking-settlement'

export type BookingSettlementAction = z.infer<typeof bookingSettlementActionSchema>
export type BookingSettlementRule = z.infer<typeof bookingSettlementRuleSchema>
export type BookingSettlementRefundSplit = z.infer<typeof bookingSettlementRefundSplitSchema>
export type BookingSettlement = z.infer<typeof bookingSettlementSchema>
export type BookingSettlementPreviewRequest = z.infer<typeof bookingSettlementPreviewRequestSchema>
export type BookingSettlementExpectation = z.infer<typeof bookingSettlementExpectationSchema>
