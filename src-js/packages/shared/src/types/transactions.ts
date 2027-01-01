import type { z } from 'zod'
import type {
  transactionActionCapabilitySchema,
  transactionAdjustBalanceRequestSchema,
  transactionActionUnavailableReasonSchema,
  transactionActivityActionSchema,
  transactionActivityItemSchema,
  transactionAllowedActionsSchema,
  transactionBookingContextSchema,
  transactionBookingLookupItemSchema,
  transactionBookingLookupParamsSchema,
  transactionDetailSchema,
  transactionGatewaySchema,
  transactionListItemSchema,
  transactionListOrderBySchema,
  transactionListOrderSchema,
  transactionListParamsSchema,
  transactionListResponseSchema,
  transactionMarkReceivedRequestSchema,
  transactionMethodSchema,
  transactionPartySchema,
  transactionRecordRefundRequestSchema,
  transactionRefundRequestSchema,
  transactionStatusSchema,
  transactionSummaryParamsSchema,
  transactionSummarySchema,
  transactionTypeSchema,
  transactionVoidRequestSchema,
} from '@shared/schemas'

export type TransactionType = z.infer<typeof transactionTypeSchema>
export type TransactionStatus = z.infer<typeof transactionStatusSchema>
export type TransactionMethod = z.infer<typeof transactionMethodSchema>
export type TransactionGateway = z.infer<typeof transactionGatewaySchema>
export type TransactionParty = z.infer<typeof transactionPartySchema>
export type TransactionListItem = z.infer<typeof transactionListItemSchema>
export type TransactionListOrderBy = z.infer<typeof transactionListOrderBySchema>
export type TransactionListOrder = z.infer<typeof transactionListOrderSchema>
export type TransactionListParams = z.infer<typeof transactionListParamsSchema>
export type TransactionListResponse = z.infer<typeof transactionListResponseSchema>
export type TransactionSummaryParams = z.infer<typeof transactionSummaryParamsSchema>
export type TransactionSummary = z.infer<typeof transactionSummarySchema>
export type TransactionActionUnavailableReason = z.infer<
  typeof transactionActionUnavailableReasonSchema
>
export type TransactionActionCapability = z.infer<typeof transactionActionCapabilitySchema>
export type TransactionAllowedActions = z.infer<typeof transactionAllowedActionsSchema>
export type TransactionActionKey = keyof TransactionAllowedActions
export type TransactionActivityAction = z.infer<typeof transactionActivityActionSchema>
export type TransactionActivityItem = z.infer<typeof transactionActivityItemSchema>
export type TransactionBookingContext = z.infer<typeof transactionBookingContextSchema>
export type TransactionDetail = z.infer<typeof transactionDetailSchema>
export type TransactionMarkReceivedRequest = z.infer<typeof transactionMarkReceivedRequestSchema>
export type TransactionRefundRequest = z.infer<typeof transactionRefundRequestSchema>
export type TransactionRecordRefundRequest = z.infer<typeof transactionRecordRefundRequestSchema>
export type TransactionAdjustBalanceRequest = z.infer<typeof transactionAdjustBalanceRequestSchema>
export type TransactionVoidRequest = z.infer<typeof transactionVoidRequestSchema>
export type TransactionBookingLookupParams = z.infer<typeof transactionBookingLookupParamsSchema>
export type TransactionBookingLookupItem = z.infer<typeof transactionBookingLookupItemSchema>
