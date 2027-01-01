<template>
  <div class="amst-welcome-page am-flex am-flex-direction-column am-gap-16">
    <!-- Created: one line when everything was; the full receipt only when something was not -->
    <AmAlert
      v-if="store.receipt?.outcome === 'applied' && !store.receipt.errors.length"
      type="success"
      :description="createdText"
      full-width
    />
    <WelcomeSetupReceipt v-else-if="store.receipt" :receipt="store.receipt" />
    <!-- /Created -->

    <WelcomeBookingPageCard @publishing="isPublishing = $event" />

    <!-- Rooms And Prices: what the form on that page offers -->
    <WelcomeCard
      v-if="rooms.length && !store.isAlreadySetUp"
      class="amst-welcome-page__rooms am-flex am-flex-direction-column am-gap-8"
    >
      <span class="medium-12 text-secondary">{{ t('welcome.manual.page.roomsTitle') }}</span>
      <div
        v-for="room in rooms"
        :key="room.name"
        class="am-flex am-align-items-center am-justify-content-between am-gap-12 regular-14"
      >
        <span class="am-text-cut">{{ room.name }}</span>
        <span class="medium-14">{{ room.price }}</span>
      </div>
    </WelcomeCard>
    <!-- /Rooms And Prices -->

    <WelcomePaymentsNote class="am-mt-8" />

    <!-- Usage Tracking: only while the consent notice is kept off the wizard (see below) -->
    <WelcomeUsageTracking v-if="offersUsageTracking" v-model="usageTracking" class="am-mt-8" />
    <!-- /Usage Tracking -->

    <!-- Finish: a full page load, so the dashboard sees the property -->
    <div class="am-flex am-justify-content-end">
      <AmButtonAction :disabled="isPublishing" :loading="isFinishing" @click="finish">
        {{ t('welcome.manual.page.finish') }}
      </AmButtonAction>
    </div>
    <!-- /Finish -->
  </div>
</template>

<script setup lang="ts">
import { AmMessage } from 'amelia-booking-ui'
import { apiErrorMessage, createApiClient, updatePluginSettingsSection } from '@ameliastay/shared'
import { WP_AMELIA_STAY_DASHBOARD_PAGE } from '@admin/constants/pages'
import { useWelcomeManualStore } from '@admin/stores/pages/welcome/welcomeManualStore'
import { moneyOf } from '@admin/utils/pages/welcome/utilWelcomeForm'
import WelcomeBookingPageCard from '../../_components/WelcomeBookingPageCard.vue'
import WelcomeCard from '../../_components/WelcomeCard.vue'
import WelcomePaymentsNote from '../../_components/WelcomePaymentsNote.vue'
import WelcomeSetupReceipt from '../../_components/WelcomeSetupReceipt.vue'
import WelcomeUsageTracking from '../../_components/WelcomeUsageTracking.vue'

const { t } = useI18n()
const { formatPrice } = utilPrice()
const { redirectToWordPressAdminPage } = utilRedirect()
const store = useWelcomeManualStore()
const windowSettingsStore = useWindowSettingsStore()

const isPublishing = ref(false)

/** What was created, by name and count: a vacation rental is one unit per room type. */
const createdText = computed(() => {
  const types = store.form.room_types
  const units = store.singleUnit
    ? types.length
    : types.reduce((sum, room) => sum + (Number.isFinite(room.units) ? room.units : 0), 0)

  return t('welcome.manual.page.created', {
    name: store.form.property.name.trim(),
    roomTypes: t('welcome.manual.page.roomTypes', { count: types.length }),
    units: t('welcome.manual.page.units', { count: units }),
  })
})

/** The room types and prices the wizard sent, as the booking form will show them. */
const rooms = computed(() =>
  store.form.room_types
    .filter((room) => room.name.trim() && moneyOf(room.price) !== null)
    .map((room) => ({
      name: room.name.trim(),
      price: formatPrice(moneyOf(room.price) ?? 0, store.form.property.currency),
    })),
)

/**
 * The wizard asks about usage tracking once its property was created in this page load: the page
 * was rendered without a property, so the server kept the library's consent notice off it. After a
 * reload the notice is back, and the wizard does not ask a second time. Only an administrator can
 * agree for the site.
 */
const offersUsageTracking = computed(
  () =>
    windowSettingsStore.windowSettings.usageTracking?.canManage === true &&
    (store.receipt !== null || store.isAlreadySetUp),
)
/** The stored choice: off on a new site. */
const storedUsageTracking = windowSettingsStore.windowSettings.usageTracking?.enabled === true
const usageTracking = ref(storedUsageTracking)
const isFinishing = ref(false)

/**
 * A changed switch is the administrator's choice and is saved like Settings › General saves it.
 * Leaving it as it was is no choice: nothing is sent, the consent notice stays armed.
 */
const saveUsageTracking = async (): Promise<boolean> => {
  if (!offersUsageTracking.value || usageTracking.value === storedUsageTracking) {
    return true
  }

  try {
    await updatePluginSettingsSection(createApiClient(), 'general', {
      usage_tracking_enabled: usageTracking.value,
    })

    return true
  } catch (caught) {
    AmMessage({ type: 'error', message: apiErrorMessage(caught) ?? t('settings.saveFailed') })

    return false
  }
}

const finish = async () => {
  isFinishing.value = true

  if (!(await saveUsageTracking())) {
    isFinishing.value = false

    return
  }

  redirectToWordPressAdminPage(WP_AMELIA_STAY_DASHBOARD_PAGE)
}
</script>
