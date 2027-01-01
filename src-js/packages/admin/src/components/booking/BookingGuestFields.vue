<template>
  <!-- Guest -->
  <div ref="root" class="amst-booking-guest am-flex am-flex-direction-column am-gap-16">
    <!-- Guest Search -->
    <div class="am-flex am-flex-direction-column am-gap-8">
      <AmFormItem
        :label="
          guest || query
            ? t('calendar.bookingForm.guestSearch.label')
            : t('calendar.bookingForm.guestSearch.placeholder')
        "
      >
        <AmSelect
          :model-value="guest?.id ?? null"
          class="amst-booking-guest__search"
          popper-class="amst-booking-guest__popper"
          filterable
          remote
          clearable
          :remote-method="search"
          :loading="isSearching"
          :loading-text="t('calendar.bookingForm.guestSearch.loading')"
          @update:model-value="handleSearchSelect"
          @clear="unlinkGuest"
          @visible-change="handleDropdownToggle"
        >
          <!-- Search Icon -->
          <template #prefix>
            <AmIcon name="search" size="l" color="var(--map-base-danube-symbol-2)" />
          </template>
          <!-- /Search Icon -->

          <!-- Results Status -->
          <template v-if="resultsStatus" #header>
            <span class="amst-booking-guest__status regular-14">{{ resultsStatus }}</span>
          </template>
          <!-- /Results Status -->

          <!-- Results -->
          <AmOption
            v-for="option in options"
            :key="option.id"
            :value="option.id"
            :label="guestFullName(option)"
          >
            <div class="amst-booking-guest__option am-flex am-align-items-center am-gap-12">
              <div class="amst-booking-guest__option-info am-flex am-flex-direction-column">
                <span class="medium-14 am-text-cut">{{ guestFullName(option) }}</span>
                <span class="amst-booking-guest__muted regular-12 am-text-cut">
                  {{ guestContact(option) }}
                </span>
              </div>
              <AmBadge :color="option.total_stays > 0 ? 'leaf' : undefined" size="s">
                {{ staysLabel(option) }}
              </AmBadge>
            </div>
          </AmOption>
          <!-- /Results -->

          <!-- Add New Guest -->
          <AmOption
            v-if="canAddNewGuest"
            :value="`${ADD_NEW_GUEST_PREFIX}${query}`"
            :label="addNewGuestLabel"
            class="amst-booking-guest__add"
          >
            <div class="am-flex am-align-items-center am-gap-12">
              <AmIcon name="plus" color="var(--map-base-danube-symbol-2)" />
              <span class="amst-booking-guest__add-label medium-14 am-text-cut">
                {{ addNewGuestLabel }}
              </span>
            </div>
          </AmOption>
          <!-- /Add New Guest -->

          <!-- Search Hint -->
          <template #empty>
            <span class="amst-booking-guest__status regular-14">
              {{
                isSearching
                  ? t('calendar.bookingForm.guestSearch.loading')
                  : t('calendar.bookingForm.guestSearch.minCharacters')
              }}
            </span>
          </template>
          <!-- /Search Hint -->
        </AmSelect>
      </AmFormItem>

      <!-- Linked Guest -->
      <div
        v-if="guest"
        class="amst-booking-guest__linked am-flex am-align-items-center am-gap-6 regular-12"
      >
        <AmIcon name="check-circle" size="l" color="var(--map-status-success-symbol-0)" />
        <span class="amst-booking-guest__linked-status medium-12">
          {{ t('calendar.bookingForm.guestSearch.existingGuest') }}
        </span>
        <span class="amst-booking-guest__muted">
          ·
          {{
            t('calendar.bookingForm.guestSearch.linkedDetails', {
              stays: staysLabel(guest),
              id: guest.id,
            })
          }}
        </span>
        <button type="button" class="amst-booking-guest__unlink medium-12" @click="unlinkGuest">
          {{ t('calendar.bookingForm.guestSearch.unlink') }}
        </button>
      </div>
      <!-- /Linked Guest -->
    </div>
    <!-- /Guest Search -->

    <!-- Guest Name -->
    <div class="amst-booking-guest__grid">
      <AmFormItem
        :label="t('calendar.bookingForm.firstName')"
        :error="props.errors.firstName"
        required
      >
        <AmInput v-model="firstName" @update:model-value="emit('clearError', 'firstName')" />
      </AmFormItem>
      <AmFormItem
        :label="t('calendar.bookingForm.lastName')"
        :error="props.errors.lastName"
        required
      >
        <AmInput v-model="lastName" @update:model-value="emit('clearError', 'lastName')" />
      </AmFormItem>
    </div>
    <!-- /Guest Name -->

    <!-- Guest Contact -->
    <div class="amst-booking-guest__grid">
      <AmFormItem
        :label="t('calendar.bookingForm.email')"
        :error="props.errors.email || props.errors.contact"
      >
        <AmInput v-model="email" @update:model-value="emit('clearError', 'email')" />
      </AmFormItem>
      <AmFormItem
        :label="t('calendar.bookingForm.phone')"
        :error="props.errors.phone || props.errors.contact"
      >
        <AmPhoneInput
          :key="phoneInputKey"
          :model-value="phone"
          default-country="US"
          :auto-default-country="false"
          @update:model-value="phone = $event ?? ''"
          @update="emit('phoneUpdate', $event)"
        />
      </AmFormItem>
    </div>
    <!-- /Guest Contact -->

    <!-- Profile Update Hint -->
    <span v-if="showProfileUpdateHint" class="amst-booking-guest__muted regular-12">
      {{
        t('calendar.bookingForm.guestSearch.profileUpdateHint', { name: guest?.first_name ?? '' })
      }}
    </span>
    <!-- /Profile Update Hint -->
  </div>
  <!-- /Guest -->

  <!-- Name Changed -->
  <AmAlert
    v-if="hasNameChanged"
    type="warning"
    full-width
    :title="t('calendar.bookingForm.guestSearch.nameChangedTitle')"
    :description="
      t('calendar.bookingForm.guestSearch.nameChangedMessage', {
        name: guest ? guestFullName(guest) : '',
        enteredName: enteredName,
      })
    "
    :action="keepExistingName"
    :action-text="t('calendar.bookingForm.guestSearch.keepExistingName')"
  />
  <!-- /Name Changed -->

  <!-- Contact Match -->
  <AmAlert
    v-if="contactMatch"
    type="info"
    full-width
    :title="contactMatchTitle"
    :description="contactMatchDescription"
    :action="
      contactMatch.by === 'phone'
        ? linkMatchedGuest
        : hasEmailNameConflict
          ? updateMatchedGuestName
          : undefined
    "
    :action-text="
      contactMatch.by === 'phone'
        ? t('calendar.bookingForm.guestSearch.useGuest')
        : hasEmailNameConflict
          ? t('calendar.bookingForm.guestSearch.updateGuestName')
          : undefined
    "
  />
  <!-- /Contact Match -->
  <!-- Contact Lookup -->
  <span v-if="isMatching" role="status" class="regular-12">
    {{ t('calendar.bookingForm.guestSearch.checkingEmail') }}
  </span>
  <AmAlert
    v-if="contactMatchFailed"
    type="error"
    full-width
    :title="t('calendar.bookingForm.guestSearch.contactCheckFailed')"
    :action="retryContactMatch"
    :action-text="t('calendar.bookingForm.guestSearch.retryContactCheck')"
  />
  <!-- /Contact Lookup -->
</template>

<script setup lang="ts">
import { AmSelect } from '@admin/components/form/slottedDsComponents'
import type { GuestQuickLookupItem } from '@ameliastay/shared'
import { formatGuestPhone, isValidGuestPhone } from '@ameliastay/shared'
import {
  GUEST_SEARCH_MIN_CHARACTERS,
  draftFromQuery,
  guestFullName,
  isSameEmail,
  isSamePhone,
  useBookingGuestLookup,
} from '@admin/composables/useBookingGuestLookup'

export interface BookingGuestResolution {
  ready: boolean
  matchId: number | undefined
  action: 'existing' | 'update' | null
}

type GuestField = 'email' | 'firstName' | 'lastName' | 'phone'

const ADD_NEW_GUEST_PREFIX = 'add-new-guest:'

const props = defineProps<{
  autofocus: boolean
  errors: Record<GuestField | 'contact', string>
  propertyId: number
  visible: boolean
}>()

const emit = defineEmits<{
  resolution: [value: BookingGuestResolution]
  clearError: [field: GuestField]
  phoneUpdate: [value: { isValid: boolean }]
}>()

const guest = defineModel<GuestQuickLookupItem | null>('guest', { required: true })
const firstName = defineModel<string>('firstName', { required: true })
const lastName = defineModel<string>('lastName', { required: true })
const email = defineModel<string>('email', { required: true })
const phone = defineModel<string>('phone', { required: true })

const { t } = useI18n()
const { formatDate } = utilDateFormatter()

const root = useTemplateRef<HTMLElement>('root')

// AmPhoneInput reads its value only on mount, so programmatic changes remount it.
const phoneInputKey = shallowRef(0)

const {
  contactMatch,
  contactMatchFailed,
  isMatching,
  retryContactMatch,
  isSearching,
  query,
  reset,
  results,
  search,
  searchFailed,
} = useBookingGuestLookup({
  contact: () => ({ email: email.value, phone: phone.value }),
  contactMatchEnabled: () => props.visible && !guest.value,
  propertyId: () => props.propertyId,
})

const options = computed(() => {
  const linked = guest.value
  if (!linked || results.value.some((result) => result.id === linked.id)) {
    return results.value
  }

  return [linked, ...results.value]
})
const hasQuery = computed(() => query.value.length >= GUEST_SEARCH_MIN_CHARACTERS)
const canAddNewGuest = computed(() => hasQuery.value && !isSearching.value)
const addNewGuestLabel = computed(() =>
  t('calendar.bookingForm.guestSearch.addNew', { query: query.value }),
)
const resultsStatus = computed(() => {
  if (!hasQuery.value || isSearching.value) {
    return ''
  }
  if (searchFailed.value) {
    return t('calendar.bookingForm.guestSearch.searchFailed')
  }

  return results.value.length === 0
    ? t('calendar.bookingForm.guestSearch.noResults', { query: query.value })
    : ''
})
const enteredName = computed(() => `${firstName.value.trim()} ${lastName.value.trim()}`.trim())
const hasEmailNameConflict = computed(
  () =>
    contactMatch.value?.by === 'email' &&
    (firstName.value.trim() !== contactMatch.value.guest.first_name ||
      lastName.value.trim() !== contactMatch.value.guest.last_name),
)
const hasNameChanged = computed(() => {
  const linked = guest.value
  if (!linked) {
    return false
  }

  return firstName.value.trim() !== linked.first_name || lastName.value.trim() !== linked.last_name
})
const showProfileUpdateHint = computed(() => {
  const linked = guest.value
  if (!linked || hasNameChanged.value) {
    return false
  }

  const emailChanged = email.value.trim() !== '' && !isSameEmail(email.value, linked.email)
  const phoneChanged =
    phone.value.trim() !== '' &&
    (linked.phone ?? '') !== phone.value &&
    !isSamePhone(phone.value, linked.phone)

  return emailChanged || phoneChanged
})
const contactMatchTitle = computed(() => {
  const match = contactMatch.value
  if (!match) {
    return ''
  }

  if (hasEmailNameConflict.value) {
    return t('calendar.bookingForm.guestSearch.emailConflictTitle', {
      name: guestFullName(match.guest),
    })
  }
  return t('calendar.bookingForm.guestSearch.matchTitle', {
    name: guestFullName(match.guest),
    stays: staysLabel(match.guest),
  })
})
const contactMatchDescription = computed(() => {
  const match = contactMatch.value
  if (!match) {
    return ''
  }
  if (match.by === 'email') {
    return hasEmailNameConflict.value
      ? t('calendar.bookingForm.guestSearch.emailConflictMessage', {
          name: guestFullName(match.guest),
          enteredName: enteredName.value,
        })
      : t('calendar.bookingForm.guestSearch.emailMatch')
  }

  return [
    t('calendar.bookingForm.guestSearch.phoneMatch'),
    match.guest.email,
    match.guest.last_stay_date
      ? t('calendar.bookingForm.guestSearch.lastStay', {
          date: formatDate(match.guest.last_stay_date),
        })
      : '',
  ]
    .filter(Boolean)
    .join(' · ')
})

watch(
  () => ({
    ready: !isMatching.value && !contactMatchFailed.value,
    matchId: guest.value
      ? undefined
      : contactMatch.value?.by === 'email'
        ? contactMatch.value.guest.id
        : 0,
    action: hasNameChanged.value
      ? ('update' as const)
      : contactMatch.value?.by === 'email'
        ? ('existing' as const)
        : null,
  }),
  (resolution) => emit('resolution', resolution),
  { immediate: true, flush: 'sync' },
)

watch(
  () => props.visible,
  async (isVisible) => {
    if (!isVisible) {
      reset()
      return
    }
    if (props.autofocus) {
      await nextTick()
      root.value?.querySelector<HTMLInputElement>('.amst-booking-guest__search input')?.focus()
    }
  },
  { immediate: true },
)

const staysLabel = (item: GuestQuickLookupItem) =>
  t('calendar.bookingForm.guestSearch.stays', { count: item.total_stays })

const guestContact = (item: GuestQuickLookupItem) =>
  [item.email, item.phone ? formatGuestPhone(item.phone) : ''].filter(Boolean).join(' · ')

const setPhone = (value: string) => {
  phone.value = value
  phoneInputKey.value += 1
  emit('phoneUpdate', { isValid: isValidGuestPhone(value) })
}

const linkGuest = (item: GuestQuickLookupItem) => {
  guest.value = item
  firstName.value = item.first_name
  lastName.value = item.last_name
  email.value = item.email
  setPhone(item.phone ?? '')
  for (const field of ['firstName', 'lastName', 'email', 'phone'] as const) {
    emit('clearError', field)
  }
}

const unlinkGuest = () => {
  guest.value = null
  firstName.value = ''
  lastName.value = ''
  email.value = ''
  setPhone('')
}

const handleSearchSelect = (value: unknown) => {
  if (typeof value === 'string' && value.startsWith(ADD_NEW_GUEST_PREFIX)) {
    const draft = draftFromQuery(value.slice(ADD_NEW_GUEST_PREFIX.length))
    guest.value = null
    firstName.value = draft.firstName
    lastName.value = draft.lastName
    email.value = draft.email
    setPhone(draft.phone)
    return
  }

  const picked = options.value.find((option) => option.id === value)
  if (picked) {
    linkGuest(picked)
  }
}

/** Typed text that was not turned into a guest is dropped when the list closes. */
const handleDropdownToggle = (isOpen: boolean) => {
  if (!isOpen) {
    void search('')
  }
}

const linkMatchedGuest = () => {
  const match = contactMatch.value
  if (match) {
    linkGuest(match.guest)
  }
}

const updateMatchedGuestName = () => {
  if (contactMatch.value?.by !== 'email') return
  // Keep the typed name: selecting this action explicitly opts into a profile update.
  guest.value = contactMatch.value.guest
}

const keepExistingName = () => {
  if (!guest.value) return
  firstName.value = guest.value.first_name
  lastName.value = guest.value.last_name
}
</script>

<style scoped lang="scss">
.amst-booking-guest {
  &__grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
  }

  &__muted {
    color: var(--map-base-yankees-text--1);
  }

  &__add-label {
    color: var(--map-brand-primary-symbol-0);
  }

  &__unlink {
    border: 0;
    padding: 0;
    background: none;
    color: var(--map-brand-primary-symbol-0);
    text-decoration: underline;
    text-underline-offset: 2px;
    cursor: pointer;
  }

  &__linked-status {
    color: var(--map-status-success-symbol-0);
  }

  &__status {
    display: block;
    padding: 6px 12px;
    color: var(--map-base-yankees-text--1);
  }

  :deep(.am-alert__content) {
    flex: 1 1 0;
  }

  :deep(.am-alert__desc) {
    white-space: normal;
  }

  // Phone
  :deep(.vue-tel-input) {
    box-sizing: border-box;
  }
}

// Options
.amst-booking-guest__option {
  width: 100%;
  min-width: 0;

  &-info {
    flex: 1 1 auto;
    min-width: 0;
  }
}
</style>

<style lang="scss">
// Popper (teleported outside the component)
.amst-booking-guest__popper {
  .el-select-dropdown__item {
    height: auto;
    padding-block: 8px;
    line-height: normal;
  }

  .amst-booking-guest__add {
    border-top: 1px solid var(--theme-divider);
  }
}
</style>
