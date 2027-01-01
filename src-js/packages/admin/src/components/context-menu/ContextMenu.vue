<template>
  <!-- Mobile Context Menu -->
  <AmDialog
    v-if="isMobile"
    :model-value="isOpen"
    :title="props.menuTitle"
    show-close
    @update:model-value="handleMobileDialogModelValueUpdate"
  >
    <component
      :is="contextMenuStore.contextMenuContent"
      :actions="props.actions"
      :entity-id="props.entityId"
    />
  </AmDialog>
  <!-- /Mobile Context Menu -->

  <!-- Tablet & Up Context Menu -->
  <AmPopover
    v-else
    :visible="isOpen"
    popper-class="amst-popper-context-menu"
    :popper-background="props.popperBackground || null"
    :width="props.width ?? 205"
    placement="bottom-end"
    :virtual-ref="virtualRefElement"
    :show-arrow="false"
    virtual-triggering
    @hide="contextMenuStore.closeContextMenu()"
  >
    <component
      :is="contextMenuStore.contextMenuContent"
      :actions="props.actions"
      :entity-id="props.entityId"
    />
  </AmPopover>
  <!-- /Tablet & Up Context Menu -->
</template>

<script setup lang="ts">
import { onClickOutside } from '@vueuse/core'
import { resolveContextMenuAnchor } from './contextMenuAnchor'

const { isMobile } = utilResponsive()

const contextMenuStore = useContextMenuStore()
const { isOpen } = storeToRefs(contextMenuStore)

const stopClickOutsideListener = ref<null | (() => void)>(null)

const props = computed(() => contextMenuStore.contextMenuProps ?? { actions: [] })

const virtualRefElement = computed(() => resolveContextMenuAnchor(props.value.contextMenuButtonRef))

watch(
  () => props.value.contextMenuButtonRef,
  () => {
    if (isOpen.value) {
      attachClickOutside()
    }
  },
)

watch(isOpen, (newValue) => {
  if (newValue) {
    attachClickOutside()
  } else if (!newValue && stopClickOutsideListener.value) {
    stopClickOutsideListener.value()
    stopClickOutsideListener.value = null
  }
})

const getPopoverElement = (): HTMLElement | null => {
  return document.querySelector('.amst-popper-context-menu') as HTMLElement | null
}

const handleMobileDialogModelValueUpdate = (value: boolean) => {
  if (!value) {
    contextMenuStore.closeContextMenu()
  }
}

const attachClickOutside = async () => {
  if (stopClickOutsideListener.value) {
    stopClickOutsideListener.value()
    stopClickOutsideListener.value = null
  }

  await nextTick()
  const element = getPopoverElement()

  if (element) {
    stopClickOutsideListener.value = onClickOutside(element, () =>
      contextMenuStore.closeContextMenu(),
    )
  }
}
</script>

<style lang="scss">
.amst-popper-context-menu {
  &.el-popper {
    gap: 0;
    padding: 8px 0;
    border-radius: 4px;
    box-shadow: var(--shadow-100);
  }
}
</style>
