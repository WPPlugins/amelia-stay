import type { ApiClient } from '../client'
import { validateApiResponse } from '../validation'
import { apiEnvelopeSchema } from '../../schemas/api'
import {
  transactionAdjustBalanceRequestSchema,
  transactionBookingLookupParamsSchema,
  transactionBookingLookupResponseSchema,
  transactionDetailSchema,
  transactionListParamsSchema,
  transactionListResponseSchema,
  transactionMarkReceivedRequestSchema,
  transactionRecordRefundRequestSchema,
  transactionRefundRequestSchema,
  transactionSummaryParamsSchema,
  transactionSummarySchema,
  transactionVoidRequestSchema,
} from '../../schemas/transactions'
import type {
  TransactionAdjustBalanceRequest,
  TransactionBookingLookupItem,
  TransactionBookingLookupParams,
  TransactionDetail,
  TransactionListParams,
  TransactionListResponse,
  TransactionMarkReceivedRequest,
  TransactionRecordRefundRequest,
  TransactionRefundRequest,
  TransactionSummary,
  TransactionSummaryParams,
  TransactionVoidRequest,
} from '../../types/transactions'
import { recordCalendarBookingPayment } from '../calendar-booking-drawer/record-payment'
import type { RecordPaymentRequest } from '../calendar-booking-drawer/record-payment'

/** Data source of the Finance → Transactions page; the fixture and HTTP sources share it. */
export interface TransactionsApi {
  list(params: TransactionListParams): Promise<TransactionListResponse>
  summary(params: TransactionSummaryParams): Promise<TransactionSummary>
  get(transactionId: number, propertyId: number): Promise<TransactionDetail>
  markReceived(
    transactionId: number,
    request: TransactionMarkReceivedRequest,
  ): Promise<TransactionDetail>
  refund(transactionId: number, request: TransactionRefundRequest): Promise<TransactionDetail>
  /** Refund of a manual payment paid out by staff; returns the payment's updated detail. */
  recordRefund(
    transactionId: number,
    request: TransactionRecordRefundRequest,
  ): Promise<TransactionDetail>
  /** Write off part of what the booking owes (AMST-159); returns the record's updated detail. */
  adjustBalance(
    transactionId: number,
    request: TransactionAdjustBalanceRequest,
  ): Promise<TransactionDetail>
  void(transactionId: number, request: TransactionVoidRequest): Promise<TransactionDetail>
  lookupBookings(params: TransactionBookingLookupParams): Promise<TransactionBookingLookupItem[]>
  recordPayment(bookingId: number, request: RecordPaymentRequest): Promise<{ payment_id: number }>
}

const listEnvelopeSchema = apiEnvelopeSchema(transactionListResponseSchema)
const summaryEnvelopeSchema = apiEnvelopeSchema(transactionSummarySchema)
const detailEnvelopeSchema = apiEnvelopeSchema(transactionDetailSchema)
const lookupEnvelopeSchema = apiEnvelopeSchema(transactionBookingLookupResponseSchema)

export const transactionQuery = (
  params: Partial<TransactionListParams> & { property_id: number },
): Record<string, string> => {
  const result: Record<string, string> = {}

  Object.entries(params).forEach(([key, value]) => {
    if (value === undefined || value === '') return
    if (Array.isArray(value)) {
      value.forEach((entry, index) => {
        result[`${key}[${index}]`] = String(entry)
      })
      return
    }
    result[key] = String(value)
  })

  return result
}

export const createTransactionsHttpApi = (client: ApiClient): TransactionsApi => ({
  list: async (params) =>
    validateApiResponse(
      listEnvelopeSchema,
      await client.get(
        'admin/transactions',
        transactionQuery(transactionListParamsSchema.parse(params)),
      ),
      'GET admin/transactions',
    ).data,
  summary: async (params) =>
    validateApiResponse(
      summaryEnvelopeSchema,
      await client.get(
        'admin/transactions/summary',
        transactionQuery(transactionSummaryParamsSchema.parse(params)),
      ),
      'GET admin/transactions/summary',
    ).data,
  get: async (transactionId, propertyId) =>
    validateApiResponse(
      detailEnvelopeSchema,
      await client.get(`admin/transactions/${transactionId}`, {
        property_id: String(propertyId),
      }),
      `GET admin/transactions/${transactionId}`,
    ).data,
  markReceived: async (transactionId, request) =>
    validateApiResponse(
      detailEnvelopeSchema,
      await client.post(
        `admin/transactions/${transactionId}/mark-received`,
        transactionMarkReceivedRequestSchema.parse(request),
      ),
      `POST admin/transactions/${transactionId}/mark-received`,
    ).data,
  refund: async (transactionId, request) =>
    validateApiResponse(
      detailEnvelopeSchema,
      await client.post(
        `admin/transactions/${transactionId}/refund`,
        transactionRefundRequestSchema.parse(request),
      ),
      `POST admin/transactions/${transactionId}/refund`,
    ).data,
  recordRefund: async (transactionId, request) =>
    validateApiResponse(
      detailEnvelopeSchema,
      await client.post(
        `admin/transactions/${transactionId}/record-refund`,
        transactionRecordRefundRequestSchema.parse(request),
      ),
      `POST admin/transactions/${transactionId}/record-refund`,
    ).data,
  adjustBalance: async (transactionId, request) =>
    validateApiResponse(
      detailEnvelopeSchema,
      await client.post(
        `admin/transactions/${transactionId}/adjust-balance`,
        transactionAdjustBalanceRequestSchema.parse(request),
      ),
      `POST admin/transactions/${transactionId}/adjust-balance`,
    ).data,
  void: async (transactionId, request) =>
    validateApiResponse(
      detailEnvelopeSchema,
      await client.post(
        `admin/transactions/${transactionId}/void`,
        transactionVoidRequestSchema.parse(request),
      ),
      `POST admin/transactions/${transactionId}/void`,
    ).data,
  lookupBookings: async (params) =>
    validateApiResponse(
      lookupEnvelopeSchema,
      await client.get(
        'admin/transactions/bookings',
        transactionQuery(transactionBookingLookupParamsSchema.parse(params)),
      ),
      'GET admin/transactions/bookings',
    ).data.items,
  recordPayment: (bookingId, request) => recordCalendarBookingPayment(client, bookingId, request),
})
