<template>
  <div class="amst-calendar-change-dialog am-flex am-flex-direction-column am-gap-24">
    <!-- Booking Context -->
    <div
      class="amst-calendar-change-dialog__context am-flex am-align-items-center am-justify-content-between am-gap-16"
    >
      <div class="amst-calendar-change-dialog__identity am-flex am-flex-direction-column am-gap-2">
        <span class="medium-16">{{ props.eventLabel }}</span>
        <span v-if="props.contextLabel" class="text-secondary regular-12">{{
          props.contextLabel
        }}</span>
      </div>
      <CalendarStatusBadge :status="props.status">{{ statusLabel }}</CalendarStatusBadge>
    </div>
    <!-- /Booking Context -->
    <!-- Change Details -->
    <div class="am-flex am-flex-direction-column am-gap-16">
      <slot />
      <!-- Warnings -->
      <div
        v-if="props.issues.length"
        class="amst-calendar-change-dialog__section am-flex am-flex-direction-column am-gap-12"
      >
        <AmAlert
          v-for="issue in props.issues"
          :key="issue.code"
          type="warning"
          full-width
          :title="issue.message"
        />
      </div>
      <!-- /Warnings -->
      <!-- Pricing -->
      <div
        v-if="$slots.pricing"
        :class="{ 'amst-calendar-change-dialog__section': !props.issues.length }"
      >
        <slot name="pricing" />
      </div>
      <!-- /Pricing -->
    </div>
    <!-- /Change Details -->
  </div>
</template>

<script setup lang="ts">
import type { CalendarStatus } from '@ameliastay/shared'

const statusTranslationKeys: Record<CalendarStatus, string> = {
  confirmed_paid: 'calendar.statuses.confirmedPaid',
  confirmed_balance_due: 'calendar.statuses.confirmedBalanceDue',
  tentative: 'calendar.statuses.tentative',
  checked_in: 'calendar.statuses.checkedIn',
  checked_out: 'calendar.statuses.checkedOut',
  cancelled: 'calendar.statuses.cancelled',
  no_show: 'calendar.statuses.noShow',
  out_of_order: 'calendar.statuses.outOfOrder',
  out_of_service: 'calendar.statuses.outOfService',
}

const props = defineProps<{
  eventLabel: string
  contextLabel: string
  status: CalendarStatus
  issues: Array<{ code: string; message: string }>
}>()
const { t } = useI18n()
const statusLabel = computed(() => t(statusTranslationKeys[props.status]))
</script>

<style scoped lang="scss">
.amst-calendar-change-dialog {
  color: var(--map-base-yankees-text-0);

  // Booking Context
  &__context {
    min-height: 40px;
  }
  &__identity {
    min-width: 0;
    overflow-wrap: anywhere;
  }
  &__context > :last-child {
    flex-shrink: 0;
  }

  // DS Alert Header
  :deep(.am-alert__content-header) {
    min-height: 22px;
  }

  // Mobile
  @media (max-width: 480px) {
    &__context {
      flex-wrap: wrap;
    }
  }

  // Sections
  &__section {
    border-top: 1px solid var(--theme-divider);
    padding-top: 16px;
  }
}
</style>
