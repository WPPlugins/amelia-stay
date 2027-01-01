<template>
  <!-- Booking Dialog -->
  <AmDialog
    v-model="dialogVisible"
    class="amst-calendar-form-dialog"
    :title="dialogTitle"
    width="720"
    show-close
    destroy-on-close
    @closed="resetForm"
  >
    <div class="amst-calendar-booking-dialog am-flex am-flex-direction-column am-gap-24">
      <!-- Booking Type -->
      <AmSegmented
        :model-value="props.mode"
        :options="bookingTypeOptions"
        variant="d"
        @update:model-value="updateMode"
      />
      <!-- /Booking Type -->

      <AmForm class="am-flex am-flex-direction-column am-gap-24" @submit.prevent>
        <!-- Stay and Pricing -->
        <div class="am-flex am-flex-direction-column am-gap-16">
          <!-- Calendar Selection -->
          <div
            v-if="isCalendarSelectionEntry"
            class="amst-calendar-booking-dialog__selection am-flex am-flex-direction-column am-gap-4"
          >
            <span v-if="!isEditingRoom" class="medium-14">{{ selectionRoomSummary }}</span>
            <span class="text-secondary regular-14">{{ selectionDateSummary }}</span>
          </div>
          <!-- /Calendar Selection -->

          <CalendarBookingStayFields
            ref="stayFields"
            v-model:accommodation-id="form.accommodationId"
            v-model:accommodation-type-id="form.accommodationTypeId"
            v-model:adults="form.adults"
            v-model:check-in="form.checkIn"
            v-model:check-out="form.checkOut"
            v-model:children="form.children"
            :accommodation-types="props.accommodationTypes"
            :date-display-format="dateDisplayFormat"
            :disabled-check-in-date="disabledCheckInDate"
            :disabled-check-out-date="disabledCheckoutDate"
            :errors="errors"
            :editable-fields="stayEditableFields"
            :show-accommodation="isGlobalCreateEntry || isEditingRoom"
            :show-dates="isGlobalCreateEntry || isEditingStayDates"
            :week-start="windowSettings.wordpress.startOfWeek"
            @accommodation-type-change="handleAccommodationTypeChange"
            @check-in-change="setCheckIn"
            @check-out-change="setCheckOut"
            @occupancy-change="clearOccupancyErrors"
            @occupancy-commit="validateOccupancy"
          />

          <CalendarBookingPricingFields
            v-model:nightly-override="form.nightlyOverride"
            v-model:rate-plan-id="form.ratePlanId"
            :adults="form.adults"
            :can-change-dates="canChangePreviewDates"
            :children="form.children"
            :currency="props.currency"
            :error-code="pricePreview.errorCode.value"
            :error-message="pricePreview.errorMessage.value"
            :is-loading-rate-plans="props.isLoadingRatePlans"
            :is-network-error="isPreviewNetworkError"
            :locale="windowSettings.wordpress.locale.replaceAll('_', '-')"
            :nightly-override-error="errors.nightlyOverride"
            :rate-plan-error="errors.ratePlan"
            :rate-plans="props.ratePlans"
            :result="pricePreview.result.value"
            :summary-state="pricePreview.state.value"
            :timezone="props.timezone"
            :violations="pricePreview.violations.value"
            @change-dates="enableStayDateEditing"
            @nightly-override-change="validateNightlyOverride"
            @rate-plan-change="clearRatePlanError"
            @retry="pricePreview.retry"
          />

          <!-- Out of Service -->
          <AmAlert
            v-if="previewOosWarning"
            type="warning"
            icon-name="info"
            full-width
            :title="t('calendar.bookingForm.outOfServiceImpactTitle')"
            :description="t('calendar.bookingForm.outOfServiceImpactDescription')"
          />
          <!-- /Out of Service -->
        </div>
        <!-- /Stay and Pricing -->

        <!-- Tentative Hold -->
        <div v-if="props.mode === 'tentative'" class="am-flex am-flex-direction-column am-gap-16">
          <AmAlert
            type="neutral"
            icon-name="info"
            full-width
            :title="t('calendar.bookingForm.tentativeImpactTitle')"
            :description="t('calendar.bookingForm.tentativeImpactDescription')"
          />

          <AmFormItem
            :label="t('calendar.bookingForm.holdExpires')"
            :tooltip="t('calendar.bookingForm.holdExpiresTooltip')"
            :error="errors.holdExpiresAt"
          >
            <AmDatePicker
              :model-value="form.holdExpiresAt"
              type="date"
              value-format="YYYY-MM-DD"
              :format="holdExpiryDisplayFormat"
              clearable
              :week-start="windowSettings.wordpress.startOfWeek"
              :disabled-date="disabledHoldExpiryDate"
              @update:model-value="setHoldExpiry"
            />
          </AmFormItem>
        </div>
        <!-- /Tentative Hold -->

        <!-- Guest -->
        <BookingGuestFields
          v-model:guest="form.guest"
          v-model:first-name="form.firstName"
          v-model:last-name="form.lastName"
          v-model:email="form.email"
          v-model:phone="form.phone"
          :autofocus="isCalendarSelectionEntry"
          :errors="errors"
          :property-id="props.propertyId"
          :visible="dialogVisible"
          @clear-error="clearGuestError"
          @phone-update="handlePhoneUpdate"
          @resolution="guestResolution = $event"
        />
        <!-- /Guest -->

        <!-- Booking Details -->
        <div class="am-flex am-flex-direction-column am-gap-16">
          <div class="amst-calendar-booking-dialog__grid">
            <AmFormItem :label="t('calendar.bookingForm.source')">
              <AmSelect v-model="form.source">
                <AmOption value="manual" :label="t('calendar.bookingForm.sources.manual')" />
                <AmOption value="phone" :label="t('calendar.bookingForm.sources.phone')" />
              </AmSelect>
            </AmFormItem>
            <AmFormItem
              :label="t('calendar.bookingForm.payment')"
              :show-info="Boolean(bankTransferHint)"
              :info-text="bankTransferHint"
            >
              <AmSelect v-model="form.paymentMethod">
                <AmOption value="unpaid" :label="t('calendar.bookingForm.payments.unpaid')" />
                <AmOption
                  value="bank_transfer"
                  :label="t('calendar.bookingForm.payments.bankTransfer')"
                />
              </AmSelect>
            </AmFormItem>
          </div>

          <CalendarBookingNotesFields
            v-model:admin-notes="form.adminNotes"
            v-model:special-requests="form.specialRequests"
          />
        </div>
        <!-- /Booking Details -->

        <!-- Submission Error -->
        <AmAlert v-if="props.serverError" type="error" full-width :title="props.serverError" />
        <!-- /Submission Error -->
      </AmForm>
    </div>

    <template #footer>
      <AmButtonAction
        native-type="button"
        priority="secondary"
        type="border"
        :disabled="props.isSaving"
        @click="dialogVisible = false"
      >
        {{ t('common.cancel') }}
      </AmButtonAction>
      <AmButtonAction
        native-type="button"
        :loading="props.isSaving"
        :disabled="!canSubmit"
        @click="submitForm"
      >
        {{ dialogAction }}
      </AmButtonAction>
    </template>
  </AmDialog>
  <!-- /Booking Dialog -->
  <!-- External Block -->
  <BookingExternalBlockDialog
    v-model="externalBlock.isOpen.value"
    :room-number="externalBlock.roomNumber.value"
    :blocks="externalBlock.blocks.value"
    :change-room="true"
    @close="externalBlock.close"
    @change-room="changeBlockedRoom"
  />
  <!-- /External Block -->
</template>

<script setup lang="ts">
import BookingExternalBlockDialog from './BookingExternalBlockDialog.vue'
import { EXTERNAL_BLOCK_CODE } from './bookingExternalBlock'
import { useExternalBlockDialog } from '@admin/composables/useExternalBlockDialog'
import type { ICalExternalBlock } from '@ameliastay/shared'
import { disabledHoldDate, validHoldExpiry } from './bookingHoldExpiry'
import type {
  CalendarAccommodationType,
  CalendarBookingCreatePayload,
  CalendarBookingEditableField,
  CalendarBookingPricePreviewRequest,
  CalendarRatePlanOption,
  GuestQuickLookupItem,
} from '@ameliastay/shared'
import { calendarBookingEmailSchema } from '@ameliastay/shared'
import { useCalendarBookingPricePreview } from '@admin/composables/useCalendarBookingPricePreview'
import CalendarBookingStayFields from '@admin/views/calendar/_components/CalendarBookingStayFields.vue'
import CalendarBookingPricingFields from '@admin/views/calendar/_components/CalendarBookingPricingFields.vue'
import CalendarBookingNotesFields from '@admin/views/calendar/_components/CalendarBookingNotesFields.vue'
import BookingGuestFields from '@admin/components/booking/BookingGuestFields.vue'
import { DateTime } from 'luxon'

type BookingMode = 'confirmed' | 'tentative'
type BookingEntry = 'calendar_selection' | 'global_create'
interface BookingDateSelection {
  accommodationId: number
  accommodationNumber: string
  accommodationTypeId: number
  accommodationTypeName: string
  endDate: string
  startDate: string
}

const DATE_RECOVERABLE_PREVIEW_CODES = new Set([
  EXTERNAL_BLOCK_CODE,
  'ameliastay_booking_accommodation_out_of_order',
  'ameliastay_booking_assignment_conflict',
  'ameliastay_booking_buffer_night_conflict',
  'ameliastay_booking_inventory_unavailable',
  'ameliastay_booking_invalid_dates',
  'ameliastay_booking_max_nights_exceeded',
  'ameliastay_booking_missing_rates',
  'ameliastay_booking_past_check_in',
  'ameliastay_booking_range_too_large',
  'ameliastay_booking_unavailable',
  'ameliastay_restriction_cta',
  'ameliastay_restriction_ctd',
  'ameliastay_restriction_max_los',
  'ameliastay_restriction_min_advance',
  'ameliastay_restriction_min_los',
  'ameliastay_restriction_stop_sell',
])

interface BookingForm {
  accommodationId: number
  accommodationTypeId: number | null
  adminNotes: string
  adults: number
  checkIn: string
  checkOut: string
  children: number
  email: string
  firstName: string
  guest: GuestQuickLookupItem | null
  holdExpiresAt: string
  lastName: string
  nightlyOverride: number | null
  phone: string
  ratePlanId: number | null
  paymentMethod: 'unpaid' | 'bank_transfer'
  source: 'manual' | 'phone'
  specialRequests: string
}

const props = defineProps<{
  accommodationTypes: CalendarAccommodationType[]
  currency: string
  defaultStartDate: string
  entry: BookingEntry
  isLoadingRatePlans: boolean
  isSaving: boolean
  mode: BookingMode
  modelValue: boolean
  propertyId: number
  ratePlans: CalendarRatePlanOption[]
  selection: BookingDateSelection | null
  externalBlocks?: ICalExternalBlock[] | null
  serverError: string
  timezone: string
}>()

const emit = defineEmits<{
  save: [payload: CalendarBookingCreatePayload]
  'update:mode': [value: BookingMode]
  'update:modelValue': [value: boolean]
}>()

const { t } = useI18n()
const { convertPhpToDayJsDateFormat, formatDate } = utilDateFormatter()
const { formatPrice } = utilPrice()
const { windowSettings } = storeToRefs(useWindowSettingsStore())

const form = reactive<BookingForm>({
  accommodationId: 0,
  accommodationTypeId: null,
  adminNotes: '',
  adults: 1,
  checkIn: '',
  checkOut: '',
  children: 0,
  email: '',
  firstName: '',
  guest: null,
  holdExpiresAt: '',
  lastName: '',
  nightlyOverride: null,
  phone: '',
  ratePlanId: null,
  paymentMethod: 'unpaid',
  source: 'manual',
  specialRequests: '',
})
const guestResolution = shallowRef<import('./BookingGuestFields.vue').BookingGuestResolution>({
  ready: false,
  matchId: 0,
  action: null,
})
const isPhoneValid = shallowRef(true)
const isEditingStayDates = shallowRef(false)
const isEditingRoom = shallowRef(false)
const stayFields = shallowRef<{ focusRoom: () => void } | null>(null)
const externalBlock = useExternalBlockDialog()
const selectedRoomNumber = computed(
  () =>
    props.accommodationTypes
      .flatMap((type) => type.accommodations)
      .find((room) => room.id === form.accommodationId)?.accommodation_number ??
    props.selection?.accommodationNumber ??
    '',
)
const errors = reactive({
  accommodationType: '',
  adults: '',
  checkIn: '',
  checkOut: '',
  children: '',
  contact: '',
  email: '',
  firstName: '',
  holdExpiresAt: '',
  lastName: '',
  nightlyOverride: '',
  phone: '',
  ratePlan: '',
})

const dialogVisible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

const isCalendarSelectionEntry = computed(() => props.entry === 'calendar_selection')
const isGlobalCreateEntry = computed(() => props.entry === 'global_create')
const stayEditableFields = computed<CalendarBookingEditableField[] | null>(() =>
  isCalendarSelectionEntry.value && isEditingRoom.value
    ? ['accommodation_id', 'check_in', 'check_out', 'adults', 'children']
    : null,
)
const selectedAccommodationType = computed(() =>
  props.accommodationTypes.find(
    (accommodationType) => accommodationType.id === form.accommodationTypeId,
  ),
)
const dateDisplayFormat = computed(() =>
  convertPhpToDayJsDateFormat(windowSettings.value.wordpress.dateFormat),
)
const holdExpiryDisplayFormat = dateDisplayFormat
const stayStartDate = computed(() => form.checkIn)
const stayEndDate = computed(() => form.checkOut)
const nights = computed(() => {
  const start = DateTime.fromISO(stayStartDate.value, { zone: props.timezone })
  const end = DateTime.fromISO(stayEndDate.value, { zone: props.timezone })

  return start.isValid && end.isValid && end > start ? Math.round(end.diff(start, 'days').days) : 0
})
const selectionRoomSummary = computed(() =>
  t('calendar.bookingForm.selectionRoom', {
    room: props.selection?.accommodationNumber ?? '',
    type: props.selection?.accommodationTypeName ?? '',
  }),
)
const selectionDateSummary = computed(() => {
  const range = { start: form.checkIn, end: form.checkOut }

  return t('calendar.bookingForm.selectionDates', {
    nights: t('calendar.quickActions.nights', { count: nights.value }),
    range: t('calendar.dateRange', {
      start: formatDate(range.start),
      end: formatDate(range.end),
    }),
  })
})
const dialogTitle = computed(() =>
  props.mode === 'tentative'
    ? t('calendar.bookingForm.tentativeTitle')
    : t('calendar.bookingForm.bookingTitle'),
)
const dialogAction = computed(() =>
  guestResolution.value.action
    ? t(
        `calendar.bookingForm.guestSearch.${props.mode === 'tentative' ? 'hold' : 'create'}${guestResolution.value.action === 'update' ? 'UpdateName' : 'ExistingGuest'}`,
      )
    : props.mode === 'tentative'
      ? t('calendar.bookingForm.createHold')
      : t('calendar.bookingForm.createBooking'),
)
const bookingTypeOptions = computed(() => [
  {
    label: t('calendar.bookingForm.types.confirmed'),
    value: 'confirmed',
  },
  {
    label: t('calendar.bookingForm.types.tentative'),
    value: 'tentative',
  },
])
const previewRequest = computed<CalendarBookingPricePreviewRequest | null>(() => {
  const accommodationTypeId = form.accommodationTypeId
  const checkIn = stayStartDate.value
  const checkOut = stayEndDate.value
  const checkInDate = DateTime.fromISO(checkIn, { zone: props.timezone })
  const checkOutDate = DateTime.fromISO(checkOut, { zone: props.timezone })
  const hasValidStay =
    checkInDate.isValid &&
    checkOutDate.isValid &&
    checkOutDate > checkInDate &&
    checkOutDate.diff(checkInDate, 'days').days <= 90
  const nightlyOverride = form.nightlyOverride ?? 0
  const hasOverride = nightlyOverride > 0

  if (
    !accommodationTypeId ||
    !hasValidStay ||
    nightlyOverride < 0 ||
    form.adults < 1 ||
    form.children < 0 ||
    (!hasOverride && !form.ratePlanId)
  ) {
    return null
  }

  return {
    property_id: props.propertyId,
    accommodation_type_id: accommodationTypeId,
    accommodation_id: form.accommodationId > 0 ? form.accommodationId : null,
    check_in: checkIn,
    check_out: checkOut,
    adults: form.adults,
    children: form.children,
    rate_plan_id: hasOverride ? null : form.ratePlanId,
    nightly_rate_override_cents: hasOverride ? Math.round(nightlyOverride * 100) : null,
  }
})
const pricePreview = useCalendarBookingPricePreview({
  enabled: dialogVisible,
  request: previewRequest,
})
watch([pricePreview.errorCode, pricePreview.externalBlocks], ([code, blocks]) => {
  if (
    dialogVisible.value &&
    pricePreview.state.value === 'error' &&
    code === EXTERNAL_BLOCK_CODE &&
    blocks !== null
  ) {
    externalBlock.open(blocks, selectedRoomNumber.value, { changeRoom: true })
  }
})
watch(
  () => props.externalBlocks,
  (blocks) => {
    if (dialogVisible.value && blocks)
      externalBlock.open(blocks, selectedRoomNumber.value, { changeRoom: true })
  },
)
const previewOosWarning = computed(() =>
  pricePreview.result.value?.warnings.find(
    (warning) => warning.code === 'ameliastay_accommodation_out_of_service',
  ),
)
const isPreviewNetworkError = computed(
  () =>
    pricePreview.state.value === 'error' &&
    (!pricePreview.errorCode.value || pricePreview.errorCode.value === 'ameliastay_internal_error'),
)
const canChangePreviewDates = computed(
  () =>
    isCalendarSelectionEntry.value &&
    pricePreview.state.value === 'error' &&
    DATE_RECOVERABLE_PREVIEW_CODES.has(pricePreview.errorCode.value),
)
const bankTransferHint = computed(() => {
  const preview = pricePreview.result.value
  if (form.paymentMethod !== 'bank_transfer' || !preview) {
    return ''
  }

  return t('calendar.bookingForm.bankTransferHint', {
    amount: formatPrice(preview.total_amount_cents / 100, preview.currency),
  })
})
const canSubmit = computed(
  () =>
    !props.isSaving &&
    guestResolution.value.ready &&
    pricePreview.state.value === 'ready' &&
    Boolean(pricePreview.result.value),
)

const initializeStay = () => {
  if (isCalendarSelectionEntry.value && props.selection) {
    form.accommodationTypeId = props.selection.accommodationTypeId
    form.accommodationId = props.selection.accommodationId
    form.checkIn = props.selection.startDate
    form.checkOut = props.selection.endDate
    return
  }

  form.accommodationTypeId = props.accommodationTypes[0]?.id ?? null
  form.accommodationId = 0
  form.checkIn = props.defaultStartDate
  form.checkOut =
    DateTime.fromISO(props.defaultStartDate, { zone: props.timezone })
      .plus({ days: 1 })
      .toISODate() ?? props.defaultStartDate
}

watch(
  () => props.modelValue,
  (isVisible) => {
    if (isVisible) {
      initializeStay()
    } else externalBlock.close()
  },
  { immediate: true },
)

watch(
  [() => props.modelValue, () => props.ratePlans],
  ([isVisible]) => {
    if (!isVisible || form.ratePlanId !== null) {
      return
    }

    form.ratePlanId = props.ratePlans[0]?.id ?? null
  },
  { immediate: true },
)

watch(
  () => [stayStartDate.value, form.holdExpiresAt, props.mode],
  () => validateHoldExpiry(),
)

watch(
  () => [form.email, form.phone] as const,
  ([email, phone]) => {
    if (email.trim() || phone.trim()) errors.contact = ''
  },
)

const resetForm = () => {
  form.accommodationId = 0
  form.accommodationTypeId = null
  form.adminNotes = ''
  form.adults = 1
  form.checkIn = ''
  form.checkOut = ''
  form.children = 0
  form.email = ''
  form.firstName = ''
  form.guest = null
  form.holdExpiresAt = ''
  form.lastName = ''
  form.nightlyOverride = null
  form.phone = ''
  form.ratePlanId = props.ratePlans[0]?.id ?? null
  form.paymentMethod = 'unpaid'
  form.source = 'manual'
  form.specialRequests = ''
  errors.accommodationType = ''
  errors.email = ''
  errors.adults = ''
  errors.checkIn = ''
  errors.checkOut = ''
  errors.children = ''
  errors.contact = ''
  errors.firstName = ''
  errors.holdExpiresAt = ''
  errors.lastName = ''
  errors.nightlyOverride = ''
  errors.phone = ''
  errors.ratePlan = ''
  isPhoneValid.value = true
  isEditingStayDates.value = false
  isEditingRoom.value = false
  externalBlock.close()
}

const updateMode = (value: string | number) => {
  if (value === 'confirmed' || value === 'tentative') {
    emit('update:mode', value)
  }
}

const handleAccommodationTypeChange = () => {
  errors.accommodationType = ''
  clearOccupancyErrors()
}

const clearRatePlanError = () => {
  errors.ratePlan = ''
}

const changeBlockedRoom = async () => {
  externalBlock.close()
  isEditingRoom.value = true
  form.accommodationId = 0
  await nextTick()
  stayFields.value?.focusRoom()
}
const enableStayDateEditing = () => {
  isEditingStayDates.value = true
}

const setCheckIn = (value: string | number | Date | null) => {
  form.checkIn = typeof value === 'string' ? value : ''
  errors.checkIn = ''

  const checkIn = DateTime.fromISO(form.checkIn, { zone: props.timezone })
  const checkOut = DateTime.fromISO(form.checkOut, { zone: props.timezone })
  if (checkIn.isValid && (!checkOut.isValid || checkOut <= checkIn)) {
    form.checkOut = checkIn.plus({ days: 1 }).toISODate() ?? ''
    errors.checkOut = ''
  }
}

const setCheckOut = (value: string | number | Date | null) => {
  form.checkOut = typeof value === 'string' ? value : ''
  errors.checkOut = ''
}

const dateFromPicker = (date: Date) =>
  DateTime.fromObject(
    {
      year: date.getFullYear(),
      month: date.getMonth() + 1,
      day: date.getDate(),
    },
    { zone: props.timezone },
  ).startOf('day')

const disabledCheckInDate = (date: Date) =>
  dateFromPicker(date) < DateTime.now().setZone(props.timezone).startOf('day')

const disabledCheckoutDate = (date: Date) => {
  const checkIn = DateTime.fromISO(form.checkIn, { zone: props.timezone }).startOf('day')
  const candidate = dateFromPicker(date)

  return checkIn.isValid && (candidate <= checkIn || candidate > checkIn.plus({ days: 90 }))
}

const clearOccupancyErrors = () => {
  errors.adults = ''
  errors.children = ''
}

const validateNightlyOverride = () => {
  const nightlyOverride = form.nightlyOverride
  errors.nightlyOverride =
    nightlyOverride !== null && nightlyOverride <= 0
      ? t('calendar.bookingForm.validation.nightlyOverride')
      : ''
}

const handlePhoneUpdate = (value: { isValid: boolean }) => {
  isPhoneValid.value = value.isValid
  errors.phone = ''
}

const clearGuestError = (field: 'email' | 'firstName' | 'lastName' | 'phone') => {
  errors[field] = ''
}

const disabledHoldExpiryDate = (date: Date) =>
  disabledHoldDate(date, stayStartDate.value, props.timezone)

const setHoldExpiry = (value: string | number | Date | null) => {
  form.holdExpiresAt = typeof value === 'string' ? value : ''
  validateHoldExpiry()
}

const validateOccupancy = () => {
  clearOccupancyErrors()
  const accommodationType = selectedAccommodationType.value
  if (!accommodationType) {
    return
  }

  if (form.adults > accommodationType.max_adults) {
    errors.adults = t('calendar.bookingForm.validation.maxAdults', {
      count: accommodationType.max_adults,
    })
  } else if (form.children > accommodationType.max_children) {
    errors.children = t('calendar.bookingForm.validation.maxChildren', {
      count: accommodationType.max_children,
    })
  } else if (form.adults + form.children > accommodationType.max_occupancy) {
    errors.children = t('calendar.bookingForm.validation.maxOccupancy', {
      count: accommodationType.max_occupancy,
    })
  }
}

const getHoldExpiry = (): string | null => {
  if (props.mode !== 'tentative' || !form.holdExpiresAt) {
    return null
  }

  return (
    DateTime.fromISO(form.holdExpiresAt, { zone: props.timezone })
      .endOf('day')
      .toUTC()
      .toISO({ suppressMilliseconds: true }) ?? null
  )
}

const validateHoldExpiry = () => {
  errors.holdExpiresAt = ''
  if (props.mode !== 'tentative' || !form.holdExpiresAt) {
    return
  }

  if (!validHoldExpiry(form.holdExpiresAt, stayStartDate.value, props.timezone)) {
    errors.holdExpiresAt = t('calendar.bookingForm.validation.holdExpires')
  }
}

const validateStay = () => {
  errors.accommodationType = selectedAccommodationType.value
    ? ''
    : t('calendar.bookingForm.validation.accommodationType')
  errors.checkIn = ''
  errors.checkOut = ''

  const checkIn = DateTime.fromISO(stayStartDate.value, { zone: props.timezone })
  const checkOut = DateTime.fromISO(stayEndDate.value, { zone: props.timezone })

  if (!checkIn.isValid) {
    errors.checkIn = t('calendar.bookingForm.validation.checkIn')
  } else if (checkIn < DateTime.now().setZone(props.timezone).startOf('day')) {
    errors.checkIn = t('calendar.bookingForm.validation.pastCheckIn')
  }
  if (!checkOut.isValid || (checkIn.isValid && checkOut <= checkIn)) {
    errors.checkOut = t('calendar.bookingForm.validation.checkOut')
  } else if (checkIn.isValid && checkOut.diff(checkIn, 'days').days > 90) {
    errors.checkOut = t('calendar.bookingForm.validation.maxNights', { count: 90 })
  }
}

const submitForm = () => {
  if (!canSubmit.value) {
    return
  }

  form.firstName = form.firstName.trim()
  form.lastName = form.lastName.trim()
  form.email = form.email.trim()
  form.phone = form.phone.trim()

  errors.firstName = form.firstName ? '' : t('calendar.bookingForm.validation.firstName')
  errors.lastName = form.lastName ? '' : t('calendar.bookingForm.validation.lastName')
  errors.email =
    form.email && !calendarBookingEmailSchema.safeParse(form.email).success
      ? t('calendar.bookingForm.validation.email')
      : ''
  errors.phone = form.phone && !isPhoneValid.value ? t('calendar.bookingForm.validation.phone') : ''
  errors.contact = !form.email && !form.phone ? t('calendar.bookingForm.validation.contact') : ''
  const hasNightlyOverride = form.nightlyOverride !== null && form.nightlyOverride > 0
  errors.ratePlan =
    hasNightlyOverride || typeof form.ratePlanId === 'number'
      ? ''
      : t('calendar.bookingForm.validation.ratePlan')
  validateStay()
  validateOccupancy()
  validateNightlyOverride()
  validateHoldExpiry()

  if (
    errors.adults ||
    errors.accommodationType ||
    errors.children ||
    errors.contact ||
    errors.checkIn ||
    errors.checkOut ||
    errors.firstName ||
    errors.lastName ||
    errors.nightlyOverride ||
    errors.phone ||
    errors.email ||
    errors.holdExpiresAt ||
    errors.ratePlan
  ) {
    return
  }

  const accommodationType = selectedAccommodationType.value
  if (!accommodationType) {
    return
  }

  emit('save', {
    property_id: props.propertyId,
    accommodation_type_id: accommodationType.id,
    accommodation_id: form.accommodationId > 0 ? form.accommodationId : null,
    check_in: stayStartDate.value,
    check_out: stayEndDate.value,
    adults: form.adults,
    children: form.children,
    rate_plan_id: hasNightlyOverride ? null : form.ratePlanId,
    nightly_rate_override_cents:
      form.nightlyOverride !== null && form.nightlyOverride > 0
        ? Math.round(form.nightlyOverride * 100)
        : null,
    source: form.source,
    payment_method: form.paymentMethod,
    special_requests: form.specialRequests.trim() || null,
    admin_notes: form.adminNotes.trim() || null,
    status: props.mode,
    hold_expires_at: getHoldExpiry(),
    guest_id: form.guest?.id ?? null,
    ...(guestResolution.value.matchId !== undefined
      ? { guest_match_id: guestResolution.value.matchId }
      : {}),
    guest: {
      first_name: form.firstName,
      last_name: form.lastName,
      ...(form.email ? { email: form.email } : {}),
      ...(form.phone ? { phone: form.phone } : {}),
    },
  })
}
</script>

<style scoped lang="scss">
.amst-calendar-booking-dialog {
  &__selection {
    padding: 10px 16px;
    box-shadow: inset 0 0 0 1px var(--theme-divider);
    border-radius: 8px;
    color: var(--map-base-yankees-text-0);
  }

  &__grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
  }

  :deep(.am-alert__content) {
    flex: 1 1 0;
  }

  :deep(.am-alert__desc) {
    white-space: normal;
  }
}
</style>
