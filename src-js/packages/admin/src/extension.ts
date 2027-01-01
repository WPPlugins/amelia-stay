import type { Component } from 'vue'
import type { SettingsSection } from './views/settings/settingsSections'
import type { SectionSource } from './views/settings/useSettingsSectionState'

/** A settings section such a plugin adds, with the state its page reads. */
export type AddedSettingsSection = SettingsSection & {
  /** Its loading shape; without one the page shows the Advanced shape. */
  skeleton: Component | null
  source: () => SectionSource
}

/**
 * What another plugin can add to this app: a plugin that builds its admin from these sources puts
 * its own module in place of this one (the `alias` of `createAdminViteConfig()`).
 */
export type AdminExtension = {
  /** Shown under the header of every page. */
  pageNotice: Component | null
  /** Where the header's Support button goes; null for the wordpress.org forum. */
  supportUrl: string | null
  /** Settings sections shown before Advanced. */
  settingsSections: AddedSettingsSection[]
  /** Whether the setup ends with the note about the built-in payment methods. */
  paymentsNote: boolean
}

export const adminExtension: AdminExtension = {
  pageNotice: null,
  supportUrl: null,
  settingsSections: [],
  paymentsNote: true,
}
