<template>
  <div class="amst-calendar-date-navigation am-flex am-align-items-center am-gap-8">
    <!-- Date Navigation -->
    <AmButtonAction
      priority="secondary"
      type="fill"
      icon-start="arrow-left"
      icon-start-category="arrows"
      :aria-label="t('calendar.actions.previous')"
      @click="emit('previous')"
    />
    <CalendarDateRangePicker
      :label="props.rangeLabel"
      :model-value="props.anchorDate"
      @update-model-value="emit('updateAnchorDate', $event)"
    />
    <AmButtonAction
      class="amst-calendar-date-navigation__next"
      priority="secondary"
      type="fill"
      icon-start="arrow-left"
      icon-start-category="arrows"
      :aria-label="t('calendar.actions.next')"
      @click="emit('next')"
    />
    <!-- /Date Navigation -->
  </div>
</template>

<script setup lang="ts">
const { t } = useI18n()

const props = defineProps<{
  anchorDate: string
  rangeLabel: string
}>()

const emit = defineEmits<{
  next: []
  previous: []
  updateAnchorDate: [value: string]
}>()
</script>

<style scoped lang="scss">
.amst-calendar-date-navigation {
  min-width: 0;

  > :deep(.am-button-action) {
    flex: 0 0 40px;
  }

  &__next {
    :deep(.am-button-action__icon-start) {
      transform: rotate(180deg);
    }
  }
}
</style>
