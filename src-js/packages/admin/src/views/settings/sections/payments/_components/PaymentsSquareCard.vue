<template>
  <!-- Square -->
  <SettingsCard
    :title="t('settings.payments.square.title')"
    :description="t('settings.payments.square.description')"
    actions-top
  >
    <template #icon><AmIcon name="square" category="payment-methods" size="l" /></template>
    <template #actions>
      <!-- Mode -->
      <AmBadge
        v-if="store.squareConnected && store.squareMode"
        :color="store.squareMode === 'test' ? 'orange' : 'leaf'"
        size="s"
      >
        {{ t(`settings.payments.square.${store.squareMode}`) }}
      </AmBadge>
      <!-- /Mode -->
      <!-- Not Connected -->
      <AmBadge v-else-if="!store.squareConnected" color="purple" size="s">
        {{ t('settings.payments.notConnected') }}
      </AmBadge>
      <!-- /Not Connected -->
    </template>
    <!-- Error -->
    <AmAlert
      v-if="store.gatewayErrors.square"
      type="error"
      :title="store.gatewayErrors.square"
      full-width
    />
    <!-- /Error -->
    <!-- Connected Merchant -->
    <template v-if="store.squareConnected">
      <div class="am-flex am-align-items-center am-justify-content-between am-gap-12">
        <div class="am-flex am-flex-direction-column am-gap-4">
          <span class="amst-square-card__muted regular-12">{{
            t('settings.payments.square.connectedAs')
          }}</span>
          <span class="amst-square-card__merchant medium-14">{{
            store.saved.square?.merchant_id
          }}</span>
        </div>
        <AmButtonAction
          v-if="!confirmingDisconnect"
          native-type="button"
          priority="secondary"
          type="border"
          :disabled="store.isDisconnectingSquare"
          @click="confirmingDisconnect = true"
        >
          {{ t('settings.payments.square.disconnect') }}
        </AmButtonAction>
      </div>
      <!-- Location -->
      <AmFormItem
        :label="t('settings.payments.square.location')"
        :error="store.errors.square.locationId"
      >
        <AmSelect
          :model-value="form.locationId"
          :loading="store.isLoadingSquareLocations"
          :disabled="store.isLoadingSquareLocations"
          full-width
          @update:model-value="store.setField('square', 'locationId', $event)"
        >
          <AmOption
            v-for="location in locationOptions"
            :key="location.id"
            :value="location.id"
            :label="location.label"
          />
        </AmSelect>
        <span class="amst-square-card__muted regular-12">{{
          t('settings.payments.square.locationHint')
        }}</span>
      </AmFormItem>
      <!-- /Location -->
      <!-- Currency -->
      <AmAlert
        v-if="store.squareCurrencyMismatch"
        type="warning"
        :title="t('settings.payments.square.currencyTitle')"
        :description="t('settings.payments.square.currencyNote', { currency: propertyCurrency })"
        full-width
      />
      <!-- /Currency -->
      <!-- Apple Pay -->
      <div class="am-flex am-align-items-center am-justify-content-between am-gap-12">
        <div class="am-flex am-flex-direction-column am-gap-4">
          <span class="amst-square-card__muted regular-12">{{
            t('settings.payments.square.applePay')
          }}</span>
          <span class="medium-14">{{
            t(`settings.payments.square.applePayStatus.${applePay}`)
          }}</span>
          <span v-if="applePay !== 'verified'" class="amst-square-card__muted regular-12">
            {{ t(`settings.payments.square.applePayNote.${applePay}`) }}
          </span>
        </div>
        <AmButtonAction
          v-if="applePay !== 'verified' && applePay !== 'unavailable'"
          native-type="button"
          priority="secondary"
          type="border"
          :loading="store.isRegisteringApplePay"
          @click="store.registerApplePay()"
        >
          {{ t('settings.payments.square.applePayRetry') }}
        </AmButtonAction>
      </div>
      <!-- /Apple Pay -->
      <!-- Disconnect Confirmation -->
      <AmAlert
        v-if="confirmingDisconnect"
        type="warning"
        :title="t('settings.payments.square.disconnectTitle')"
        full-width
      >
        <template #description>
          <span>{{ t('settings.payments.square.disconnectNote') }}</span>
          <div class="am-flex am-gap-8 am-pt-8">
            <AmButtonAction
              native-type="button"
              priority="danger"
              size="xs"
              :loading="store.isDisconnectingSquare"
              @click="disconnect"
            >
              {{ t('settings.payments.square.disconnectConfirm') }}
            </AmButtonAction>
            <AmButtonAction
              native-type="button"
              priority="secondary"
              size="xs"
              :disabled="store.isDisconnectingSquare"
              @click="confirmingDisconnect = false"
            >
              {{ t('settings.payments.square.disconnectCancel') }}
            </AmButtonAction>
          </div>
        </template>
      </AmAlert>
      <!-- /Disconnect Confirmation -->
    </template>
    <!-- /Connected Merchant -->
    <!-- Connect -->
    <PaymentsConnectRow
      v-else
      :info="t('settings.payments.square.connectInfo')"
      :test-mode="form.testMode"
      :test-mode-label="t('settings.payments.square.testMode')"
      :hide-test-mode="!store.squareLiveAvailable || !store.squareSandboxAvailable"
      :connect-label="t('settings.payments.square.connect')"
      :loading="store.isConnectingSquare"
      @update:test-mode="setTestMode"
      @connect="store.connectSquare()"
    >
      <!-- Live Unavailable -->
      <span v-if="!store.squareLiveAvailable" class="amst-square-card__muted regular-12">{{
        t('settings.payments.square.liveUnavailable')
      }}</span>
      <!-- /Live Unavailable -->
    </PaymentsConnectRow>
    <!-- /Connect -->
  </SettingsCard>
  <!-- /Square -->
</template>
<script setup lang="ts">
import { AmMessage } from 'amelia-booking-ui'
import SettingsCard from '../../../_components/SettingsCard.vue'
import PaymentsConnectRow from './PaymentsConnectRow.vue'

const { t } = useI18n()
const store = useSettingsPaymentsStore()
const confirmingDisconnect = shallowRef(false)
const form = computed(() => store.forms.square)
const applePay = computed(() => store.saved.square?.apple_pay ?? 'none')
const propertyCurrency = computed(() => (store.saved.square?.currency ?? '').toUpperCase())
// The saved location stays selectable while the list loads or when Square no longer lists it.
const locationOptions = computed(() => {
  const options = store.squareLocations.map((location) => ({
    id: location.id,
    label: `${location.name} (${location.currency.toUpperCase()})`,
  }))
  const saved = store.saved.square
  if (saved?.location_id && !options.some((option) => option.id === saved.location_id)) {
    options.unshift({
      id: saved.location_id,
      label: `${saved.location_id} (${(saved.location_currency ?? '').toUpperCase()})`,
    })
  }
  return options
})
// An installation offers one Square environment when the other has no middleware: a development
// install connects sandbox sellers only, a production build live sellers only.
watch(
  () => [store.squareLiveAvailable, store.squareSandboxAvailable],
  ([live, sandbox]) => {
    if (!live) store.forms.square.testMode = true
    else if (!sandbox) store.forms.square.testMode = false
  },
  { immediate: true },
)
onMounted(() => {
  window.addEventListener('pageshow', store.resetSquareConnecting)
})
onBeforeUnmount(() => {
  window.removeEventListener('pageshow', store.resetSquareConnecting)
})
const setTestMode = (testMode: boolean) => {
  store.setField(
    'square',
    'testMode',
    (testMode && store.squareSandboxAvailable) || !store.squareLiveAvailable,
  )
}
const disconnect = async () => {
  const result = await store.disconnectSquare()
  if (result === null) return
  confirmingDisconnect.value = false
  AmMessage({
    message: t(
      result === 'not_bound'
        ? 'settings.payments.square.notBound'
        : 'settings.payments.square.disconnected',
    ),
    type: result === 'not_bound' ? 'warning' : 'success',
  })
}
</script>
<style lang="scss">
.amst-square-card {
  // Muted Text
  &__muted {
    color: var(--theme-main-text--1);
  }

  // Merchant
  &__merchant {
    word-break: break-all;
  }
}
</style>
