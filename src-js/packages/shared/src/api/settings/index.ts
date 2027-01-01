import { z } from 'zod'
import type { ApiClient } from '../client'
import { apiEnvelopeSchema } from '../../schemas/api'
import { validateApiResponse } from '../validation'
import {
  PRICE_DECIMAL_SEPARATORS,
  PRICE_THOUSAND_SEPARATORS,
  PRICE_SYMBOL_POSITIONS,
} from '../../price-format'

export const generalSettingsSchema = z.object({
  decimal_separator: z.enum(PRICE_DECIMAL_SEPARATORS),
  decimal_places: z.number().int().min(0).max(4),
  thousand_separator: z.enum(PRICE_THOUSAND_SEPARATORS),
  symbol_position: z.enum(PRICE_SYMBOL_POSITIONS),
  room_size_unit: z.enum(['sqm', 'sqft']),
  usage_tracking_enabled: z.boolean(),
})
export const notificationSettingsSchema = z.object({
  sender_name: z.string(),
  reply_to: z.string(),
  admin_notify_on_booking: z.boolean(),
  admin_notify_email: z.string(),
})
export const scheduledTaskSchema = z.object({
  hook: z.string(),
  label: z.string(),
  description: z.string(),
  schedule: z.string(),
  enabled: z.boolean(),
  last_run_at: z.string().nullable(),
  last_status: z.enum(['success', 'failed']).nullable(),
  last_result: z.enum(['success', 'completed_with_errors', 'failed']).nullable().optional(),
  last_failed_items: z.number().int().nonnegative().nullable().optional(),
  last_error: z.string().nullable(),
  last_duration_ms: z.number().int().nonnegative().nullable(),
})
export const advancedSettingsSchema = z.object({
  log_retention_days: z.number().int().min(1),
  delete_data_on_uninstall: z.boolean(),
  scheduled_tasks: scheduledTaskSchema.array(),
})
const sectionSchemas = {
  general: generalSettingsSchema,
  notifications: notificationSettingsSchema,
  advanced: advancedSettingsSchema,
}
export const pluginSettingsSchema = z.object({
  ...sectionSchemas,
  wordpress: z.object({
    date_format: z.string(),
    time_format: z.string(),
    start_of_week: z.number().int().min(0).max(6),
    timezone_string: z.string(),
  }),
  fallbacks: z.object({ admin_email: z.string(), blogname: z.string() }),
})
export type GeneralSettings = z.infer<typeof generalSettingsSchema>
export type NotificationSettings = z.infer<typeof notificationSettingsSchema>
export type ScheduledTask = z.infer<typeof scheduledTaskSchema>
export type AdvancedSettings = z.infer<typeof advancedSettingsSchema>
export type PluginSettings = z.infer<typeof pluginSettingsSchema>
export type PluginSettingsSection = keyof typeof sectionSchemas
export type PluginSettingsPayloads = {
  general: Partial<GeneralSettings>
  notifications: Partial<NotificationSettings>
  advanced: Partial<Omit<AdvancedSettings, 'scheduled_tasks'>> & {
    scheduled_tasks?: Pick<ScheduledTask, 'hook' | 'enabled'>[]
  }
}

export const getPluginSettings = async (client: ApiClient): Promise<PluginSettings> =>
  validateApiResponse(
    apiEnvelopeSchema(pluginSettingsSchema),
    await client.get('admin/settings'),
    'Plugin settings',
  ).data

export const updatePluginSettingsSection = async <Section extends PluginSettingsSection>(
  client: ApiClient,
  section: Section,
  payload: PluginSettingsPayloads[Section],
): Promise<PluginSettings[Section]> => {
  const response = await client.put(`admin/settings/${section}`, payload)
  const { data } = validateApiResponse(
    apiEnvelopeSchema(z.object({ [section]: sectionSchemas[section] })),
    response,
    'Plugin settings',
  )
  return data[section] as PluginSettings[Section]
}
