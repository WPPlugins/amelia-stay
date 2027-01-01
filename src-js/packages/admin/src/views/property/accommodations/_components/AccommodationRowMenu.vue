<template>
  <!-- Actions Menu -->
  <AmButtonAction
    ref="button"
    native-type="button"
    icon-start="dots"
    type="ghost"
    priority="secondary"
    size="xs"
    :aria-label="`${t('property.accommodations.actions.more')}: ${props.accommodation.accommodation_number}`"
    @click.stop="open"
  />
  <!-- /Actions Menu -->
</template>

<script setup lang="ts">
import type { Accommodation } from '@ameliastay/shared'
import type { ContextMenuAction } from '@admin/types'

const props = defineProps<{
  accommodation: Accommodation
  actions: (accommodation: Accommodation) => ContextMenuAction[]
}>()

const { t } = useI18n()
const { openContextMenu } = useContextMenuStore()
const button = useTemplateRef('button')

const open = () =>
  openContextMenu({
    actions: props.actions(props.accommodation),
    contextMenuButtonRef: button.value,
    entityId: props.accommodation.id,
    width: 240,
  })
</script>
