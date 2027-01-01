import type { ContextMenuAction } from '@admin/types'
import ContextMenuActions from '@admin/components/context-menu/ContextMenuActions.vue'
import type { DefineComponent, ShallowRef } from 'vue'

interface ContextMenuType {
  actions: ContextMenuAction[]
  contextMenuButtonRef?: unknown
  entityId?: number | null
  menuTitle?: string
  width?: number
  popperBackground?: 'level-2-foreground' | 'level-1-foreground'
}

export const useContextMenuStore = defineStore('contextMenu', () => {
  const isOpen = ref(false)
  const contextMenuContent: ShallowRef<DefineComponent | null> = shallowRef(null)
  const contextMenuProps = ref<ContextMenuType | null>(null)

  const openContextMenu = (props: ContextMenuType) => {
    if (!props.actions?.length) {
      throw new Error('Context menu actions are required.')
    }

    contextMenuProps.value = props
    contextMenuContent.value = ContextMenuActions as unknown as DefineComponent
    isOpen.value = true
  }

  const closeContextMenu = () => {
    isOpen.value = false
    setTimeout(() => {
      if (!isOpen.value) {
        contextMenuProps.value = null
        contextMenuContent.value = null
      }
    }, 200)
  }

  return {
    closeContextMenu,
    contextMenuContent,
    contextMenuProps,
    isOpen,
    openContextMenu,
  }
})
