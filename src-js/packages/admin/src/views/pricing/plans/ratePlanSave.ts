import {
  createApiClient,
  createRatePlanSetup,
  updateRatePlan,
  updateRatePlanSetup,
  previewRatePlanSetup,
  commitRatePlanSetup,
} from '@ameliastay/shared'
import type { RatePlan, RatePlanPayload, RatePlanCoverage, RatePlanSetup } from '@ameliastay/shared'

export interface PlanSaveOperation {
  propertyId: number
  plan: RatePlanPayload
  coverage: RatePlanCoverage | null
  createId: string
  updateId: string
  id?: number
  savedPlan?: RatePlan
  setup: RatePlanSetup
  commit?: { version: number; revision: string; operation_id: string }
  planDone: boolean
  coverageDone: boolean
  reviewRequired: boolean
}
export const planOperationId = () =>
  Array.from(crypto.getRandomValues(new Uint8Array(16)), (byte) =>
    byte.toString(16).padStart(2, '0'),
  ).join('')

// Keep the same object after an uncertain response: every retry resends the original identity.
export const runPlanSave = async (operation: PlanSaveOperation): Promise<'saved' | 'review'> => {
  const client = createApiClient()
  if (!operation.planDone) {
    if (operation.id)
      operation.savedPlan = await updateRatePlan(
        client,
        operation.propertyId,
        operation.id,
        operation.plan,
      )
    else {
      const result = await createRatePlanSetup(
        client,
        operation.propertyId,
        operation.plan,
        operation.coverage,
        operation.createId,
      )
      operation.id = result.plan.id
      operation.savedPlan = result.plan
      operation.setup = result.setup
      operation.coverageDone = true
    }
    operation.planDone = true
  }
  if (!operation.coverage || !operation.id) return 'saved'
  if (!operation.coverageDone) {
    operation.setup = await updateRatePlanSetup(
      client,
      operation.propertyId,
      operation.id,
      operation.coverage,
      operation.setup.version,
      operation.updateId,
    )
    operation.coverageDone = true
  }
  if (!operation.commit) {
    const preview = await previewRatePlanSetup(client, operation.propertyId, operation.id)
    operation.commit = {
      version: preview.version,
      revision: preview.revision,
      operation_id: planOperationId(),
    }
    if (operation.reviewRequired) {
      operation.reviewRequired = false
      return 'review'
    }
  }
  operation.setup = await commitRatePlanSetup(
    client,
    operation.propertyId,
    operation.id,
    operation.commit,
  )
  return 'saved'
}
