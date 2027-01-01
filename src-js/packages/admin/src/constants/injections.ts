import type { ContextMenuAction } from '@admin/types'
import type { InjectionKey } from 'vue'

export const PAGE_HEADER_ACTIONS_KEY: InjectionKey<ContextMenuAction[]> =
  Symbol('page-header-actions')
