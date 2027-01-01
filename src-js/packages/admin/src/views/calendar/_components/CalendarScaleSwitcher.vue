<template>
  <div class="amst-calendar-scale-switcher">
    <!-- Mobile Range Menu -->
    <AmButtonAction
      v-if="isMobile"
      ref="trigger"
      class="amst-calendar-scale-switcher__trigger"
      :class="{ 'is-open': isRangeMenuOpen }"
      priority="secondary"
      type="border"
      icon-end="arrow-down"
      icon-end-type="line"
      icon-end-category="arrows"
      :aria-label="`${t('calendar.actions.changeRange')}: ${selectedLabel}`"
      aria-haspopup="dialog"
      :aria-expanded="isRangeMenuOpen"
      full-width
      @click="openRangeMenu"
    >
      <span class="regular-16">{{ selectedLabel }}</span>
    </AmButtonAction>
    <!-- /Mobile Range Menu -->

    <!-- Desktop Range Dropdown -->
    <AmSelect
      v-else
      :model-value="props.modelValue"
      :aria-label="t('calendar.actions.changeRange')"
      :clearable="false"
      full-width
      @update:model-value="handleUpdate"
    >
      <AmOption
        v-for="option in options"
        :key="option.value"
        :label="option.label"
        :value="option.value"
      />
    </AmSelect>
    <!-- /Desktop Range Dropdown -->
  </div>
</template>

<script setup lang="ts">
import type { ContextMenuAction } from '@admin/types'
import { AmButtonAction } from 'amelia-booking-ui'
import type { CalendarScale } from '../calendarDate'

const { t } = useI18n()
const { isMobile } = utilResponsive()
const contextMenuStore = useContextMenuStore()

const props = defineProps<{
  modelValue: CalendarScale
}>()

const emit = defineEmits<{
  updateModelValue: [value: CalendarScale]
}>()

const trigger = useTemplateRef<InstanceType<typeof AmButtonAction>>('trigger')

const options = [
  { label: t('calendar.scales.fourDays'), value: 4 },
  { label: t('calendar.scales.oneWeek'), value: 7 },
  { label: t('calendar.scales.twoWeeks'), value: 14 },
  { label: t('calendar.scales.threeWeeks'), value: 21 },
]

const selectedLabel = computed(
  () => options.find((option) => option.value === props.modelValue)?.label,
)
const isRangeMenuOpen = computed(
  () =>
    contextMenuStore.isOpen &&
    !!trigger.value &&
    unref(contextMenuStore.contextMenuProps?.contextMenuButtonRef) === trigger.value,
)
const rangeActions = computed<ContextMenuAction[]>(() =>
  options.map((option) => ({
    label: option.label,
    isSelected: () => props.modelValue === option.value,
    handler: () => handleUpdate(option.value),
  })),
)

const openRangeMenu = () => {
  contextMenuStore.openContextMenu({ actions: rangeActions.value, contextMenuButtonRef: trigger })
}

const handleUpdate = (value: string | number) => {
  if ([4, 7, 14, 21].includes(Number(value))) {
    emit('updateModelValue', Number(value) as CalendarScale)
  }
}
</script>

<style scoped lang="scss">
.amst-calendar-scale-switcher {
  min-width: 0;

  &__trigger.am-button-action {
    justify-content: space-between;
    padding-inline: 12px;
    gap: 4px;

    :deep(> span) {
      display: flex;
      min-width: 0;
    }

    :deep(.am-button-action__icon-end) {
      flex: 0 0 16px;
      width: 16px;
      height: 16px;
      transition: transform 150ms ease;
      @include flipProperty('margin-right', 'margin-left', 0);

      @media (prefers-reduced-motion: reduce) {
        transition: none;
      }
    }

    &.is-open :deep(.am-button-action__icon-end) {
      transform: rotate(180deg);
    }
  }
}
</style>
