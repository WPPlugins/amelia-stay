<template>
  <AmDialog
    v-model="visible"
    :title="dialogTitle"
    width="600"
    class="amst-booking-transition-dialog"
    :show-close="!props.loading"
    :close-on-click-modal="!props.loading"
    :close-on-press-escape="!props.loading"
    destroy-on-close
  >
    <!-- Header -->
    <template #header>
      <div class="am-flex am-flex-direction-column am-gap-8">
        <span class="medium-18">{{ dialogTitle }}</span>
        <span class="regular-14 text-secondary">{{
          t('calendar.bookingDrawer.confirmation.warningCount', {
            count: props.capability.warnings.length + Number(!!props.idDocumentMissing),
          })
        }}</span>
      </div>
    </template>
    <!-- /Header -->
    <div class="am-flex am-flex-direction-column am-gap-12">
      <!-- Missing Document -->
      <div
        v-if="props.idDocumentMissing"
        class="am-flex am-flex-direction-column am-gap-12"
        :class="{ 'am-pb-4': props.capability.warnings.length }"
      >
        <AmAlert
          type="warning"
          full-width
          :title="t('calendar.bookingDrawer.confirmation.idDocumentMissing')"
          :description="t('calendar.bookingDrawer.confirmation.idDocumentNotice')"
        />
        <AmForm :model="fields" class="amst-registration-form am-gap-16" @submit.prevent>
          <GuestIdDocumentFields :fields="fields" @update="updateDocument" />
        </AmForm>
        <AmAlert
          v-if="validation || props.error"
          type="error"
          full-width
          :title="validation || props.error || ''"
        />
      </div>
      <!-- /Missing Document -->

      <!-- Warnings -->
      <AmAlert
        v-for="warning in props.capability.warnings"
        :key="warning"
        type="warning"
        full-width
        :title="warningLabel(warning)"
      />
      <span v-if="helperLabel" class="regular-14 text-secondary">{{ helperLabel }}</span>
      <!-- /Warnings -->
    </div>

    <!-- Footer -->
    <template #footer>
      <AmButtonAction
        priority="secondary"
        type="border"
        :disabled="props.loading"
        @click="visible = false"
      >
        {{ t('common.cancel') }}
      </AmButtonAction>
      <AmButtonAction :loading="props.loading" @click="confirm">
        {{ actionLabel }}
      </AmButtonAction>
    </template>
    <!-- /Footer -->
  </AmDialog>
</template>

<script setup lang="ts">
import GuestIdDocumentFields from '@admin/components/GuestIdDocumentFields.vue'
import {
  emptyDocumentFields,
  documentError,
  documentInput,
  type DocumentFields,
} from '@admin/utils/guestIdDocument'
import type {
  GuestIdDocumentInput,
  CalendarBookingActionCapability,
  CalendarBookingActionWarning,
  CalendarBookingLifecycleAction,
} from '@ameliastay/shared'

const props = defineProps<{
  action: CalendarBookingLifecycleAction
  capability: CalendarBookingActionCapability
  guestName: string
  roomName: string
  currency: string
  loading: boolean
  modelValue: boolean
  idDocumentMissing?: boolean
  error?: string | null
}>()

const emit = defineEmits<{
  confirm: [extra?: { guestIdDocument: GuestIdDocumentInput }]
  'update:modelValue': [value: boolean]
}>()

const { t } = useI18n()
const { formatPrice } = utilPrice()

const fields = ref(emptyDocumentFields())
const validation = shallowRef('')
const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => {
    if (!props.loading) emit('update:modelValue', value)
  },
})
const actionTranslationKeys: Record<CalendarBookingLifecycleAction, string> = {
  confirm: 'calendar.bookingDrawer.actions.confirm',
  'check-in': 'calendar.bookingDrawer.confirmation.checkInAnyway',
  'check-out': 'calendar.bookingDrawer.confirmation.checkOutAnyway',
}
const dialogTitleKeys: Record<CalendarBookingLifecycleAction, string> = {
  confirm: 'calendar.bookingDrawer.confirmation.confirmTitle',
  'check-in': 'calendar.bookingDrawer.confirmation.checkInTitle',
  'check-out': 'calendar.bookingDrawer.confirmation.checkOutTitle',
}
const actionLabel = computed(() =>
  t(
    props.idDocumentMissing && !props.capability.warnings.length
      ? 'calendar.bookingDrawer.actions.checkIn'
      : actionTranslationKeys[props.action],
  ),
)
const dialogTitle = computed(() => t(dialogTitleKeys[props.action], { guest: props.guestName }))

const helperLabel = computed(() => {
  if (!props.capability.warnings.length) return ''
  if (props.action === 'check-out')
    return props.capability.warnings.includes('outstanding_balance')
      ? t('calendar.bookingDrawer.confirmation.checkOutNotice')
      : ''
  const balanceOnly =
    props.capability.warnings.length === 1 && props.capability.warnings[0] === 'outstanding_balance'
  return t(
    balanceOnly
      ? 'calendar.bookingDrawer.confirmation.balanceNotice'
      : 'calendar.bookingDrawer.confirmation.roomNotice',
  )
})

watch(
  () => props.modelValue,
  () => {
    fields.value = emptyDocumentFields()
    validation.value = ''
  },
)
const updateDocument = (key: keyof DocumentFields, value: string) => {
  fields.value[key] = value
  validation.value = ''
}
const confirm = () => {
  if (props.idDocumentMissing) {
    const issue = documentError(fields.value)
    if (issue) {
      validation.value = t('guests.idDocument.' + issue)
      return
    }
    const guestIdDocument = documentInput(fields.value)
    if (guestIdDocument) {
      emit('confirm', { guestIdDocument })
      return
    }
  }
  emit('confirm')
}
const warningLabel = (warning: CalendarBookingActionWarning): string => {
  const labels: Record<CalendarBookingActionWarning, string> = {
    room_dirty: 'calendar.bookingDrawer.confirmation.roomDirty',
    room_out_of_service: 'calendar.bookingDrawer.confirmation.roomOutOfService',
    outstanding_balance: 'calendar.bookingDrawer.confirmation.outstandingBalance',
    early_checkout: 'calendar.bookingDrawer.confirmation.earlyCheckout',
  }

  return t(labels[warning], {
    room: props.roomName,
    amount: formatPrice(props.capability.balance_due_cents / 100, props.currency),
  })
}
</script>

<style lang="scss">
.am-dialog.amst-booking-transition-dialog {
  font-family: Roboto, sans-serif;
  // Registration
  .amst-registration-form {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    // Tablet and up
    @include tablet-and-up {
      grid-template-columns: repeat(2, minmax(0, 1fr));
    }
  }
  // Native actions inherit the dialog typography.
  button {
    font-family: inherit;
  }
  .am-alert__icon {
    height: 22px;
    margin-top: 0;
    align-items: center;
  }
  .am-button-action__type__border {
    padding-inline: 23px;
  }
  // Include the divider in the 72px footer height.
  .el-dialog__footer {
    padding-top: 15px;
  }
}
</style>
