<template>
  <!-- Edit Booking Dialog -->
  <AmDialog
    v-model="dialogVisible"
    class="amst-calendar-form-dialog"
    :title="isReviewing ? t('calendar.changeDialog.title') : t('calendar.bookingEdit.title')"
    :width="isReviewing ? '600' : '720'"
    show-close
    destroy-on-close
    @closed="reset"
  >
    <div class="amst-calendar-booking-edit am-flex am-flex-direction-column am-gap-24">
      <!-- Review -->
      <CalendarChangeReviewContent
        v-if="isReviewing && preview"
        :event-label="props.event.guest_name"
        :context-label="reviewContextLabel"
        :status="props.event.calendar_status"
        :issues="preview.issues"
      >
        <CalendarChangeComparison
          v-for="field in preview.changed_fields"
          :key="field"
          :label="fieldLabel(field)"
          :before="beforeValue(field)"
          :after="afterValue(field)"
        />
        <template v-if="preview.price_change && preview.payment_impact" #pricing>
          <CalendarChangePricing
            :event="props.event"
            :preview="preview"
            :payment-notice="t('calendar.bookingEdit.paymentNotice')"
            rate-explanation=""
          />
        </template>
      </CalendarChangeReviewContent>
      <!-- /Review -->

      <!-- Form -->
      <AmForm v-else class="am-flex am-flex-direction-column am-gap-24" @submit.prevent>
        <div class="amst-calendar-booking-edit__identity am-flex am-flex-direction-column am-gap-2">
          <span class="medium-16">{{ props.event.guest_name }}</span>
          <span class="regular-12 text-secondary">
            {{
              t('calendar.bookingDrawer.bookingMeta', {
                number: props.details.booking_number,
                source: sourceLabel,
              })
            }}
          </span>
        </div>

        <!-- Stay and Pricing -->
        <div class="am-flex am-flex-direction-column am-gap-16">
          <CalendarBookingStayFields
            ref="stayFields"
            v-model:accommodation-id="form.accommodationId"
            v-model:accommodation-type-id="form.accommodationTypeId"
            v-model:adults="form.adults"
            v-model:check-in="form.checkIn"
            v-model:check-out="form.checkOut"
            v-model:children="form.children"
            :accommodation-types="props.accommodationTypes"
            :room-occupancy="roomOccupancy"
            :date-display-format="dateDisplayFormat"
            :editable-fields="props.details.edit_policy.editable_fields"
            :week-start="windowSettings.wordpress.startOfWeek"
          />

          <AmAlert
            v-if="legacyVariableRates"
            full-width
            type="neutral"
            :title="t('calendar.bookingEdit.legacyRatesTitle')"
            :description="t('calendar.bookingEdit.legacyRatesDescription')"
          />

          <CalendarBookingPricingFields
            v-model:nightly-override="form.nightlyOverride"
            v-model:rate-plan-id="form.ratePlanId"
            :adults="form.adults"
            :children="form.children"
            :currency="props.details.currency"
            :editable-fields="props.details.edit_policy.editable_fields"
            :error-code="previewErrorCode"
            :error-message="previewErrorMessage"
            :is-loading-rate-plans="props.isLoadingRatePlans"
            :locale="props.locale"
            :rate-plan-required="false"
            :rate-plans="props.ratePlans"
            :result="priceSummary"
            :coupon="priceCoupon"
            show-flat-override-option
            :summary-state="priceSummaryState"
            :timezone="props.timezone"
            :violations="[]"
            @retry="schedulePreview"
          />
        </div>
        <!-- /Stay and Pricing -->

        <!-- Tentative Hold -->
        <AmFormItem
          v-if="props.details.status === 'tentative'"
          :label="t('calendar.bookingForm.holdExpires')"
          :tooltip="t('calendar.bookingForm.holdExpiresTooltip')"
          :error="holdValid ? '' : t('calendar.bookingForm.validation.holdExpires')"
        >
          <AmDatePicker
            v-model="form.holdExpiresAtDate"
            :disabled-date="(date: Date) => disabledHoldDate(date, form.checkIn, props.timezone)"
            :disabled="!isEditable('hold_expires_at')"
            type="date"
            value-format="YYYY-MM-DD"
            :format="dateDisplayFormat"
            :week-start="windowSettings.wordpress.startOfWeek"
            clearable
          />
        </AmFormItem>
        <!-- /Tentative Hold -->

        <CalendarBookingNotesFields
          v-model:admin-notes="form.adminNotes"
          v-model:special-requests="form.specialRequests"
          :admin-notes-editable="isEditable('admin_notes')"
          :special-requests-editable="isEditable('special_requests')"
        />
      </AmForm>
      <!-- /Form -->
      <span v-if="props.serverError" class="amst-calendar-booking-edit__error regular-14">
        {{ props.serverError }}
      </span>
    </div>

    <template #footer>
      <AmButtonAction
        priority="secondary"
        :type="isReviewing ? 'border' : 'fill'"
        :disabled="props.isSaving"
        @click="handleSecondaryAction"
      >
        {{ isReviewing ? t('calendar.bookingEdit.back') : t('common.cancel') }}
      </AmButtonAction>
      <AmButtonAction
        :loading="props.isSaving || props.isPreviewing"
        :disabled="!canSave"
        @click="handlePrimaryAction"
      >
        {{ primaryActionLabel }}
      </AmButtonAction>
    </template>
  </AmDialog>
  <!-- /Edit Booking Dialog -->
</template>

<script setup lang="ts">
import { disabledHoldDate, validHoldExpiry } from '@admin/components/booking/bookingHoldExpiry'
import type {
  CalendarAccommodationType,
  CalendarBookingDrawerDetail,
  CalendarBookingEditableField,
  CalendarBookingEditPreview,
  CalendarBookingEditTarget,
  CalendarBookingEvent,
  CalendarRatePlanOption,
} from '@ameliastay/shared'
import { useDebounceFn } from '@vueuse/core'
import { DateTime } from 'luxon'
import { formatCalendarChangeAmount } from '../calendarChangePricing'
import {
  bookingEditTargetFromDetail,
  bookingEditPriceCoupon,
  bookingEditPriceSummary,
  hasLegacyVariableManualRates,
  isBookingEditTargetDirty,
  uniformBookingNightlyOverride,
} from '../calendarBookingEdit'

interface EditForm {
  accommodationId: number
  accommodationTypeId: number
  adminNotes: string
  adults: number
  checkIn: string
  checkOut: string
  children: number
  holdExpiresAtDate: string
  nightlyOverride: number | null
  ratePlanId: number
  specialRequests: string
}

const props = defineProps<{
  accommodationTypes: CalendarAccommodationType[]
  details: CalendarBookingDrawerDetail
  event: CalendarBookingEvent
  isLoadingRatePlans: boolean
  isPreviewing: boolean
  isSaving: boolean
  locale: string
  modelValue: boolean
  ratePlans: CalendarRatePlanOption[]
  serverError: string
  timezone: string
}>()

const emit = defineEmits<{
  preview: [target: CalendarBookingEditTarget]
  save: [target: CalendarBookingEditTarget, versionToken: string]
  'update:modelValue': [value: boolean]
}>()

const { t } = useI18n()
const { formatPrice } = utilPrice()
const { convertPhpToDayJsDateFormat } = utilDateFormatter()
const { windowSettings } = storeToRefs(useWindowSettingsStore())

const form = reactive<EditForm>({
  accommodationId: 0,
  accommodationTypeId: 0,
  adminNotes: '',
  adults: 1,
  checkIn: '',
  checkOut: '',
  children: 0,
  holdExpiresAtDate: '',
  nightlyOverride: null,
  ratePlanId: 0,
  specialRequests: '',
})
const roomOccupancy = useCalendarRoomOccupancy(() =>
  props.modelValue
    ? {
        propertyId: props.details.property_id,
        bookingId: props.details.id,
        checkIn: form.checkIn,
        checkOut: form.checkOut,
      }
    : null,
)
const initialTarget = shallowRef<CalendarBookingEditTarget | null>(null)
const preview = shallowRef<CalendarBookingEditPreview | null>(null)
const isReviewing = shallowRef(false)
const stayFields = shallowRef<{ focusRoom: () => void } | null>(null)

const dialogVisible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})
const selectedType = computed(() =>
  props.accommodationTypes.find((type) => type.id === form.accommodationTypeId),
)
const sourceLabel = computed(() => {
  const labels = {
    online: 'calendar.preview.sources.direct',
    manual: 'calendar.preview.sources.manual',
    phone: 'calendar.preview.sources.phone',
    ical: 'calendar.preview.sources.ical',
  } as const

  return t(labels[props.details.source])
})
const dateDisplayFormat = computed(() =>
  convertPhpToDayJsDateFormat(windowSettings.value.wordpress.dateFormat),
)
const legacyVariableRates = computed(() => hasLegacyVariableManualRates(props.details))
const target = computed<CalendarBookingEditTarget>(() => ({
  accommodation_type_id: form.accommodationTypeId,
  accommodation_id: form.accommodationId > 0 ? form.accommodationId : null,
  check_in: form.checkIn,
  check_out: form.checkOut,
  adults: form.adults,
  children: form.children,
  rate_plan_id: form.ratePlanId > 0 ? form.ratePlanId : null,
  nightly_rate_override_cents:
    form.nightlyOverride !== null && form.nightlyOverride > 0
      ? Math.round(form.nightlyOverride * 100)
      : null,
  hold_expires_at: holdExpiryTarget.value,
  special_requests: form.specialRequests.trim() || null,
  admin_notes: form.adminNotes.trim() || null,
}))
const holdExpiryTarget = computed(() => {
  const initialDate = props.details.hold_expires_at
    ? DateTime.fromISO(props.details.hold_expires_at, { zone: 'utc' })
        .setZone(props.timezone)
        .toISODate()
    : null
  if (!form.holdExpiresAtDate) {
    return null
  }
  if (form.holdExpiresAtDate === initialDate) {
    return props.details.hold_expires_at
  }

  return DateTime.fromISO(form.holdExpiresAtDate, { zone: props.timezone })
    .endOf('day')
    .toUTC()
    .toFormat("yyyy-MM-dd'T'HH:mm:ss'Z'")
})
const isDirty = computed(() =>
  initialTarget.value ? isBookingEditTargetDirty(target.value, initialTarget.value) : false,
)
const holdValid = computed(() => {
  if (props.details.status !== 'tentative') return true
  const initial = initialTarget.value
  if (
    initial &&
    target.value.hold_expires_at === initial.hold_expires_at &&
    form.checkIn === initial.check_in &&
    form.checkOut === initial.check_out
  )
    return true
  return validHoldExpiry(form.holdExpiresAtDate, form.checkIn, props.timezone)
})
const targetValid = computed(() => {
  const start = DateTime.fromISO(form.checkIn, { zone: props.timezone })
  const end = DateTime.fromISO(form.checkOut, { zone: props.timezone })
  const type = selectedType.value
  const pricingValid =
    !requiresRepricing.value ||
    form.ratePlanId > 0 !== Boolean(form.nightlyOverride && form.nightlyOverride > 0)

  return Boolean(
    type &&
    start.isValid &&
    end.isValid &&
    end > start &&
    form.adults >= 1 &&
    form.adults <= type.max_adults &&
    form.children >= 0 &&
    form.children <= type.max_children &&
    form.adults + form.children <= type.max_occupancy &&
    pricingValid &&
    holdValid.value,
  )
})
const requiresRepricing = computed(() => {
  const initial = initialTarget.value
  if (!initial) {
    return false
  }
  return (
    target.value.check_in !== initial.check_in ||
    target.value.check_out !== initial.check_out ||
    target.value.accommodation_type_id !== initial.accommodation_type_id ||
    target.value.rate_plan_id !== initial.rate_plan_id ||
    target.value.nightly_rate_override_cents !== initial.nightly_rate_override_cents
  )
})
const canSave = computed(
  () =>
    isDirty.value &&
    targetValid.value &&
    preview.value?.outcome !== 'invalid' &&
    Boolean(preview.value?.version_token) &&
    !props.isSaving &&
    !props.isPreviewing,
)
const primaryActionLabel = computed(() =>
  isReviewing.value
    ? t('calendar.bookingEdit.save')
    : preview.value?.outcome === 'confirmation_required'
      ? t('calendar.bookingEdit.reviewChanges')
      : t('calendar.bookingEdit.save'),
)
const priceSummaryState = computed<'incomplete' | 'loading' | 'ready' | 'error'>(() => {
  if (props.isPreviewing) {
    return 'loading'
  }
  if (preview.value?.outcome === 'invalid') {
    return 'error'
  }
  return preview.value?.price_change ? 'ready' : 'incomplete'
})
const previewErrorCode = computed(() => preview.value?.issues[0]?.code ?? '')
const previewErrorMessage = computed(() => preview.value?.issues[0]?.message ?? '')
const priceSummary = computed(() => bookingEditPriceSummary(preview.value))
const priceCoupon = computed(() => bookingEditPriceCoupon(preview.value, props.details))
const reviewContextLabel = computed(() =>
  [
    t('calendar.changeDialog.bookingReference', {
      reference: props.details.booking_number.startsWith('#')
        ? props.details.booking_number
        : `#${props.details.booking_number}`,
    }),
    initialTarget.value?.accommodation_id
      ? t('calendar.changeDialog.roomName', {
          room: valueForField(initialTarget.value, 'accommodation_id'),
        })
      : t('calendar.changeDialog.unassigned'),
    initialTarget.value ? valueForField(initialTarget.value, 'accommodation_type_id') : '',
  ]
    .filter(Boolean)
    .join(' · '),
)

const schedulePreview = useDebounceFn(() => {
  if (props.modelValue && targetValid.value) {
    emit('preview', target.value)
  }
}, 300)

const setPreview = (value: CalendarBookingEditPreview | null) => {
  preview.value = value
  if (value === null) isReviewing.value = false
}

const initialize = () => {
  const snapshot = bookingEditTargetFromDetail(props.details)
  initialTarget.value = { ...snapshot }
  form.accommodationTypeId = snapshot.accommodation_type_id
  form.accommodationId = snapshot.accommodation_id ?? 0
  form.checkIn = snapshot.check_in
  form.checkOut = snapshot.check_out
  form.adults = snapshot.adults
  form.children = snapshot.children
  form.ratePlanId = snapshot.rate_plan_id ?? 0
  form.nightlyOverride = uniformBookingNightlyOverride(props.details)
    ? (uniformBookingNightlyOverride(props.details) ?? 0) / 100
    : null
  form.holdExpiresAtDate = snapshot.hold_expires_at
    ? (DateTime.fromISO(snapshot.hold_expires_at, { zone: 'utc' })
        .setZone(props.timezone)
        .toISODate() ?? '')
    : ''
  form.specialRequests = snapshot.special_requests ?? ''
  form.adminNotes = snapshot.admin_notes ?? ''
  preview.value = null
  isReviewing.value = false
}

const reset = () => {
  initialTarget.value = null
  preview.value = null
  isReviewing.value = false
}

watch(
  () => props.modelValue,
  (open) => {
    if (open) {
      initialize()
      schedulePreview()
    }
  },
  { immediate: true },
)

watch(
  target,
  () => {
    if (!props.modelValue) {
      return
    }
    isReviewing.value = false
    preview.value = null
    schedulePreview()
  },
  { deep: true },
)

const isEditable = (field: CalendarBookingEditableField) =>
  props.details.edit_policy.editable_fields.includes(field)

const handleSecondaryAction = () => {
  if (isReviewing.value) {
    isReviewing.value = false
    return
  }
  dialogVisible.value = false
}

const handlePrimaryAction = () => {
  const currentPreview = preview.value
  if (!currentPreview?.version_token) {
    return
  }
  if (currentPreview.outcome === 'confirmation_required' && !isReviewing.value) {
    isReviewing.value = true
    return
  }
  emit('save', target.value, currentPreview.version_token)
}

const formatMoney = (cents: number) =>
  formatCalendarChangeAmount(cents, props.details.currency, formatPrice)

const fieldLabel = (field: CalendarBookingEditableField) =>
  t(`calendar.bookingEdit.fields.${field}`)

const valueForField = (value: CalendarBookingEditTarget, field: CalendarBookingEditableField) => {
  const raw = value[field]
  if (
    (field === 'check_in' || field === 'check_out' || field === 'hold_expires_at') &&
    typeof raw === 'string'
  ) {
    const date = DateTime.fromISO(raw, {
      zone: field === 'hold_expires_at' ? 'utc' : props.timezone,
    })
      .setZone(props.timezone)
      .setLocale(props.locale)
    return date.isValid ? date.toLocaleString(DateTime.DATE_MED) : raw
  }
  if (field === 'nightly_rate_override_cents' && typeof raw === 'number') {
    return formatMoney(raw)
  }
  if (field === 'rate_plan_id' && typeof raw === 'number') {
    return props.ratePlans.find((plan) => plan.id === raw)?.name ?? String(raw)
  }
  if (field === 'accommodation_type_id' && typeof raw === 'number') {
    return props.accommodationTypes.find((type) => type.id === raw)?.name ?? String(raw)
  }
  if (field === 'accommodation_id') {
    return raw
      ? (props.accommodationTypes
          .flatMap((type) => type.accommodations)
          .find((room) => room.id === raw)?.accommodation_number ?? String(raw))
      : t('calendar.bookingDrawer.overview.unassigned')
  }
  return raw === null || raw === '' ? t('common.emptyValue') : String(raw)
}

const beforeValue = (field: CalendarBookingEditableField) =>
  initialTarget.value ? valueForField(initialTarget.value, field) : t('common.emptyValue')

const afterValue = (field: CalendarBookingEditableField) => valueForField(target.value, field)

const focusRoom = () => stayFields.value?.focusRoom()
defineExpose({ setPreview, focusRoom })
</script>

<style scoped lang="scss">
.amst-calendar-booking-edit {
  // Error
  &__error {
    color: var(--theme-accent-error-2);
  }
}
</style>
