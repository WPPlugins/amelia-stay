import type { ContextMenuAction } from '@admin/types'
import { useContextMenuStore } from '@admin/stores/global/contextMenuStore'
import type { Ref } from 'vue'

interface UseDrawerContextMenuOptions {
  actions: () => ContextMenuAction[]
  buttonRef: Ref<unknown>
  entityId: () => number | null | undefined
}

export const useDrawerContextMenu = ({
  actions,
  buttonRef,
  entityId,
}: UseDrawerContextMenuOptions) => {
  const { openContextMenu } = useContextMenuStore()

  const handleOpenContextMenu = () => {
    const currentEntityId = entityId()

    if (typeof currentEntityId !== 'number') {
      return
    }

    openContextMenu({
      actions: actions(),
      contextMenuButtonRef: buttonRef,
      entityId: currentEntityId,
      popperBackground: 'level-1-foreground',
    })
  }

  return {
    handleOpenContextMenu,
  }
}
