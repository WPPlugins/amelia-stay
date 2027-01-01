import { AmMessage } from 'amelia-booking-ui'
import { translate } from '@admin/config/i18n'
import { useGuestStore } from '@admin/stores/pages/guests/guestStore'
import { useAccommodationTypeStore } from '@admin/stores/pages/property/accommodationTypeStore'

type EntityType = 'guest' | 'accommodationType'
type ActionType = 'delete'
type ButtonType = 'primary' | 'secondary' | 'success' | 'warning' | 'danger'

type DialogData = {
  title: string
  subtitle: string
  buttons: {
    close: { type?: ButtonType; text: string }
    confirm: { type: ButtonType; text: string }
  }
}

const defaultDialogData: DialogData = {
  title: '',
  subtitle: '',
  buttons: {
    close: { type: 'secondary', text: translate('common.cancel') },
    confirm: { type: 'danger', text: translate('common.delete') },
  },
}

const deleteFailedMessage = (type: EntityType | null): string => {
  if (type === 'guest') {
    return translate('guests.messages.deleteFailed')
  }

  return translate('property.accommodationTypes.messages.deleteFailed')
}

export const useActionEntityStore = defineStore('actionEntity', () => {
  const dialogVisible = ref(false)
  const dialogLoading = ref(false)
  const actionAllowed = ref(true)
  const dialogData = ref<DialogData>({ ...defaultDialogData })
  const entityId = ref<number | null>(null)
  const entityType = ref<EntityType | null>(null)
  const actionType = ref<ActionType | null>(null)

  const isDeleteAction = computed(() => {
    return (
      (entityType.value === 'guest' || entityType.value === 'accommodationType') &&
      actionType.value === 'delete'
    )
  })

  const onClose = () => {
    dialogVisible.value = false
    dialogLoading.value = false
    actionAllowed.value = true
    entityId.value = null
    entityType.value = null
    actionType.value = null
    dialogData.value = { ...defaultDialogData }
  }

  const handleActionClick = (
    id: number,
    type: EntityType,
    action: ActionType,
    data: Partial<DialogData> | null = null,
  ) => {
    entityId.value = id
    entityType.value = type
    actionType.value = action

    if (type === 'guest' && action === 'delete') {
      dialogData.value = {
        ...defaultDialogData,
        title: translate('guests.deleteDialog.title'),
        subtitle: translate('guests.deleteDialog.subtitle'),
        ...data,
      }
    } else if (type === 'accommodationType' && action === 'delete') {
      dialogData.value = {
        ...defaultDialogData,
        title: translate('property.accommodationTypes.deleteDialog.title'),
        subtitle: translate('property.accommodationTypes.deleteDialog.subtitle'),
        ...data,
      }
    } else {
      dialogData.value = {
        ...defaultDialogData,
        ...data,
      }
    }

    dialogVisible.value = true
  }

  const confirmAction = async () => {
    if (!isDeleteAction.value || entityId.value === null) {
      onClose()
      return
    }

    dialogLoading.value = true

    try {
      if (entityType.value === 'guest') {
        const guestStore = useGuestStore()
        const { error } = storeToRefs(guestStore)

        await guestStore.deleteGuestById(entityId.value)

        if (error.value) {
          throw new Error(error.value)
        }

        AmMessage({ message: translate('guests.messages.deleted'), type: 'success' })
      } else if (entityType.value === 'accommodationType') {
        await useAccommodationTypeStore().removeAccommodationType(entityId.value)

        AmMessage({
          message: translate('property.accommodationTypes.messages.deleted'),
          type: 'success',
        })
      }

      onClose()
    } catch (caught) {
      AmMessage({
        message: caught instanceof Error ? caught.message : deleteFailedMessage(entityType.value),
        type: 'error',
      })
      dialogLoading.value = false
    }
  }

  return {
    actionAllowed,
    confirmAction,
    dialogData,
    dialogLoading,
    dialogVisible,
    handleActionClick,
    onClose,
  }
})
