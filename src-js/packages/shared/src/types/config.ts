export type AmeliaStayI18nMessage = string | { [key: string]: AmeliaStayI18nMessage }
export type AmeliaStayI18nMessages = Record<string, AmeliaStayI18nMessage>

export interface AmeliaStayI18nConfig {
  fallbackLocale: string
  locale: string
  messages: Record<string, AmeliaStayI18nMessages>
}

export interface AmeliaStayConfig {
  dismissedNotices: string[]
  currentAdminPage?: string
  i18n?: AmeliaStayI18nConfig
  restUrl: string
  nonce: string
  version: string
}
