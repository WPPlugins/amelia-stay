<template>
  <!-- Blocked Dates Drawer -->
  <AmDrawer
    v-if="props.event"
    v-model="visible"
    :title="t('calendar.block.title')"
    class="amst-external-drawer"
  >
    <div class="amst-external-drawer__content am-flex am-flex-direction-column">
      <!-- Source -->
      <DrawerSection class="amst-external-drawer__section">
        <div class="am-flex am-align-items-center am-gap-10">
          <div
            class="amst-external-drawer__identity am-flex am-flex-1 am-flex-direction-column am-gap-2"
          >
            <span class="medium-16">{{ t('calendar.block.title') }}</span>
            <span class="regular-12 text-secondary">{{ target }}</span>
          </div>
        </div>
      </DrawerSection>
      <!-- /Source -->
      <!-- Stay -->
      <DrawerSection class="amst-external-drawer__section">
        <!-- Header -->
        <header class="am-flex am-align-items-center am-gap-8">
          <AmIcon name="calendar-mark" type="line" color="var(--map-base-danube-symbol-2)" />
          <span class="medium-14">{{ t('calendar.externalBlock.drawer.stay') }}</span>
        </header>
        <!-- /Header -->
        <div class="amst-external-drawer__journey am-flex am-gap-8">
          <div
            v-for="step in journey"
            :key="step.key"
            class="amst-external-drawer__step am-flex am-flex-1 am-flex-direction-column am-gap-2"
            :class="`is-${step.key}`"
          >
            <span class="medium-14">{{ step.value }}</span>
            <span class="regular-12 text-secondary">{{ step.label }}</span>
          </div>
        </div>
        <div class="am-flex am-flex-direction-column am-gap-2">
          <span class="regular-12 text-secondary">{{
            t('calendar.externalBlock.drawer.room')
          }}</span>
          <span class="medium-14">{{ roomLabel }}</span>
        </div>
        <!-- Notes -->
        <div class="amst-external-drawer__note am-flex am-flex-direction-column am-gap-2">
          <span class="regular-12 text-secondary">{{ t('calendar.block.notes') }}</span>
          <span class="regular-14">{{ props.event.notes || t('calendar.block.noNotes') }}</span>
        </div>
        <!-- /Notes -->
      </DrawerSection>
      <!-- /Stay -->
      <!-- Conflict -->
      <DrawerSection
        class="amst-external-drawer__section"
        v-if="state === 'conflict' && conflictTarget"
      >
        <!-- Header -->
        <header class="am-flex am-align-items-center am-gap-8">
          <AmIcon name="warning" type="line" color="var(--theme-accent-error-0)" />
          <span class="medium-14">{{ t('calendar.externalBlock.drawer.conflict') }}</span>
        </header>
        <!-- /Header -->
        <AmAlert
          role="status"
          type="error"
          full-width
          :description="`${conflictSummary}. ${t('calendar.block.conflictBody')}`"
        />
        <AmButtonAction
          class="amst-external-drawer__show"
          type="ghost"
          size="s"
          @click="emit('showOnCalendar', conflictTarget)"
          >{{ t('calendar.externalBlock.drawer.showOnCalendar') }}</AmButtonAction
        >
      </DrawerSection>
      <!-- /Conflict -->
      <!-- Actions -->
      <DrawerSection class="amst-external-drawer__section">
        <span class="regular-12 text-secondary">{{
          t('calendar.externalBlock.drawer.notBooking')
        }}</span>
        <div class="am-flex am-gap-8">
          <AmButtonAction type="border" size="d" :loading="isLoading" @click="openEdit">{{
            t('calendar.block.edit')
          }}</AmButtonAction>
          <AmButtonAction
            priority="danger"
            type="border"
            size="d"
            :disabled="isLoading"
            @click="isDeleteOpen = true"
            >{{ t('calendar.block.delete') }}</AmButtonAction
          >
        </div>
      </DrawerSection>
      <!-- /Actions -->
    </div>
  </AmDrawer>
  <!-- /Blocked Dates Drawer -->

  <!-- Edit Dialog -->
  <CalendarBlockDialog
    v-if="props.event && editing"
    v-model="isEditOpen"
    :accommodation-types="props.accommodationTypes"
    :block="editing"
    :default-start-date="props.event.start_date"
    :property-id="props.propertyId"
    :selection="null"
    @saved="handleSaved"
  />
  <!-- /Edit Dialog -->

  <!-- Delete Confirmation -->
  <AmDialog
    v-model="isDeleteOpen"
    :title="t('calendar.block.deleteTitle')"
    width="475"
    :close-on-click-modal="!isDeleting"
    :close-on-press-escape="!isDeleting"
  >
    <p class="am-m-0 regular-14">
      {{ t('calendar.block.deleteBody') }}
    </p>
    <template #footer>
      <AmButtonAction
        priority="secondary"
        type="border"
        :disabled="isDeleting"
        @click="isDeleteOpen = false"
        >{{ t('common.cancel') }}</AmButtonAction
      >
      <AmButtonAction priority="danger" :loading="isDeleting" @click="remove">{{
        t('calendar.block.delete')
      }}</AmButtonAction>
    </template>
  </AmDialog>
  <!-- /Delete Confirmation -->
</template>
<script setup lang="ts">
import { AmMessage } from 'amelia-booking-ui'
import {
  apiErrorCode,
  apiErrorMessage,
  createApiClient,
  deleteAvailabilityBlock,
  getAvailabilityBlock,
} from '@ameliastay/shared'
import type {
  AvailabilityBlock,
  CalendarAccommodationType,
  CalendarIcalBlockEvent,
  CalendarOverbookingConflict,
  CalendarRoomConflict,
} from '@ameliastay/shared'
import { DateTime } from 'luxon'
import {
  formatExternalBlockConflict,
  getExternalBlockConflictRanges,
  getExternalBlockConflictTarget,
  getExternalBlockNights,
  getExternalBlockState,
} from '../calendarExternalBlock'
import CalendarBlockDialog from './CalendarBlockDialog.vue'
import type { CalendarConflictNavigationTarget } from '../calendarTimeline'
const { t } = useI18n()
const props = defineProps<{
  event: CalendarIcalBlockEvent | null
  accommodationTypes: CalendarAccommodationType[]
  typeConflicts: CalendarOverbookingConflict[]
  roomConflicts: CalendarRoomConflict[]
  locale: string
  propertyId: number
  timezone: string
}>()
const emit = defineEmits<{
  showOnCalendar: [target: CalendarConflictNavigationTarget]
  updated: []
}>()
const visible = defineModel<boolean>({ required: true })
const editing = shallowRef<AvailabilityBlock | null>(null)
const isEditOpen = shallowRef(false)
const isDeleteOpen = shallowRef(false)
const isLoading = shallowRef(false)
const isDeleting = shallowRef(false)
const type = computed(() =>
  props.accommodationTypes.find((candidate) => candidate.id === props.event?.accommodation_type_id),
)
const room = computed(() =>
  type.value?.accommodations.find((candidate) => candidate.id === props.event?.accommodation_id),
)
const target = computed(() =>
  props.event?.accommodation_id === null
    ? (type.value?.name ?? '')
    : t('calendar.overdue.room', { number: room.value?.accommodation_number ?? '' }),
)

const ranges = computed(() =>
  props.event
    ? getExternalBlockConflictRanges(props.event, props.typeConflicts, props.roomConflicts)
    : [],
)
const state = computed(() =>
  props.event ? getExternalBlockState(props.event, ranges.value) : 'normal',
)
const conflictTarget = computed(() =>
  props.event ? getExternalBlockConflictTarget(props.event, ranges.value) : null,
)
const conflictSummary = computed(() =>
  formatExternalBlockConflict(ranges.value, target.value, props.locale, props.timezone, t),
)
const roomLabel = computed(() =>
  props.event?.accommodation_id === null
    ? t('calendar.externalBlock.drawer.pooledRoom', { type: type.value?.name ?? '' })
    : (room.value?.accommodation_number ?? ''),
)
const journey = computed(() => {
  if (!props.event) return []
  const format = (value: string) =>
    DateTime.fromISO(value, { zone: props.timezone }).setLocale(props.locale).toFormat('ccc, LLL d')
  return [
    {
      key: 'checkIn',
      value: format(props.event.start_date),
      label: t('calendar.bookingDrawer.stay.checkIn'),
    },
    {
      key: 'nights',
      value: String(getExternalBlockNights(props.event)),
      label: t('calendar.bookingDrawer.stay.nights', {
        count: getExternalBlockNights(props.event),
      }),
    },
    {
      key: 'checkOut',
      value: format(props.event.end_date),
      label: t('calendar.bookingDrawer.stay.checkOut'),
    },
  ]
})
// The edit form needs the stored block and its version, so a concurrent change is reported.
const openEdit = async () => {
  if (!props.event || isLoading.value) return
  isLoading.value = true
  try {
    editing.value = await getAvailabilityBlock(createApiClient(), props.propertyId, props.event.id)
    isEditOpen.value = true
  } catch (caught) {
    AmMessage({
      message: apiErrorMessage(caught) ?? t('calendar.block.messages.loadFailed'),
      type: 'error',
    })
  } finally {
    isLoading.value = false
  }
}
const handleSaved = () => {
  AmMessage({ message: t('calendar.block.messages.saved'), type: 'success' })
  visible.value = false
  emit('updated')
}
const remove = async () => {
  if (!props.event || isDeleting.value) return
  isDeleting.value = true
  try {
    await deleteAvailabilityBlock(
      createApiClient(),
      props.propertyId,
      props.event.id,
      props.event.version,
    )
    isDeleteOpen.value = false
    visible.value = false
    AmMessage({ message: t('calendar.block.messages.deleted'), type: 'success' })
    emit('updated')
  } catch (caught) {
    AmMessage({
      message: apiErrorMessage(caught) ?? t('calendar.block.messages.deleteFailed'),
      type: 'error',
    })
    // The shown dates are outdated: load the current ones, so the user decides on those.
    if (apiErrorCode(caught) === 'ameliastay_block_stale') {
      isDeleteOpen.value = false
      visible.value = false
      emit('updated')
    }
  } finally {
    isDeleting.value = false
  }
}
</script>
<style scoped lang="scss">
.amst-external-drawer {
  // Sections
  &__section {
    gap: 12px;
  }
  // Source
  &__identity {
    min-width: 0;
    overflow-wrap: anywhere;
  }
  // Notes
  &__note {
    overflow-wrap: anywhere;
  }
  // Stay
  &__step {
    min-width: 0;
    padding: 12px;
    border-radius: 8px;
    box-sizing: border-box;
    background: var(--map-base-danube-fill--3);
  }
  &__step.is-nights .regular-12 {
    text-transform: lowercase;
  }
  // Conflict Action
  &__show {
    align-self: flex-start;
    height: 20px;
    padding: 0;
    line-height: 20px;

    // Link Hover
    @media (hover: hover) and (pointer: fine) {
      &:hover:not(:focus):not(:disabled):not(:active) {
        text-decoration: underline;

        :deep(.am-button-action__transition) {
          display: none;
        }
      }
    }
  }
  // Mobile
  @include mobile-only {
    &__content {
      padding-bottom: 32px;
    }
    &__content :deep(.amst-drawer-section) {
      border-radius: 16px;
      margin: 0 16px 16px;
      &:last-child {
        margin-bottom: 0;
      }
    }
    &__journey {
      flex-wrap: wrap;
    }
    &__step.is-nights {
      order: 3;
      flex-basis: 100%;
    }
  }
}
</style>
