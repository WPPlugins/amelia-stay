import type { Ref } from 'vue'
import { apiErrorStatus } from '@ameliastay/shared'
import type { PluginSettingsSection } from '@ameliastay/shared'
import { translate } from '@admin/config/i18n'
import { adminExtension } from '@admin/extension'
import type {
  PaymentGateway,
  PaymentsSaveOutcome,
} from '@admin/stores/pages/settings/settingsPaymentsStore'
import type { SettingsSectionKey } from './settingsSections'

type SaveMessage = { message: string; type: 'info' | 'success' | 'warning' | 'error' }
/** What the settings page reads of the store behind a section. */
export type SectionSource = {
  isLoaded: boolean
  isLoadingFetch: boolean
  loadError: string | null
  isSaving: boolean
  canSave: boolean
  showFooter: boolean
  load: () => Promise<void>
  save: () => Promise<SaveMessage | undefined>
}
const gatewayNames = (gateways: PaymentGateway[]) =>
  gateways.map((gateway) => translate(`settings.payments.${gateway}.title`)).join(', ')
const paymentsMessage = (outcome: PaymentsSaveOutcome): SaveMessage => {
  if (outcome === 'unchanged')
    return { message: translate('settings.payments.unchanged'), type: 'info' }
  const notSaved = [...outcome.invalid, ...outcome.failed]
  if (notSaved.length === 0) return { message: translate('settings.saved'), type: 'success' }
  if (outcome.saved.length > 0)
    return {
      message: translate('settings.payments.partlySaved', {
        saved: gatewayNames(outcome.saved),
        notSaved: gatewayNames(notSaved),
      }),
      type: 'warning',
    }
  return {
    message: translate(
      outcome.failed.length > 0 ? 'settings.saveFailed' : 'settings.invalidFields',
    ),
    type: 'error',
  }
}

export const useSettingsSectionState = (section: Ref<SettingsSectionKey>) => {
  const settings = useSettingsStore()
  const payments = useSettingsPaymentsStore()
  const loadSettings = async () => {
    if (settings.isLoadingFetch) return
    try {
      await settings.fetchSettings()
    } catch {
      // The settings store supplies the translated retry state.
    }
  }
  const saveSettings = async (key: PluginSettingsSection): Promise<SaveMessage> => {
    try {
      await settings.saveSection(key)
      return { message: translate('settings.saved'), type: 'success' }
    } catch (caught) {
      const invalid = apiErrorStatus(caught) === 422
      const extra = invalid ? settings.unmappedErrors[key][0]?.message : undefined
      const message = translate(invalid ? 'settings.invalidFields' : 'settings.saveFailed')
      return { message: extra ? `${message} ${extra}` : message, type: 'error' }
    }
  }
  const pluginSource = (key: PluginSettingsSection): SectionSource => ({
    get isLoaded() {
      return settings.isLoaded
    },
    get isLoadingFetch() {
      return settings.isLoadingFetch
    },
    get loadError() {
      return settings.loadError
    },
    get isSaving() {
      return settings.savingSection !== null
    },
    canSave: true,
    showFooter: true,
    load: loadSettings,
    save: () => saveSettings(key),
  })
  const general = pluginSource('general')
  const sources: Partial<Record<SettingsSectionKey, SectionSource>> = {
    general,
    notifications: pluginSource('notifications'),
    advanced: pluginSource('advanced'),
    payments: {
      get isLoaded() {
        return payments.propertyId === null || payments.isLoaded
      },
      get isLoadingFetch() {
        return payments.isLoadingFetch
      },
      get loadError() {
        return payments.loadError
      },
      get isSaving() {
        return payments.isSaving
      },
      get canSave() {
        return payments.canSave
      },
      get showFooter() {
        return payments.propertyId !== null
      },
      load: () => payments.load(),
      save: async () => {
        const outcome = await payments.save()
        return outcome ? paymentsMessage(outcome) : undefined
      },
    },
  }
  for (const added of adminExtension.settingsSections) sources[added.key] = added.source()
  const source = computed(() => sources[section.value] ?? general)
  const isLoaded = computed(() => source.value.isLoaded)
  const loadError = computed(() => source.value.loadError)
  const isLoading = computed(
    () => source.value.isLoadingFetch || (!isLoaded.value && !loadError.value),
  )
  const isSaving = computed(() => source.value.isSaving)
  const saveDisabled = computed(() => isLoading.value || isSaving.value || !source.value.canSave)
  const showFooter = computed(() => !loadError.value && source.value.showFooter)
  const load = () => source.value.load()
  const save = async (): Promise<SaveMessage | undefined> => {
    if (saveDisabled.value || !showFooter.value) return
    return source.value.save()
  }
  return { isLoaded, isLoading, loadError, isSaving, saveDisabled, showFooter, load, save }
}
