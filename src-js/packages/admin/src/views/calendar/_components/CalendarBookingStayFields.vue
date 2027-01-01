<template>
  <!-- Stay Fields -->
  <div class="amst-calendar-booking-stay-fields am-flex am-flex-direction-column am-gap-16">
    <!-- Accommodation -->
    <div v-if="props.showAccommodation" class="amst-calendar-booking-stay-fields__grid">
      <AmFormItem
        :label="t('calendar.bookingForm.accommodationType')"
        :error="props.errors.accommodationType"
        required
      >
        <AmSelect
          v-model="accommodationTypeId"
          :disabled="!isEditable('accommodation_type_id')"
          filterable
          @update:model-value="handleAccommodationTypeChange"
        >
          <AmOption
            v-for="accommodationType in props.accommodationTypes"
            :key="accommodationType.id"
            :label="accommodationType.name"
            :value="accommodationType.id"
          />
        </AmSelect>
      </AmFormItem>

      <AmFormItem :label="t('calendar.bookingForm.physicalRoom')" force-has-value>
        <AmSelect
          ref="roomSelect"
          v-model="accommodationId"
          :disabled="!isEditable('accommodation_id')"
          filterable
        >
          <AmOption :label="t('calendar.bookingForm.anyAvailableRoom')" :value="0" />
          <AmOption
            v-for="accommodation in availableAccommodations"
            :key="accommodation.id"
            :label="roomLabel(accommodation.id, accommodation.accommodation_number)"
            :disabled="Boolean(props.roomOccupancy[accommodation.id])"
            :value="accommodation.id"
          />
        </AmSelect>
      </AmFormItem>
    </div>
    <!-- /Accommodation -->

    <!-- Dates -->
    <div v-if="props.showDates" class="amst-calendar-booking-stay-fields__grid">
      <AmFormItem :label="t('calendar.bookingForm.checkIn')" :error="props.errors.checkIn" required>
        <AmDatePicker
          :model-value="checkIn"
          :disabled="!isEditable('check_in')"
          type="date"
          value-format="YYYY-MM-DD"
          :format="props.dateDisplayFormat"
          :week-start="props.weekStart"
          :clearable="false"
          :disabled-date="props.disabledCheckInDate"
          @update:model-value="handleCheckInChange"
        />
      </AmFormItem>
      <AmFormItem
        :label="t('calendar.bookingForm.checkOut')"
        :error="props.errors.checkOut"
        required
      >
        <AmDatePicker
          :model-value="checkOut"
          :disabled="!isEditable('check_out')"
          type="date"
          value-format="YYYY-MM-DD"
          :format="props.dateDisplayFormat"
          :week-start="props.weekStart"
          :clearable="false"
          :disabled-date="props.disabledCheckOutDate"
          @update:model-value="handleCheckOutChange"
        />
      </AmFormItem>
    </div>
    <!-- /Dates -->

    <!-- Occupancy -->
    <div class="am-flex am-flex-direction-column am-gap-8">
      <div class="amst-calendar-booking-stay-fields__grid">
        <AmFormItem
          :label="t('calendar.bookingForm.adults')"
          :error="props.errors.adults"
          force-has-value
          required
        >
          <AmInputNumber
            v-model="adults"
            :disabled="!isEditable('adults')"
            :min="1"
            :max="maxAdults"
            :step="1"
            step-strictly
            full-width
            @update:model-value="emit('occupancyChange')"
            @change="emit('occupancyCommit')"
          />
        </AmFormItem>
        <AmFormItem
          :label="t('calendar.bookingForm.children')"
          :error="props.errors.children"
          force-has-value
        >
          <AmInputNumber
            v-model="children"
            :disabled="!isEditable('children')"
            :min="0"
            :max="maxChildren"
            :step="1"
            step-strictly
            full-width
            @update:model-value="emit('occupancyChange')"
            @change="emit('occupancyCommit')"
          />
        </AmFormItem>
      </div>
      <span class="regular-14 text-secondary">{{ capacityHint }}</span>
    </div>
    <!-- /Occupancy -->
  </div>
  <!-- /Stay Fields -->
</template>

<script setup lang="ts">
import type { CalendarRoomOccupancy } from '@admin/composables/useCalendarRoomOccupancy'
import type { CalendarAccommodationType, CalendarBookingEditableField } from '@ameliastay/shared'

type DatePickerValue = string | number | Date | null

const props = withDefaults(
  defineProps<{
    accommodationTypes: CalendarAccommodationType[]
    dateDisplayFormat: string
    disabledCheckInDate?: (date: Date) => boolean
    disabledCheckOutDate?: (date: Date) => boolean
    editableFields?: CalendarBookingEditableField[] | null
    errors?: Partial<
      Record<'accommodationType' | 'adults' | 'checkIn' | 'checkOut' | 'children', string>
    >
    roomOccupancy?: CalendarRoomOccupancy
    showAccommodation?: boolean
    showDates?: boolean
    weekStart: number
  }>(),
  {
    disabledCheckInDate: undefined,
    disabledCheckOutDate: undefined,
    editableFields: null,
    errors: () => ({}),
    roomOccupancy: () => ({}),
    showAccommodation: true,
    showDates: true,
  },
)

const emit = defineEmits<{
  accommodationTypeChange: []
  checkInChange: [value: DatePickerValue]
  checkOutChange: [value: DatePickerValue]
  occupancyChange: []
  occupancyCommit: []
}>()

const accommodationTypeId = defineModel<number | null>('accommodationTypeId', { required: true })
const accommodationId = defineModel<number>('accommodationId', { required: true })
const checkIn = defineModel<string>('checkIn', { required: true })
const checkOut = defineModel<string>('checkOut', { required: true })
const adults = defineModel<number>('adults', { required: true })
const children = defineModel<number>('children', { required: true })
const { t } = useI18n()
const roomSelect = shallowRef<{ focus: () => void } | null>(null)

const roomLabel = (id: number, room: string) => {
  const state = props.roomOccupancy[id]
  if (!state) return room
  return t(`calendar.bookingForm.${state === 'occupied' ? 'occupiedRoom' : 'outOfOrderRoom'}`, {
    room,
  })
}

const selectedAccommodationType = computed(() =>
  props.accommodationTypes.find((type) => type.id === accommodationTypeId.value),
)
const availableAccommodations = computed(
  () => selectedAccommodationType.value?.accommodations ?? [],
)
const maxAdults = computed(() => selectedAccommodationType.value?.max_adults ?? 1)
const maxChildren = computed(() => selectedAccommodationType.value?.max_children ?? 0)
const capacityHint = computed(() =>
  t('calendar.bookingForm.capacityHint', {
    guests: t('calendar.bookingForm.capacityGuests', {
      count: selectedAccommodationType.value?.max_occupancy ?? maxAdults.value + maxChildren.value,
    }),
    adults: t('calendar.bookingForm.capacityAdults', { count: maxAdults.value }),
    children: t('calendar.bookingForm.capacityChildren', { count: maxChildren.value }),
  }),
)

const isEditable = (field: CalendarBookingEditableField) =>
  props.editableFields === null || props.editableFields.includes(field)

const handleAccommodationTypeChange = () => {
  accommodationId.value = 0
  adults.value = Math.min(adults.value, maxAdults.value)
  children.value = Math.min(children.value, maxChildren.value)
  emit('accommodationTypeChange')
}

const handleCheckInChange = (value: DatePickerValue) => {
  checkIn.value = typeof value === 'string' ? value : ''
  emit('checkInChange', value)
}

const handleCheckOutChange = (value: DatePickerValue) => {
  checkOut.value = typeof value === 'string' ? value : ''
  emit('checkOutChange', value)
}
const focusRoom = () => roomSelect.value?.focus()
defineExpose({ focusRoom })
</script>

<style scoped lang="scss">
.amst-calendar-booking-stay-fields {
  &__grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
  }

  // Mobile
  @media (max-width: 640px) {
    &__grid {
      grid-template-columns: 1fr;
    }
  }
}
</style>
