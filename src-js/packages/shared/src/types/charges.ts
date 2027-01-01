import type { z } from 'zod'
import type {
  chargeBehaviorFilterSchema,
  chargeBreakdownLineSchema,
  chargeKindSchema,
  chargeListOrderBySchema,
  chargeListOrderSchema,
  chargeListParamsSchema,
  chargePreviewPayloadSchema,
  chargePreviewResultSchema,
  chargeReorderPayloadSchema,
  chargeRuleMutationPayloadSchema,
  chargeRuleSchema,
  chargeStatusFilterSchema,
  chargeTypeSchema,
  percentageBaseSchema,
} from '@shared/schemas'

export type ChargeKind = z.infer<typeof chargeKindSchema>
export type ChargeType = z.infer<typeof chargeTypeSchema>
export type PercentageBase = z.infer<typeof percentageBaseSchema>
export type ChargeStatusFilter = z.infer<typeof chargeStatusFilterSchema>
export type ChargeBehaviorFilter = z.infer<typeof chargeBehaviorFilterSchema>
export type ChargeListOrderBy = z.infer<typeof chargeListOrderBySchema>
export type ChargeListOrder = z.infer<typeof chargeListOrderSchema>
export type ChargeListParams = z.infer<typeof chargeListParamsSchema>
export type ChargeRule = z.infer<typeof chargeRuleSchema>
export type ChargeRuleMutationPayload = z.infer<typeof chargeRuleMutationPayloadSchema>
export type ChargeReorderPayload = z.infer<typeof chargeReorderPayloadSchema>
export type ChargePreviewPayload = z.infer<typeof chargePreviewPayloadSchema>
export type ChargeBreakdownLine = z.infer<typeof chargeBreakdownLineSchema>
export type ChargePreviewResult = z.infer<typeof chargePreviewResultSchema>

export type TaxType = ChargeType
export type TaxStatusFilter = ChargeStatusFilter
export type TaxBehaviorFilter = ChargeBehaviorFilter
export type TaxListOrderBy = ChargeListOrderBy
export type TaxListOrder = ChargeListOrder
export type TaxListParams = ChargeListParams
export type TaxRule = ChargeRule
export type TaxRuleMutationPayload = ChargeRuleMutationPayload
export type TaxReorderPayload = ChargeReorderPayload
export type TaxPreviewPayload = ChargePreviewPayload
export type TaxPreviewResult = ChargePreviewResult
