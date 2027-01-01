<template>
  <div>
    <!-- More Menu -->
    <AmButtonAction
      ref="trigger"
      priority="secondary"
      type="fill"
      icon-start="dots"
      icon-start-type="fill"
      :aria-label="t('calendar.actions.more')"
      aria-haspopup="dialog"
      :aria-expanded="isMenuOpen"
      @click="openMenu"
    />
    <!-- /More Menu -->

    <!-- Legend -->
    <Teleport to="body">
      <AmDialog
        v-if="isLegendVisible"
        v-model="isLegendVisible"
        :title="t('calendar.legend.title')"
        width="400"
        show-close
      >
        <CalendarLegend :show-title="false" />
      </AmDialog>
    </Teleport>
    <!-- /Legend -->
  </div>
</template>

<script setup lang="ts">
import type { ContextMenuAction } from '@admin/types'
import { AmButtonAction } from 'amelia-booking-ui'

const { t } = useI18n()
const contextMenuStore = useContextMenuStore()

const props = defineProps<{ compact: boolean }>()
const emit = defineEmits<{ today: []; openPersonalSettings: [] }>()

const trigger = useTemplateRef<InstanceType<typeof AmButtonAction>>('trigger')
const isLegendVisible = shallowRef(false)
const isMenuOpen = computed(
  () =>
    contextMenuStore.isOpen &&
    !!trigger.value &&
    unref(contextMenuStore.contextMenuProps?.contextMenuButtonRef) === trigger.value,
)

const actions = computed<ContextMenuAction[]>(() => [
  ...(props.compact
    ? [
        {
          label: t('calendar.actions.today'),
          icon: 'calendar-minimalistic',
          iconType: 'line' as const,
          handler: () => emit('today'),
        },
      ]
    : []),
  {
    label: t('calendar.legend.title'),
    icon: 'notes-tips',
    iconType: 'line',
    handler: () => {
      isLegendVisible.value = true
    },
  },
  {
    label: t('calendar.personalSettings.open'),
    icon: 'settings',
    iconType: 'line',
    handler: () => emit('openPersonalSettings'),
  },
])

const openMenu = () => {
  contextMenuStore.openContextMenu({ actions: actions.value, contextMenuButtonRef: trigger })
}
</script>
