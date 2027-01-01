<template>
  <!-- Plan Actions -->
  <AmButtonAction
    ref="button"
    icon-start="dots"
    type="ghost"
    priority="secondary"
    :size="context === 'drawer' ? (isMobile ? 'l' : 's') : 'xs'"
    :aria-label="`${t('ratePlans.edit')}: ${plan.name}`"
    @click.stop="open"
  />
  <!-- /Plan Actions -->
</template>
<script setup lang="ts">
import type { RatePlan } from '@ameliastay/shared'
const props = withDefaults(defineProps<{ plan: RatePlan; context?: 'list' | 'drawer' }>(), {
  context: 'list',
})
const emit = defineEmits<{
  calendar: []
  restrictions: []
  edit: []
  duplicate: []
  delete: []
}>()
const { t } = useI18n()
const { isMobile } = utilResponsive()
const { openContextMenu } = useContextMenuStore()
const button = useTemplateRef('button')
const open = () =>
  openContextMenu({
    contextMenuButtonRef: button.value,
    entityId: props.plan.id,
    actions: [
      {
        label: t('ratePlans.openCalendar'),
        icon: 'calendar-minimalistic-2',
        iconType: 'line',
        handler: () => emit('calendar'),
      },
      ...(props.context === 'drawer'
        ? [
            {
              label: t('ratePlans.openRestrictions'),
              icon: 'calendar-off',
              iconType: 'line' as const,
              handler: () => emit('restrictions'),
            },
          ]
        : [{ label: t('ratePlans.edit'), icon: 'edit', handler: () => emit('edit') }]),
      {
        label: t('ratePlans.duplicate'),
        icon: 'copy',
        handler: () => emit('duplicate'),
      },
      {
        label: t('ratePlans.delete'),
        icon: 'trash-bin',
        danger: true,
        divided: true,
        handler: () => emit('delete'),
      },
    ],
  })
</script>
