import type { AiSetupPlanOperation } from '@ameliastay/shared'

/** What the owner recognises first: the property and its rooms; settings last. */
export const WELCOME_ENTITY_ORDER = [
  'property',
  'accommodation_type',
  'accommodation',
  'accommodations',
  'rate_plan',
  'restrictions',
  'cancellation_policy',
  'charge_rule',
  'settings',
]

export interface WelcomeEntityCount {
  entity: string
  count: number
}

const rank = (entity: string) => {
  const index = WELCOME_ENTITY_ORDER.indexOf(entity)

  return index === -1 ? WELCOME_ENTITY_ORDER.length : index
}

/** Counts per entity in a stable, recognisable order; zero counts are left out. */
export const toEntityCounts = (counts: Record<string, number>): WelcomeEntityCount[] =>
  Object.entries(counts)
    .filter(([, count]) => count > 0)
    .sort(([a], [b]) => rank(a) - rank(b) || a.localeCompare(b))
    .map(([entity, count]) => ({ entity, count }))

/**
 * How many things one operation stands for. Units are created a room type at a time, as a numbered
 * range or as a list (`AccommodationsApplyHandler`): the owner counts the units, not the batches.
 */
const operationSize = (operation: AiSetupPlanOperation): number => {
  if (operation.entity !== 'accommodations') {
    return 1
  }

  const payload = (operation as { payload?: unknown }).payload
  const { range, accommodations } = (payload && typeof payload === 'object' ? payload : {}) as {
    range?: { start?: unknown; end?: unknown }
    accommodations?: unknown
  }

  if (Array.isArray(accommodations)) {
    return accommodations.length
  }

  const start = Number(range?.start)
  const end = Number(range?.end)

  return Number.isInteger(start) && Number.isInteger(end) && end >= start ? end - start + 1 : 1
}

/** What a confirmed plan will create or change, by entity. */
export const countOperations = (
  operations: readonly AiSetupPlanOperation[],
): WelcomeEntityCount[] =>
  toEntityCounts(
    operations.reduce<Record<string, number>>((counts, operation) => {
      counts[operation.entity] = (counts[operation.entity] ?? 0) + operationSize(operation)

      return counts
    }, {}),
  )

/** An entity's label in the admin's language, the key made readable when there is none. */
export const welcomeEntityLabel = (translate: (key: string) => string, entity: string): string => {
  const key = `welcome.entities.${entity}`
  const label = translate(key)

  return label === key ? entity.replaceAll('_', ' ') : label
}
