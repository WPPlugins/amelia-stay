<template>
  <!-- Policy Actions -->
  <AmButtonAction
    ref="button"
    :data-policy-actions="policy.id"
    icon-start="dots"
    type="ghost"
    priority="secondary"
    :size="context === 'drawer' ? (isMobile ? 'l' : 's') : 'xs'"
    :aria-label="t('bookingPolicies.actions', { name: policy.name })"
    @click.stop="open"
  />
  <!-- /Policy Actions -->
</template>
<script setup lang="ts">
import type { DefineComponent } from 'vue'
import { resolveContextMenuAnchor } from '@admin/components/context-menu/contextMenuAnchor'
import BookingPolicyMenu from './BookingPolicyMenu.vue'
import type { BookingPolicy } from '@ameliastay/shared'
const props = withDefaults(defineProps<{ policy: BookingPolicy; context?: 'list' | 'drawer' }>(), {
  context: 'list',
})
const emit = defineEmits<{ edit: []; default: []; delete: [] }>()
const { t } = useI18n()
const { isMobile } = utilResponsive()
const button = useTemplateRef('button')
const menu = useContextMenuStore()
onBeforeUnmount(() => {
  const anchor = resolveContextMenuAnchor(button.value)
  if (anchor && resolveContextMenuAnchor(menu.contextMenuProps?.contextMenuButtonRef) === anchor)
    menu.closeContextMenu()
})
const open = () => {
  menu.openContextMenu({
    contextMenuButtonRef: button.value,
    entityId: props.policy.id,
    menuTitle: props.policy.name,
    actions: [
      { label: t('bookingPolicies.edit'), icon: 'edit', handler: () => emit('edit') },
      ...(!props.policy.is_default
        ? [
            {
              label: t('bookingPolicies.setDefault'),
              icon: 'star',
              handler: () => emit('default'),
            },
          ]
        : []),
      {
        label: t('bookingPolicies.delete'),
        icon: 'trash-bin',
        danger: true,
        divided: true,
        isDisabled: () => props.policy.is_default,
        disabledReason: t('bookingPolicies.defaultProtected'),
        handler: () => emit('delete'),
      },
    ],
  })
  menu.contextMenuContent = markRaw(BookingPolicyMenu) as unknown as DefineComponent
}
</script>
