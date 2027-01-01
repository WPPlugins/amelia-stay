<template>
  <!-- Date Chip and Dropdown -->
  <div
    class="am-filter size-xs"
    :class="{ 'has-value': active, 'is-clearable': active, 'is-open': visible }"
  >
    <button
      ref="trigger"
      type="button"
      class="am-filter__button"
      :aria-expanded="visible"
      :aria-label="active ? `${label}: ${valueLabel}` : label"
      aria-haspopup="dialog"
      @click="visible = !visible"
      @keydown.esc.stop.prevent="close"
    >
      <AmIcon name="calendar-mark" type="line" size="xs" class="am-filter__icon" />
      <span v-if="!active" class="am-filter__button__placeholder">{{ label }}</span>
      <span v-else class="am-filter__button__tag am-filter__button__tag--with-label">
        <span class="am-text-cut">{{ valueLabel }}</span>
      </span>
      <span
        class="am-filter__button__arrow am-filter__icon"
        :class="{ 'am-filter__clear-space': active }"
      >
        <AmIcon name="arrow-down" category="arrows" size="d" />
      </span>
    </button>
    <button
      v-if="active"
      type="button"
      class="am-filter__clear-control"
      :aria-label="`${t('common.clear')} ${label}`"
      @click.stop="clear"
    >
      <AmIcon name="close" size="s" />
    </button>
  </div>

  <AmPopover
    :visible="visible"
    :width="325"
    popper-class="am-filter-popover"
    :is-with-scrollbar="false"
    :persistent="false"
    virtual-triggering
    :virtual-ref="trigger"
    placement="bottom-start"
    :show-arrow="false"
    role="dialog"
    :aria-label="label"
    @show="focusOptions"
  >
    <div ref="content" @keydown.esc.stop.prevent="close">
      <AmForm class="amst-date-range-filter" @submit.prevent>
        <slot name="fields" :container="content ?? undefined" />
        <!-- Presets -->
        <div :class="{ 'am-px-16': isMobile }">
          <div v-for="value in presets" :key="value" class="am-filter-options">
            <div
              class="am-filter-item"
              :class="{ 'is-selected': preset === value }"
              role="button"
              tabindex="0"
              :aria-pressed="preset === value"
              @click="selectPreset(value)"
              @keydown.enter.prevent="selectPreset(value)"
              @keydown.space.prevent="selectPreset(value)"
            >
              {{ presetLabel(value) }}
            </div>
          </div>
        </div>
        <!-- /Presets -->
        <!-- Custom Range -->
        <div
          v-if="preset === 'custom'"
          class="am-flex am-flex-direction-column am-gap-16 am-px-16 am-pt-16 am-pb-8"
        >
          <AmFormItem :label="t('common.from')">
            <AmDatePicker
              v-model="from"
              value-format="YYYY-MM-DD"
              :append-to="content ?? undefined"
              :format="dateFormat"
              :aria-label="t('common.from')"
            />
          </AmFormItem>
          <AmFormItem :label="t('common.to')">
            <AmDatePicker
              v-model="to"
              value-format="YYYY-MM-DD"
              :append-to="content ?? undefined"
              :format="dateFormat"
              :aria-label="t('common.to')"
            />
          </AmFormItem>
          <span v-if="from && to && invalid" role="alert" class="regular-12">{{
            t('common.invalidDateRange')
          }}</span>
        </div>
        <!-- /Custom Range -->
        <!-- Footer -->
        <div
          v-if="preset === 'custom'"
          class="amst-date-range-filter__footer am-flex am-justify-content-end am-gap-8 am-px-16 am-pt-12"
        >
          <AmButtonAction native-type="button" size="s" :disabled="invalid" @click="apply">{{
            t('common.apply')
          }}</AmButtonAction>
        </div>
        <!-- /Footer -->
      </AmForm>
    </div>
  </AmPopover>
  <!-- /Date Chip and Dropdown -->
</template>
<script setup lang="ts">
import { onClickOutside, onKeyStroke } from '@vueuse/core'
import type { DateRangeFilterState } from '@admin/composables/useDateRangeFilter'

/**
 * Preset / custom-range date chip in the AmFilter style. The draft state comes
 * from `useDateRangeFilter`, so a page can extend it (e.g. the bookings date field).
 */
const props = defineProps<{
  filter: DateRangeFilterState
  presets: readonly string[]
  /** Committed range, for the chip label. */
  dateFrom: string
  dateTo: string
  /** Chip placeholder and popover name. */
  label: string
  presetLabel: (preset: string) => string
}>()
const { t } = useI18n()
const { isMobile } = utilResponsive()
const { windowSettings } = storeToRefs(useWindowSettingsStore())
const { convertPhpToDayJsDateFormat, formatDate } = utilDateFormatter()
const { visible, preset, appliedPreset, from, to, active, invalid } = props.filter
const content = useTemplateRef<HTMLElement>('content')
const trigger = useTemplateRef<HTMLButtonElement>('trigger')
const dateFormat = computed(() =>
  convertPhpToDayJsDateFormat(windowSettings.value.wordpress.dateFormat),
)
const valueLabel = computed(() =>
  appliedPreset.value && appliedPreset.value !== 'custom'
    ? props.presetLabel(appliedPreset.value)
    : `${formatDate(props.dateFrom)} – ${formatDate(props.dateTo)}`,
)
// Keep nested panels inside the form boundary, so selecting a date is not an outside click.
onClickOutside(
  content,
  () => {
    visible.value = false
  },
  {
    ignore: [trigger],
  },
)
onKeyStroke('Escape', (event) => {
  if (!visible.value || event.defaultPrevented) return
  event.preventDefault()
  void close()
})
const focusOptions = () => {
  content.value?.querySelector<HTMLElement>('[role="combobox"], [role="button"], button')?.focus()
}
const close = async () => {
  visible.value = false
  await nextTick()
  trigger.value?.focus()
}
const selectPreset = (value: string) => {
  if (props.filter.selectPreset(value)) void close()
}
const apply = () => {
  if (props.filter.apply()) void close()
}
const clear = () => {
  props.filter.clear()
  void close()
}
</script>
<style scoped lang="scss">
.amst-date-range-filter {
  width: 100%;
  // Footer
  &__footer {
    border-top: 1px solid var(--theme-divider);
  }
}
.am-filter {
  flex-shrink: 0;
  white-space: nowrap;
}
</style>
