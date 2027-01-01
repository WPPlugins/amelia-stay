<template>
  <!-- Placement Actions -->
  <div class="amst-calendar-unassigned-placement">
    <div
      class="amst-calendar-unassigned-placement__content am-flex am-flex-direction-column am-gap-4"
    >
      <span class="medium-14">{{ title }}</span>
      <span class="regular-12">{{ description }}</span>
    </div>

    <div class="amst-calendar-unassigned-placement__buttons am-flex am-align-items-center am-gap-8">
      <AmButtonAction
        v-if="props.warningOption"
        priority="warning"
        :loading="props.assigning"
        @click="emit('confirmWarning')"
      >
        {{ t('calendar.unassigned.placement.assignAnyway') }}
      </AmButtonAction>
      <AmButtonAction priority="white" @click="emit('back')">
        {{ t('calendar.unassigned.placement.backToList') }}
      </AmButtonAction>
      <AmButtonAction
        class="amst-calendar-unassigned-placement__cancel"
        priority="white"
        type="ghost"
        size="d"
        icon-start="close"
        :aria-label="t('calendar.unassigned.placement.cancel')"
        @click="emit('cancel')"
      />
    </div>
  </div>
  <!-- /Placement Actions -->
</template>

<script setup lang="ts">
import type { BookingAssignmentOption, UnassignedBooking } from '@ameliastay/shared'
import { DateTime } from 'luxon'

const props = defineProps<{
  assigning: boolean
  booking: UnassignedBooking
  hoveredOption: BookingAssignmentOption | null
  locale: string
  selectableCount: number
  warningOption: BookingAssignmentOption | null
}>()

const emit = defineEmits<{
  back: []
  cancel: []
  confirmWarning: []
}>()

const { t } = useI18n()
const title = computed(() => {
  if (props.warningOption) {
    return t('calendar.unassigned.placement.oosTitle', {
      room: props.warningOption.accommodation_number,
    })
  }
  if (props.hoveredOption) {
    return t('calendar.unassigned.placement.dropTitle', {
      room: props.hoveredOption.accommodation_number,
    })
  }
  if (props.selectableCount === 0) {
    return t('calendar.unassigned.placement.noUnitsTitle')
  }

  return t('calendar.unassigned.placement.title')
})
const description = computed(() => {
  if (props.warningOption) {
    return t('calendar.unassigned.placement.oosDescription')
  }
  if (props.selectableCount === 0) {
    return t('calendar.unassigned.placement.noUnits')
  }
  if (props.hoveredOption) {
    return t('calendar.unassigned.placement.hint', { count: props.selectableCount })
  }

  const start = DateTime.fromISO(props.booking.check_in).setLocale(props.locale).toFormat('LLL d')
  const end = DateTime.fromISO(props.booking.check_out).setLocale(props.locale).toFormat('LLL d')
  return t('calendar.unassigned.placement.summary', {
    guest: props.booking.guest.name,
    start,
    end,
    type: props.booking.accommodation_type.name,
  })
})
</script>

<style scoped lang="scss">
// Placement Actions
.amst-calendar-unassigned-placement {
  width: min(960px, calc(100vw - 32px));
  min-height: 64px;
  padding: 12px 16px 12px 20px;
  border-radius: 12px;
  box-sizing: border-box;
  position: fixed;
  z-index: 30;
  bottom: 20px;
  left: 50%;
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  color: var(--primitive-white);
  background: var(--map-base-yankees-text-0);
  box-shadow: 0 12px 32px var(--theme-bw-o20);
  transform: translateX(-50%);

  &__content {
    min-width: 0;

    span {
      color: var(--primitive-white);
    }
  }

  &__buttons {
    flex: 0 0 auto;
  }

  &__cancel {
    color: var(--primitive-white);

    :deep(.am-button-action__icon-start) {
      fill: var(--primitive-white);
      stroke: var(--primitive-white);
    }
  }

  // Mobile
  @include mobile-only {
    align-items: stretch;
    flex-direction: column;

    &__buttons {
      justify-content: flex-end;
    }
  }
}
</style>
