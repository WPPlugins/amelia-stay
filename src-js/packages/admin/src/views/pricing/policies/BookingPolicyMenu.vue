<template>
  <!-- Keyboard Menu -->
  <div ref="root" role="menu" @keydown="navigate">
    <ContextMenuActions :actions="actions" :entity-id="entityId" />
  </div>
  <!-- /Keyboard Menu -->
</template>
<script setup lang="ts">
import type { ContextMenuAction } from '@admin/types'
import ContextMenuActions from '@admin/components/context-menu/ContextMenuActions.vue'
import { resolveContextMenuAnchor } from '@admin/components/context-menu/contextMenuAnchor'
defineProps<{ actions: ContextMenuAction[]; entityId?: number | null }>()
const menu = useContextMenuStore()
const root = useTemplateRef('root')
const anchor = resolveContextMenuAnchor(menu.contextMenuProps?.contextMenuButtonRef)
const items = () => Array.from(root.value?.querySelectorAll<HTMLElement>('[role="menuitem"]') ?? [])
onMounted(() => {
  requestAnimationFrame(() => items()[0]?.focus())
})
onUnmounted(() => {
  if (document.activeElement === document.body) anchor?.focus()
})
const navigate = (event: KeyboardEvent) => {
  if (event.key === 'Escape' || event.key === 'Tab') {
    menu.closeContextMenu()
    if (event.key === 'Escape') {
      event.preventDefault()
      event.stopPropagation()
      requestAnimationFrame(() => anchor?.focus())
    }
    return
  }
  const rows = items()
  const index = rows.indexOf(document.activeElement as HTMLElement)
  const next =
    event.key === 'Home'
      ? 0
      : event.key === 'End'
        ? rows.length - 1
        : event.key === 'ArrowDown'
          ? (index + 1) % rows.length
          : event.key === 'ArrowUp'
            ? (index - 1 + rows.length) % rows.length
            : null
  if (next !== null) {
    event.preventDefault()
    rows[next]?.focus()
  }
}
</script>
