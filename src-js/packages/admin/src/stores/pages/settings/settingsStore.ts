import {
  apiErrorStatus,
  createApiClient,
  getPluginSettings,
  updatePluginSettingsSection,
} from '@ameliastay/shared'
import type {
  AdvancedSettings,
  ApiFieldError,
  GeneralSettings,
  NotificationSettings,
  PluginSettingsPayloads,
  PluginSettingsSection,
  ScheduledTask,
} from '@ameliastay/shared'
import { translate } from '@admin/config/i18n'
import { mapApiFieldErrors } from '@admin/utils/global/utilApiFieldErrors'
import { keepEdits, logSafeError } from './settingsStoreHelpers'

export const SETTINGS_TASK_HOOKS = [
  'ameliastay_task_email_queue',
  'ameliastay_task_tentative_booking_expiry',
  'ameliastay_task_stale_booking_cleanup',
  'ameliastay_task_pending_payment_cleanup',
  'ameliastay_task_pending_refund_reconciliation',
] as const

const fieldMaps = {
  general: {
    symbolPosition: 'symbol_position',
    decimalPlaces: 'decimal_places',
    decimalSeparator: 'decimal_separator',
    thousandSeparator: 'thousand_separator',
    roomSizeUnit: 'room_size_unit',
    usageTrackingEnabled: 'usage_tracking_enabled',
  },
  notifications: {
    senderName: 'sender_name',
    replyTo: 'reply_to',
    adminNotifyOnBooking: 'admin_notify_on_booking',
    adminNotifyEmail: 'admin_notify_email',
  },
  advanced: {
    logRetentionDays: 'log_retention_days',
    deleteDataOnUninstall: 'delete_data_on_uninstall',
  },
} as const

type MappedForm<Data, Map extends Record<string, keyof Data>> = {
  -readonly [Key in keyof Map]: Data[Map[Key]]
}
interface NotificationsForm extends MappedForm<
  NotificationSettings,
  typeof fieldMaps.notifications
> {}
interface AdvancedForm extends MappedForm<AdvancedSettings, typeof fieldMaps.advanced> {
  taskEnabled: Record<string, boolean>
}
type SettingsForms = {
  general: MappedForm<GeneralSettings, typeof fieldMaps.general>
  notifications: Pick<NotificationsForm, keyof NotificationsForm>
  advanced: Pick<AdvancedForm, keyof AdvancedForm>
}
type SettingsErrors = {
  [Section in PluginSettingsSection]: Partial<
    Record<keyof SettingsForms[Section] | `task:${string}`, string>
  >
}
const toForm = <Data, Map extends Record<string, keyof Data>>(
  map: Map,
  data: Data,
): MappedForm<Data, Map> =>
  Object.fromEntries(Object.entries(map).map(([key, apiKey]) => [key, data[apiKey]])) as MappedForm<
    Data,
    Map
  >

const toPayload = <Map extends Record<string, string>, Form extends Record<keyof Map, unknown>>(
  map: Map,
  form: Form,
): { [Key in keyof Map as Map[Key]]: Form[Key] } =>
  Object.fromEntries(Object.entries(map).map(([key, apiKey]) => [apiKey, form[key]])) as {
    [Key in keyof Map as Map[Key]]: Form[Key]
  }

const sectionFieldMap = (section: PluginSettingsSection): Record<string, string> => {
  return fieldMaps[section]
}

const notificationsForm = (data: NotificationSettings): SettingsForms['notifications'] => {
  const form = toForm(fieldMaps.notifications, data)
  return form
}

const notificationsPayload = (
  form: SettingsForms['notifications'],
): PluginSettingsPayloads['notifications'] => {
  const payload = toPayload(fieldMaps.notifications, form)
  return payload
}

const advancedPayload = (
  form: SettingsForms['advanced'],
): Omit<PluginSettingsPayloads['advanced'], 'scheduled_tasks'> => {
  const payload = toPayload(fieldMaps.advanced, form)
  return payload
}

export const useSettingsStore = defineStore('settings', () => {
  const forms = ref<SettingsForms>({
    general: {
      symbolPosition: 'before',
      decimalPlaces: 2,
      decimalSeparator: '.',
      thousandSeparator: ',',
      roomSizeUnit: 'sqm',
      usageTrackingEnabled: false,
    },
    notifications: {
      senderName: '',
      replyTo: '',
      adminNotifyOnBooking: true,
      adminNotifyEmail: '',
    },
    advanced: {
      logRetentionDays: 30,
      deleteDataOnUninstall: false,
      taskEnabled: {},
    },
  })
  const errors = ref<SettingsErrors>({ general: {}, notifications: {}, advanced: {} })
  const unmappedErrors = ref<Record<PluginSettingsSection, ApiFieldError[]>>({
    general: [],
    notifications: [],
    advanced: [],
  })
  const scheduledTasks = shallowRef<ScheduledTask[]>([])
  const fallbacks = shallowRef<{ adminEmail: string; blogname: string } | null>(null)
  const isLoaded = shallowRef(false)
  const isLoadingFetch = shallowRef(false)
  const loadError = shallowRef<string | null>(null)
  const savingSection = shallowRef<PluginSettingsSection | null>(null)

  const applyAdvanced = (saved: AdvancedSettings) => {
    scheduledTasks.value = saved.scheduled_tasks
    const form: Omit<SettingsForms['advanced'], 'taskEnabled'> = toForm(fieldMaps.advanced, saved)
    forms.value.advanced = {
      ...form,
      taskEnabled: Object.fromEntries(
        saved.scheduled_tasks.map((task) => [task.hook, task.enabled]),
      ),
    }
  }

  const fetchSettings = async () => {
    isLoadingFetch.value = true
    loadError.value = null
    try {
      const data = await getPluginSettings(createApiClient())
      forms.value.general = toForm(fieldMaps.general, data.general)
      forms.value.notifications = notificationsForm(data.notifications)
      fallbacks.value = {
        adminEmail: data.fallbacks.admin_email,
        blogname: data.fallbacks.blogname,
      }
      applyAdvanced(data.advanced)
      errors.value = { general: {}, notifications: {}, advanced: {} }
      unmappedErrors.value = { general: [], notifications: [], advanced: [] }
      isLoaded.value = true
    } catch (caught) {
      loadError.value = translate('settings.loadFailed')
      logSafeError('Settings load failed', caught)
      throw caught
    } finally {
      isLoadingFetch.value = false
    }
  }

  const setField = <
    Section extends PluginSettingsSection,
    Key extends keyof SettingsForms[Section],
  >(
    section: Section,
    key: Key,
    value: SettingsForms[Section][Key],
  ) => {
    forms.value[section][key] = value
    delete (errors.value[section] as Record<string, string>)[String(key)]
  }
  const setTaskEnabled = (hook: string, enabled: boolean) => {
    forms.value.advanced.taskEnabled[hook] = enabled
    delete errors.value.advanced[`task:${hook}`]
  }

  const saveSection = async (section: PluginSettingsSection) => {
    if (savingSection.value !== null) return
    savingSection.value = section
    errors.value[section] = {}
    unmappedErrors.value[section] = []
    const sentTasks = SETTINGS_TASK_HOOKS.flatMap((hook) => {
      const task = scheduledTasks.value.find((row) => row.hook === hook)
      return task ? [{ hook, enabled: forms.value.advanced.taskEnabled[hook] ?? task.enabled }] : []
    })
    const sent = {
      general: { ...forms.value.general },
      notifications: { ...forms.value.notifications },
      advanced: { ...forms.value.advanced },
      taskEnabled: { ...forms.value.advanced.taskEnabled },
    }
    const payloads: PluginSettingsPayloads = {
      general: toPayload(fieldMaps.general, forms.value.general),
      notifications: notificationsPayload(forms.value.notifications),
      advanced: {
        ...advancedPayload(forms.value.advanced),
        scheduled_tasks: sentTasks,
      },
    }
    try {
      const saved = await updatePluginSettingsSection(createApiClient(), section, payloads[section])
      if (section === 'general') {
        const savedForm = toForm(fieldMaps.general, saved as GeneralSettings)
        forms.value.general = keepEdits(savedForm, sent.general, forms.value.general)
        // The app formats prices with what was saved, not with an edit still in the form.
        const { symbolPosition, decimalPlaces, decimalSeparator, thousandSeparator } = savedForm
        useWindowSettingsStore().setPriceSettings({
          symbolPosition,
          decimalPlaces,
          decimalSeparator,
          thousandSeparator,
        })
      } else if (section === 'notifications') {
        forms.value.notifications = keepEdits(
          notificationsForm(saved as NotificationSettings),
          sent.notifications,
          forms.value.notifications,
        )
      } else {
        const current = forms.value.advanced
        applyAdvanced(saved as AdvancedSettings)
        const { taskEnabled, ...fields } = forms.value.advanced
        forms.value.advanced = {
          ...keepEdits(fields, sent.advanced, current),
          taskEnabled: keepEdits(taskEnabled, sent.taskEnabled, current.taskEnabled),
        }
      }
    } catch (caught) {
      if (apiErrorStatus(caught) === 422) {
        const mapped = mapApiFieldErrors(caught, (field) => {
          const key = Object.entries(sectionFieldMap(section)).find(
            ([, apiKey]) => apiKey === field,
          )?.[0]
          if (key) return key
          const taskMatch =
            section === 'advanced' ? /^scheduled_tasks\.(\d+)\.(?:hook|enabled)$/.exec(field) : null
          const hook = taskMatch ? sentTasks[Number(taskMatch[1])]?.hook : undefined
          return hook ? `task:${hook}` : null
        })
        errors.value[section] = mapped.fieldErrors
        unmappedErrors.value[section] = mapped.unmapped
      } else {
        logSafeError('Settings save failed', caught)
      }
      throw caught
    } finally {
      savingSection.value = null
    }
  }

  return {
    forms,
    errors,
    unmappedErrors,
    scheduledTasks,
    fallbacks,
    isLoaded,
    isLoadingFetch,
    loadError,
    savingSection,
    fetchSettings,
    setField,
    setTaskEnabled,
    saveSection,
  }
})
