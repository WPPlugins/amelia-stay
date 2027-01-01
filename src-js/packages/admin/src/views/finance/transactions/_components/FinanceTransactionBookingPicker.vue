<template>
  <!-- Booking Picker -->
  <AmDialog
    v-model="visible"
    :title="t('finance.transactions.recordPayment.title')"
    :subtitle="t('finance.transactions.recordPayment.subtitle')"
    width="600"
    class="amst-transaction-booking-picker"
    show-close
    destroy-on-close
    @opened="loadBookings"
  >
    <div class="am-flex am-flex-direction-column am-gap-16 am-pt-8">
      <!-- Search -->
      <AmSearch
        v-model="search"
        :placeholder="t('finance.transactions.recordPayment.search')"
        :should-collapse-on-mobile="false"
      />
      <!-- /Search -->

      <!-- Loading -->
      <AmSkeleton v-if="isLoading && !bookings.length" animated>
        <template #template>
          <div class="am-flex am-flex-direction-column am-gap-8 am-pr-12">
            <div
              v-for="item in 4"
              :key="item"
              class="amst-transaction-booking-picker__option is-skeleton"
              aria-hidden="true"
            >
              <span class="amst-transaction-booking-picker__info">
                <span class="amst-transaction-booking-picker__skeleton-line">
                  <AmSkeletonItem style="width: 220px; max-width: 100%; height: 14px" />
                </span>
                <span class="amst-transaction-booking-picker__skeleton-line is-small">
                  <AmSkeletonItem style="width: 160px; max-width: 100%; height: 12px" />
                </span>
              </span>
              <span class="amst-transaction-booking-picker__meta">
                <span class="amst-transaction-booking-picker__skeleton-line">
                  <AmSkeletonItem style="width: 88px; height: 14px" />
                </span>
                <AmSkeletonItem style="width: 76px; height: 24px; border-radius: 16px" />
              </span>
            </div>
          </div>
        </template>
      </AmSkeleton>
      <!-- /Loading -->

      <!-- Error -->
      <AmAlert v-else-if="error" type="error" full-width :title="error" />
      <!-- /Error -->

      <!-- Empty -->
      <span v-else-if="!bookings.length" class="regular-14 text-secondary">
        {{ t('finance.transactions.recordPayment.noResults') }}
      </span>
      <!-- /Empty -->

      <!-- Bookings -->
      <AmScrollbar v-else max-height="360px">
        <div
          class="amst-transaction-booking-picker__list am-flex am-flex-direction-column am-gap-8 am-pr-12"
          role="listbox"
        >
          <button
            v-for="booking in bookings"
            :key="booking.id"
            type="button"
            role="option"
            class="amst-transaction-booking-picker__option"
            :class="{ 'is-selected': selectedId === booking.id }"
            :aria-selected="selectedId === booking.id"
            :disabled="!booking.can_record_payment"
            @click="selectedId = booking.id"
          >
            <span class="amst-transaction-booking-picker__info">
              <span class="medium-14 am-text-cut">
                {{ booking.guest_name ?? t('finance.transactions.unknownGuest') }} ·
                {{ booking.booking_number }}
              </span>
              <span class="regular-12 text-secondary am-text-cut">
                {{ formatSettingsDate(booking.check_in) }} –
                {{ formatSettingsDate(booking.check_out) }}
              </span>
            </span>
            <span class="amst-transaction-booking-picker__meta">
              <span class="medium-14">{{ availability(booking) }}</span>
              <AmBadge :color="bookingStatusBadgeColor(booking.status)">
                {{ bookingStatus(booking.status) }}
              </AmBadge>
            </span>
          </button>
        </div>
      </AmScrollbar>
      <!-- /Bookings -->
    </div>

    <template #footer>
      <AmButtonAction priority="secondary" type="border" @click="visible = false">
        {{ t('common.cancel') }}
      </AmButtonAction>
      <AmButtonAction :disabled="!selectedBooking" @click="confirm">
        {{ t('finance.transactions.recordPayment.continue') }}
      </AmButtonAction>
    </template>
  </AmDialog>
  <!-- /Booking Picker -->
</template>

<script setup lang="ts">
import type { TransactionBookingLookupItem } from '@ameliastay/shared'
import {
  bookingStatusBadgeColor,
  bookingStatusLabelKey,
} from '@admin/views/bookingStatusPresentation'
import { transactionErrorMessage } from '@admin/stores/pages/finance/transactionStore'
import { transactionsSource } from '../transactionsSource'
import { useTransactionFormat } from '../useTransactionFormat'

const props = defineProps<{ propertyId: number }>()

const emit = defineEmits<{ select: [booking: TransactionBookingLookupItem] }>()

const visible = defineModel<boolean>({ required: true })

const { t } = useI18n()
const { formatDate: formatSettingsDate } = utilDateFormatter()
const { formatMoney } = useTransactionFormat()

const search = shallowRef('')
const bookings = shallowRef<TransactionBookingLookupItem[]>([])
const selectedId = shallowRef<number | null>(null)
const isLoading = shallowRef(false)
const error = shallowRef<string | null>(null)
let requestId = 0

const selectedBooking = computed(
  () => bookings.value.find((booking) => booking.id === selectedId.value) ?? null,
)

watch(search, (_value, _oldValue, onCleanup) => {
  const timer = window.setTimeout(() => void loadBookings(), 300)

  onCleanup(() => window.clearTimeout(timer))
})

const availability = (booking: TransactionBookingLookupItem) => {
  if (booking.unavailable_reason === 'booking_status') {
    return t('finance.transactions.recordPayment.bookingStatus')
  }
  if (booking.unavailable_reason === 'fully_paid') {
    return t('finance.transactions.recordPayment.fullyPaid')
  }
  return t('finance.transactions.recordPayment.balanceDue', {
    amount: formatMoney(booking.balance_due_cents, booking.currency),
  })
}

const bookingStatus = (status: string) => {
  const key = bookingStatusLabelKey(status)

  return key ? t(`calendar.statuses.${key}`) : status
}

const loadBookings = async () => {
  const currentRequestId = ++requestId
  isLoading.value = true
  error.value = null

  try {
    const result = await transactionsSource().lookupBookings({
      property_id: props.propertyId,
      search: search.value.trim(),
    })

    if (currentRequestId !== requestId) return

    bookings.value = result
    if (!result.some((booking) => booking.id === selectedId.value)) selectedId.value = null
  } catch (caught) {
    if (currentRequestId !== requestId) return

    bookings.value = []
    error.value = transactionErrorMessage(
      caught,
      t('finance.transactions.recordPayment.loadFailed'),
    )
  } finally {
    if (currentRequestId === requestId) isLoading.value = false
  }
}

const confirm = () => {
  if (!selectedBooking.value) return

  emit('select', selectedBooking.value)
}
</script>

<style scoped lang="scss">
// Booking Picker
.amst-transaction-booking-picker {
  // Option
  &__option {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    width: 100%;
    min-width: 0;
    box-sizing: border-box;
    padding: 12px;
    border: 1px solid var(--map-base-danube-stroke--2);
    border-radius: 8px;
    background: var(--theme-ground-level-1-foreground);
    color: inherit;
    font: inherit;
    text-align: left;
    cursor: pointer;

    // Selected
    &.is-selected {
      border-color: var(--map-brand-primary-fill-0);
      box-shadow: inset 0 0 0 1px var(--map-brand-primary-fill-0);
    }

    // Disabled
    &:disabled {
      cursor: not-allowed;
      opacity: 0.6;
    }
  }

  // Info
  &__info {
    display: flex;
    flex: 1 1 auto;
    flex-direction: column;
    gap: 2px;
    min-width: 0;
  }

  // Meta
  &__meta {
    display: flex;
    flex: 0 0 auto;
    flex-direction: column;
    align-items: flex-end;
    gap: 4px;
    white-space: nowrap;
  }

  // Skeleton Option: same box as a loaded option, without interaction
  &__option.is-skeleton {
    cursor: default;
  }

  // Skeleton Line: one text line at its real height
  &__skeleton-line {
    display: flex;
    align-items: center;
    width: 100%;
    height: 20px;

    // Small Text (regular-12)
    &.is-small {
      height: 16px;
    }
  }
}
</style>
