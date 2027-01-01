import type { ApiClient } from '../client'
import { validateApiResponse } from '../validation'
import {
  apiEnvelopeSchema,
  chargeListParamsSchema,
  chargePreviewPayloadSchema,
  chargePreviewResultSchema,
  chargeReorderPayloadSchema,
  chargeRuleMutationPayloadSchema,
  chargeRuleSchema,
} from '@shared/schemas'
import type {
  ChargePreviewPayload,
  ChargePreviewResult,
  ChargeReorderPayload,
  ChargeRule,
  ChargeListParams,
  ChargeRuleMutationPayload,
} from '../../types'

const chargeRuleEnvelopeSchema = apiEnvelopeSchema(chargeRuleSchema)
const chargeRulesEnvelopeSchema = apiEnvelopeSchema(chargeRuleSchema.array())
const chargePreviewEnvelopeSchema = apiEnvelopeSchema(chargePreviewResultSchema)

const chargeRulesEndpoint = (propertyId: number): string =>
  `admin/properties/${propertyId}/charge-rules`

const serializeParams = (params?: ChargeListParams): Record<string, string> | undefined => {
  const normalizedParams = chargeListParamsSchema.parse(params ?? {})
  const entries: Record<string, string> = {}

  if (normalizedParams.search) {
    entries.search = normalizedParams.search
  }

  if (normalizedParams.status) {
    entries.status = normalizedParams.status
  }

  if (normalizedParams.kind) {
    entries.kind = normalizedParams.kind
  }

  if (normalizedParams.charge_type) {
    entries.charge_type = normalizedParams.charge_type
  }

  if (normalizedParams.behavior) {
    entries.behavior = normalizedParams.behavior
  }

  if (normalizedParams.order_by) {
    entries.order_by = normalizedParams.order_by
  }

  if (normalizedParams.order) {
    entries.order = normalizedParams.order
  }

  return Object.keys(entries).length ? entries : undefined
}

export const listChargeRules = async (
  client: ApiClient,
  propertyId: number,
  params?: ChargeListParams,
): Promise<ChargeRule[]> => {
  const envelope = validateApiResponse(
    chargeRulesEnvelopeSchema,
    await client.get(chargeRulesEndpoint(propertyId), serializeParams(params)),
    `GET ${chargeRulesEndpoint(propertyId)}`,
  )

  return envelope.data
}

export const getChargeRule = async (
  client: ApiClient,
  propertyId: number,
  chargeRuleId: number,
): Promise<ChargeRule> => {
  const endpoint = `${chargeRulesEndpoint(propertyId)}/${chargeRuleId}`
  const envelope = validateApiResponse(
    chargeRuleEnvelopeSchema,
    await client.get(endpoint),
    `GET ${endpoint}`,
  )

  return envelope.data
}

export const createChargeRule = async (
  client: ApiClient,
  propertyId: number,
  payload: ChargeRuleMutationPayload,
): Promise<ChargeRule> => {
  const normalizedPayload = chargeRuleMutationPayloadSchema.parse(payload)
  const envelope = validateApiResponse(
    chargeRuleEnvelopeSchema,
    await client.post(chargeRulesEndpoint(propertyId), normalizedPayload),
    `POST ${chargeRulesEndpoint(propertyId)}`,
  )

  return envelope.data
}

export const updateChargeRule = async (
  client: ApiClient,
  propertyId: number,
  chargeRuleId: number,
  payload: ChargeRuleMutationPayload,
): Promise<ChargeRule> => {
  const normalizedPayload = chargeRuleMutationPayloadSchema.parse(payload)
  const endpoint = `${chargeRulesEndpoint(propertyId)}/${chargeRuleId}`
  const envelope = validateApiResponse(
    chargeRuleEnvelopeSchema,
    await client.put(endpoint, normalizedPayload),
    `PUT ${endpoint}`,
  )

  return envelope.data
}

export const deleteChargeRule = async (
  client: ApiClient,
  propertyId: number,
  chargeRuleId: number,
): Promise<void> => {
  await client.delete<void>(`${chargeRulesEndpoint(propertyId)}/${chargeRuleId}`)
}

export const reorderChargeRules = async (
  client: ApiClient,
  propertyId: number,
  payload: ChargeReorderPayload,
): Promise<void> => {
  await client.put(
    `${chargeRulesEndpoint(propertyId)}/reorder`,
    chargeReorderPayloadSchema.parse(payload),
  )
}

export const previewChargeRules = async (
  client: ApiClient,
  propertyId: number,
  payload: ChargePreviewPayload,
): Promise<ChargePreviewResult> => {
  const endpoint = `${chargeRulesEndpoint(propertyId)}/preview`
  const envelope = validateApiResponse(
    chargePreviewEnvelopeSchema,
    await client.post(endpoint, chargePreviewPayloadSchema.parse(payload)),
    `POST ${endpoint}`,
  )

  return envelope.data
}
