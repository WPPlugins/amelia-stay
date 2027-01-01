import type { RouteRecordRaw } from 'vue-router'
import type { PluginSettingsSection } from '@ameliastay/shared'
import { adminExtension } from '@admin/extension'

export type SettingsSectionKey = PluginSettingsSection | 'payments' | (string & {})

export type SettingsSection = {
  key: SettingsSectionKey
  path: string
  routeName: string
  labelKey: string
  iconName: string
  component: NonNullable<RouteRecordRaw['component']>
}

export const settingsSections = [
  {
    key: 'general',
    path: 'general',
    routeName: SETTINGS_GENERAL_PAGE,
    labelKey: 'settings.menu.general',
    iconName: 'settings',
    component: () => import('./sections/general/SettingsGeneral.vue'),
  },
  {
    key: 'notifications',
    path: 'notifications',
    routeName: SETTINGS_NOTIFICATIONS_PAGE,
    labelKey: 'settings.menu.notifications',
    iconName: 'notification',
    component: () => import('./sections/notifications/SettingsNotifications.vue'),
  },
  {
    key: 'payments',
    path: 'payments',
    routeName: SETTINGS_PAYMENTS_PAGE,
    labelKey: 'settings.menu.payments',
    iconName: 'cc',
    component: () => import('./sections/payments/SettingsPayments.vue'),
  },
  ...adminExtension.settingsSections,
  {
    key: 'advanced',
    path: 'advanced',
    routeName: SETTINGS_ADVANCED_PAGE,
    labelKey: 'settings.menu.advanced',
    iconName: 'grid-view',
    component: () => import('./sections/advanced/SettingsAdvanced.vue'),
  },
] satisfies SettingsSection[]
