<template>
  <!-- Dashboard Page -->
  <div class="amst-dashboard-canvas">
    <ViewPageLayout class="amst-dashboard">
      <!-- Data State -->
      <DashboardSkeleton v-if="loading" />
      <div v-else-if="error" class="am-flex am-flex-direction-column am-gap-16">
        <span class="regular-14 text-secondary">{{ error }}</span>
        <AmButtonAction priority="secondary" type="ghost" @click="load">{{
          t('calendar.actions.retry')
        }}</AmButtonAction>
      </div>
      <!-- /Data State -->
      <template v-else-if="snapshot">
        <!-- Dashboard Action -->
        <div class="amst-dashboard__actions am-flex am-justify-content-end">
          <AmButtonAction size="d" icon-start="plus" @click="createBooking">
            {{ t('dashboard.actions.newBooking') }}
          </AmButtonAction>
        </div>
        <!-- /Dashboard Action -->
        <!-- Page Notices -->
        <Teleport to="#amst-page-notices">
          <!-- Demo Data -->
          <DashboardDemoBanner v-if="windowSettings.demo?.active" />
          <!-- /Demo Data -->
          <!-- Booking Page -->
          <DashboardBookingPageNotice v-else />
          <!-- /Booking Page -->
        </Teleport>
        <!-- /Page Notices -->
        <DashboardMetrics :metrics="snapshot.metrics" @select="openMetricBookings">
        </DashboardMetrics>

        <!-- Dashboard Sections -->
        <div class="amst-dashboard__sections">
          <div class="amst-dashboard__primary">
            <DashboardBookings
              ref="bookings"
              :actions="bookingActions"
              v-model:selected-date="selectedDate"
              class="amst-dashboard__bookings"
              :bookings="snapshot.bookings"
              :today="today"
              @open="openBooking"
            />
          </div>
        </div>
        <!-- /Dashboard Sections -->
      </template>
    </ViewPageLayout>
    <!-- Shared Booking Create Dialog -->
    <Teleport to="body">
      <BookingCreateDialog
        v-if="property"
        v-model="isCreateBookingDialogOpen"
        v-model:mode="bookingMode"
        :accommodation-types="accommodationTypes"
        :currency="property.baseCurrency"
        :default-start-date="today"
        entry="global_create"
        :is-loading-rate-plans="isLoadingBookingRatePlans"
        :is-saving="isSavingBooking"
        :property-id="property.id"
        :rate-plans="bookingRatePlans"
        :selection="null"
        :server-error="bookingCreateError"
        :external-blocks="bookingCreateExternalBlockError?.blocks ?? null"
        :timezone="property.timezone"
        @save="saveNewBooking"
      />
    </Teleport>
    <!-- /Shared Booking Create Dialog -->
    <!-- Shared Booking Drawer -->
    <Teleport to="body">
      <BookingDrawer
        v-if="property"
        v-model="isBookingDrawerOpen"
        :booking-id="selectedBookingId"
        :accommodation-types="accommodationTypes"
        :locale="locale.replaceAll('_', '-')"
        :property-id="property.id"
        :timezone="property.timezone"
        @open-booking="openBookingById"
        @open-service-period="openCalendar(selectedDate)"
        @updated="load"
      />
    </Teleport>
    <!-- /Shared Booking Drawer -->
  </div>
  <!-- /Dashboard Page -->
</template>

<script setup lang="ts">
import BookingDrawer from '@admin/components/booking/BookingDrawer.vue'
import BookingCreateDialog from '@admin/components/booking/BookingCreateDialog.vue'
import { useBookingCreate } from '@admin/composables/useBookingCreate'
import { copyTextWithFeedback } from '@admin/utils/global/copyTextWithFeedback'
import type { ContextMenuAction } from '@admin/types'
import { WP_AMELIA_STAY_CALENDAR_PAGE } from '@admin/constants'
import type { DashboardBooking, DashboardMetric } from './dashboardTypes'
import { useDashboardData } from './useDashboardData'
import DashboardDemoBanner from './_components/DashboardDemoBanner.vue'
import DashboardBookingPageNotice from './_components/DashboardBookingPageNotice.vue'

const { t, locale } = useI18n()
const { redirectToWordPressAdminPage, getRedirectLink } = utilRedirect()
const selectedBookingId = shallowRef<number | null>(null)
const isBookingDrawerOpen = shallowRef(false)
// Today's arrivals only, or the whole queue for later arrivals.
const bookings = useTemplateRef<{
  showView: (view: DashboardMetric['key']) => void
}>('bookings')

const { windowSettings } = storeToRefs(useWindowSettingsStore())
const property = computed(() => windowSettings.value.currentProperty)
const { today, selectedDate, snapshot, accommodationTypes, loading, error, load } =
  useDashboardData(property, t)
const {
  visible: isCreateBookingDialogOpen,
  mode: bookingMode,
  ratePlans: bookingRatePlans,
  loadingRatePlans: isLoadingBookingRatePlans,
  saving: isSavingBooking,
  serverError: bookingCreateError,
  externalBlockError: bookingCreateExternalBlockError,
  open: openBookingCreateDialog,
  save: saveNewBooking,
} = useBookingCreate(property, t, load)

const openMetricBookings = (view: DashboardMetric['key']) => {
  bookings.value?.showView(view)
}

const openCalendar = (date = today.value) => {
  redirectToWordPressAdminPage(WP_AMELIA_STAY_CALENDAR_PAGE, `/?date=${encodeURIComponent(date)}`)
}

const createBooking = () => {
  void openBookingCreateDialog()
}

const openBookingById = (bookingId: number) => {
  selectedBookingId.value = bookingId
  isBookingDrawerOpen.value = true
}

const openBooking = (booking: DashboardBooking) => openBookingById(booking.id)

const bookingCalendarHash = (bookingId: number) => {
  const query = new URLSearchParams({ booking: String(bookingId), date: selectedDate.value })
  return `/?${query.toString()}`
}

const copyBookingReference = (bookingId: number) => {
  const booking = snapshot.value?.bookings.find((item) => item.id === bookingId)
  if (!booking) return
  void copyTextWithFeedback(
    booking.bookingNumber,
    t('calendar.bookingDrawer.messages.referenceCopied'),
    t('calendar.bookingDrawer.messages.copyFailed'),
  )
}

const copyBookingLink = (bookingId: number) => {
  void copyTextWithFeedback(
    getRedirectLink(WP_AMELIA_STAY_CALENDAR_PAGE, bookingCalendarHash(bookingId)),
    t('calendar.bookingDrawer.messages.linkCopied'),
    t('calendar.bookingDrawer.messages.copyFailed'),
  )
}

const bookingActions = computed<ContextMenuAction[]>(() => [
  {
    label: t('dashboard.actions.openInCalendar'),
    icon: 'calendar-minimalistic',
    handler: (id) => {
      if (typeof id === 'number') {
        redirectToWordPressAdminPage(WP_AMELIA_STAY_CALENDAR_PAGE, bookingCalendarHash(id))
      }
    },
  },
  {
    label: t('calendar.bookingDrawer.actions.copyReference'),
    icon: 'copy',
    handler: (id) => {
      if (typeof id === 'number') copyBookingReference(id)
    },
  },
  {
    label: t('calendar.bookingDrawer.actions.copyLink'),
    icon: 'link-closed',
    handler: (id) => {
      if (typeof id === 'number') copyBookingLink(id)
    },
  },
])

provide('pageTitle', t('dashboard.title'))
</script>

<style scoped lang="scss">
// Dashboard canvas follows the plugin width, independent of WordPress chrome.
.amst-dashboard-canvas {
  container: dashboard / inline-size;
}

.amst-dashboard {
  height: auto;
  padding: 24px;
  gap: 24px;

  :deep(.amst-vp-layout__main) {
    max-width: none;
    padding: 0;
    gap: 24px;
    background: transparent;
    border-radius: 0;
    box-shadow: none;
  }

  :deep(.am-button-action__size__s) {
    padding-inline: 16px;
  }

  &__sections,
  &__primary {
    display: flex;
    flex-direction: column;
    gap: 24px;
    min-width: 0;
  }

  &__sections {
    display: grid;
  }

  // Mobile
  @container dashboard (max-width: 767px) {
    padding: 0 16px 16px;
    gap: 16px;

    // Header spans the full mobile canvas.
    :deep(.amst-header) {
      margin-inline: -16px;
    }

    :deep(.amst-vp-layout__main),
    &__sections {
      gap: 16px;
    }
  }
}
</style>
