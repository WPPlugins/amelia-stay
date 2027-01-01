<template>
  <!-- Booking Page Notice: only while the booking form is not published anywhere -->
  <div v-if="isOpen" class="amst-dashboard-booking-notice">
    <AmAlert
      type="warning"
      :title="t('dashboard.setup.bookingPage.title')"
      :description="t('dashboard.setup.bookingPage.description')"
      :action-text="t('dashboard.setup.bookingPage.action')"
      :action="open"
      full-width
    />
    <AmButtonAction
      class="amst-dashboard-booking-notice__close"
      icon-start="close"
      priority="secondary"
      type="ghost"
      size="xs"
      :aria-label="t('common.close')"
      :title="t('common.close')"
      @click="dismiss"
    />
  </div>
  <!-- /Booking Page Notice -->
</template>

<script setup lang="ts">
import {
  createApiClient,
  dismissBookingPageNotice,
  needsBookingPageNotice,
} from '@ameliastay/shared'
import { VIEW_WELCOME_MANUAL_PAGE_PAGE } from '@admin/constants/pages'

const { t } = useI18n()
const router = useRouter()

const isOpen = ref(false)

// Dismissed for the whole site: hide at once, and bring it back if the server did not store it,
// so the close button can be tried again.
const dismiss = async () => {
  isOpen.value = false
  try {
    await dismissBookingPageNotice(createApiClient())
  } catch {
    isOpen.value = true
  }
}

/** The wizard's last step: it creates the page if there is none, previews and publishes it. */
const open = () => {
  void router.push({ name: VIEW_WELCOME_MANUAL_PAGE_PAGE })
}

const load = async () => {
  try {
    isOpen.value = await needsBookingPageNotice(createApiClient())
  } catch {
    // No notice is better than an error on the dashboard.
    isOpen.value = false
  }
}

void load()
</script>

<style scoped lang="scss">
// Booking page notice
.amst-dashboard-booking-notice {
  position: relative;

  // Room for the close button after the action
  :deep(.am-alert) {
    padding-inline-end: 48px;
  }

  &__close {
    position: absolute;
    top: 50%;
    inset-inline-end: 12px;
    transform: translateY(-50%);
  }
}
</style>
