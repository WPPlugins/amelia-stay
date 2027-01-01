import { onMounted, onBeforeUnmount, type Ref } from 'vue'
import { onBeforeRouteLeave, onBeforeRouteUpdate } from 'vue-router'
import { AmMessage } from 'amelia-booking-ui'
import { translate } from '@admin/config/i18n'
import { useRateEditNavigation } from '@admin/views/pricing/useRateEditNavigation'

export const usePropertyGeneralNavigation = (form: {
  dirty: Readonly<Ref<boolean>>
  saving: Readonly<Ref<boolean>>
  discard: () => void
}) => {
  const navigation = useRateEditNavigation({
    state: () => ({ dirty: form.dirty.value, locked: form.saving.value }),
    close: () => {
      if (form.dirty.value) form.discard()
    },
    blocked: () => AmMessage({ type: 'info', message: translate('property.general.saving') }),
  })
  const beforeUnload = (event: BeforeUnloadEvent) => {
    if (!form.dirty.value && !form.saving.value) return
    event.preventDefault()
    event.returnValue = ''
  }
  onBeforeRouteLeave(navigation.confirm)
  onBeforeRouteUpdate(navigation.confirm)
  onMounted(() => window.addEventListener('beforeunload', beforeUnload))
  onBeforeUnmount(() => {
    navigation.keepEditing()
    window.removeEventListener('beforeunload', beforeUnload)
  })
  return navigation
}
