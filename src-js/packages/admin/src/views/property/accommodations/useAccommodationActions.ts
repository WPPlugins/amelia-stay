import type { Accommodation } from '@ameliastay/shared'
import { useAccommodationStore } from '@admin/stores/pages/property/accommodationStore'
import type { ContextMenuAction } from '@admin/types'
import type { AccommodationServiceStatus } from './accommodationPresentation'

export type AccommodationAction =
  | { type: 'edit' }
  | { type: 'set-service'; status: AccommodationServiceStatus }
  | { type: 'edit-period' }
  | { type: 'end-period' }
  | { type: 'delete' }

const serviceKeys: Record<AccommodationServiceStatus, string> = {
  out_of_order: 'outOfOrder',
  out_of_service: 'outOfService',
}

const serviceIcons: Record<AccommodationServiceStatus, string> = {
  out_of_order: 'close-circle',
  out_of_service: 'settings',
}

/**
 * Builds the row menu from the Figma "Row Actions Menu" variants.
 */
export const useAccommodationActions = (
  onAction: (accommodation: Accommodation, action: AccommodationAction) => void,
) => {
  const { t } = useI18n()
  const accommodationStore = useAccommodationStore()

  const buildActions = (accommodation: Accommodation): ContextMenuAction[] => {
    const run = (action: AccommodationAction) => () => onAction(accommodation, action)
    const period = accommodationStore.getActiveServicePeriod(accommodation.id)
    const actions: ContextMenuAction[] = [
      {
        label: t('property.accommodations.actions.edit'),
        icon: 'edit',
        iconType: 'line',
        handler: run({ type: 'edit' }),
      },
    ]

    if (period) {
      const key = serviceKeys[period.service_status]
      actions.push(
        {
          label: t(`property.accommodations.actions.editPeriod.${key}`),
          icon: serviceIcons[period.service_status],
          iconType: 'line',
          divided: true,
          handler: run({ type: 'edit-period' }),
        },
        {
          label: t(`property.accommodations.actions.endPeriod.${key}`),
          icon: 'check-circle',
          iconType: 'line',
          handler: run({ type: 'end-period' }),
        },
      )
    } else {
      ;(['out_of_order', 'out_of_service'] as const).forEach((status, index) => {
        actions.push({
          label: t(`property.accommodations.actions.setPeriod.${serviceKeys[status]}`),
          icon: serviceIcons[status],
          iconType: 'line',
          divided: index === 0,
          handler: run({ type: 'set-service', status }),
        })
      })
    }

    actions.push({
      label: t('property.accommodations.actions.delete'),
      icon: 'trash-bin',
      iconType: 'line',
      danger: true,
      divided: true,
      handler: run({ type: 'delete' }),
    })

    return actions
  }

  return { buildActions }
}
