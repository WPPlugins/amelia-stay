<template>
  <section class="amst-calendar-booking-guest am-flex am-flex-direction-column am-gap-12">
    <!-- Header -->
    <div class="am-flex am-align-items-center am-gap-8">
      <AmIcon name="user-square" color="var(--map-base-danube-symbol-2)" />
      <span class="medium-14">{{ t('calendar.bookingDrawer.guest.title') }}</span>
    </div>
    <!-- /Header -->

    <!-- Identity -->
    <div v-if="props.details.guest" class="am-flex am-flex-direction-column am-gap-2">
      <span class="medium-14 am-text-cut">{{ props.details.guest.name }}</span>
      <span v-if="props.details.guest.is_repeat" class="regular-12 text-secondary">
        {{
          t('calendar.bookingDrawer.guest.repeatGuest', {
            count: props.details.guest.total_stays,
          })
        }}
      </span>
      <span v-else class="regular-12 text-secondary">
        {{ t('calendar.bookingDrawer.guest.firstStay') }}
      </span>
    </div>
    <!-- /Identity -->

    <!-- Contacts -->
    <div
      v-if="contactItems.length"
      class="amst-calendar-booking-guest__contacts am-flex am-align-items-center am-gap-8 am-flex-wrap"
    >
      <AmButtonAction
        v-for="contact in contactItems"
        :key="contact.type"
        class="amst-calendar-booking-guest__contact"
        priority="secondary"
        size="xs"
        dir="ltr"
        :title="t('calendar.bookingDrawer.guest.copyContact')"
        @click="copyContact(contact.value, contact.type)"
      >
        <span class="am-text-cut">{{ contact.value }}</span>
      </AmButtonAction>
    </div>
    <span v-else class="regular-14 text-secondary">
      {{ t('calendar.bookingDrawer.guest.noContactInformation') }}
    </span>
    <!-- /Contacts -->

    <!-- ID Document -->
    <div
      v-if="registration?.document || registration?.collect"
      class="am-flex am-align-items-center am-gap-6 regular-14"
    >
      <AmIcon name="details" type="line" size="s" color="var(--map-base-danube-symbol-2)" />
      <span v-if="registration.document">{{
        formatGuestIdDocument(registration.document, locale)
      }}</span>
      <template v-else>
        <span class="text-secondary">{{ t('guests.idDocument.missing') }}</span>
        <button
          v-if="props.details.guest"
          class="amst-calendar-booking-guest__id-add medium-14 text-link"
          type="button"
          @click="openGuestProfile"
        >
          {{ t('guests.idDocument.add') }}
        </button>
      </template>
    </div>
    <!-- /ID Document -->
    <!-- Profile -->
    <button
      v-if="props.details.guest"
      class="amst-calendar-booking-guest__profile medium-14 text-link"
      type="button"
      @click="openGuestProfile"
    >
      {{ t('calendar.bookingDrawer.guest.viewProfile') }}
    </button>
    <!-- /Profile -->
  </section>
</template>

<script setup lang="ts">
import { formatGuestIdDocument } from '@admin/utils/guestIdDocument'
import type { CalendarBookingDrawerDetail } from '@ameliastay/shared'

type ContactItem = {
  type: 'email' | 'phone'
  value: string
}

const props = defineProps<{
  details: CalendarBookingDrawerDetail
}>()

const { t, locale } = useI18n()
const registration = computed(() => props.details.guest_id_document)
const { copyToClipboard } = utilCopy()

const contactItems = computed<ContactItem[]>(() => {
  const guest = props.details.guest
  if (!guest) {
    return []
  }

  const items: ContactItem[] = []
  if (guest.phone?.trim()) {
    items.push({ type: 'phone', value: guest.phone })
  }
  if (guest.email.trim()) {
    items.push({ type: 'email', value: guest.email })
  }

  return items
})

const copyContact = (value: string, type: ContactItem['type']) => {
  copyToClipboard(value, type)
}

const openGuestProfile = () => {
  if (!props.details.guest) {
    return
  }

  const url = new URL(window.location.href)
  url.searchParams.set('page', WP_AMELIA_STAY_GUESTS_PAGE)
  url.hash = `/manage/${props.details.guest.id}/details`
  window.location.assign(url.toString())
}
</script>

<style scoped lang="scss">
.amst-calendar-booking-guest {
  // Contacts
  &__contact {
    min-width: 0;
    max-width: 100%;
  }

  // Guest links
  &__profile {
    align-self: flex-start;
  }

  &__id-add,
  &__profile {
    padding: 0;
    border: 0;
    background: transparent;
    cursor: pointer;

    &:hover,
    &:focus-visible {
      text-decoration: underline;
    }
  }

  // Mobile
  @include mobile-only {
    &__contacts {
      flex-direction: column;
      align-items: stretch;
    }

    &__contact {
      width: 100%;
    }

    &__contact .am-text-cut {
      max-width: 100%;
      white-space: normal;
      overflow-wrap: anywhere;
      text-overflow: clip;
    }
  }
}
</style>
