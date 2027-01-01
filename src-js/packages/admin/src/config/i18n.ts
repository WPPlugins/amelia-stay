import { createI18n } from 'vue-i18n'
import type { AmeliaStayI18nMessages } from '@ameliastay/shared'

const fallbackLocale = 'en_US'
const config = window.ameliaStayAdmin?.i18n

const messages: Record<string, AmeliaStayI18nMessages> = config?.messages ?? {
  [fallbackLocale]: {},
}

export const i18n = createI18n({
  fallbackLocale: config?.fallbackLocale ?? fallbackLocale,
  legacy: false,
  locale: config?.locale ?? fallbackLocale,
  messages,
})

const ameliaUiTranslationKeys: Record<string, string> = {
  close: 'common.close',
  delete: 'common.delete',
  heading: 'common.heading',
  red_apply: 'common.apply',
  red_are_you_sure_delete_items: 'common.areYouSureDeleteItems',
  red_clear: 'common.clear',
  red_count_selected: 'common.countSelected',
  red_invalid_hex_color_message: 'common.invalidHexColorMessage',
  red_no_results_found_empty: 'common.noResultsFoundEmpty',
  red_no_results_found_for: 'common.noResultsFoundFor',
  // Element Plus pagination inside AmPagination
  red_pagination_current_page: 'common.paginationCurrentPage',
  red_pagination_goto: 'common.paginationGoTo',
  red_pagination_next: 'common.paginationNext',
  red_pagination_next_pages: 'common.paginationNextPages',
  red_pagination_page: 'common.paginationPage',
  red_pagination_pagesize: 'common.paginationPageSize',
  red_pagination_prev: 'common.paginationPrevious',
  red_pagination_prev_pages: 'common.paginationPreviousPages',
  red_pagination_total: 'common.paginationTotal',
  red_paragraph: 'common.paragraph',
  red_replace: 'common.replace',
  red_try_adjusting_search: 'common.tryAdjustingSearch',
  red_upload_avatar: 'common.uploadAvatar',
  reset: 'common.reset',
  save: 'common.save',
  search: 'common.search',
  translate: 'common.translate',
}

export const translate = (key: string, params?: Record<string, unknown>) =>
  i18n.global.t(key, params ?? {})

export const translateAmeliaUi = (key: string, params?: Record<string, unknown>) =>
  translate(ameliaUiTranslationKeys[key] ?? key, params)
