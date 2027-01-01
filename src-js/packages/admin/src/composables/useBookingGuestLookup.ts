import { calendarBookingEmailSchema, createApiClient, searchGuestsQuick } from '@ameliastay/shared'
import type { GuestQuickLookupItem } from '@ameliastay/shared'
import { onScopeDispose, shallowRef, toValue, watch } from 'vue'
import type { MaybeRefOrGetter } from 'vue'

export const GUEST_SEARCH_MIN_CHARACTERS = 2
export const GUEST_SEARCH_MAX_RESULTS = 5
const MIN_PHONE_MATCH_DIGITS = 8
const CONTACT_MATCH_DELAY_MS = 600

export interface GuestContactMatch {
  by: 'email' | 'phone'
  guest: GuestQuickLookupItem
}

export interface NewGuestDraft {
  email: string
  firstName: string
  lastName: string
  phone: string
}

const phoneDigits = (value: string | null | undefined) => (value ?? '').replace(/\D/g, '')

/** Phones match when their digits agree, ignoring a missing country prefix on either side. */
export const isSamePhone = (
  first: string | null | undefined,
  second: string | null | undefined,
) => {
  const firstDigits = phoneDigits(first)
  const secondDigits = phoneDigits(second)
  if (firstDigits.length < MIN_PHONE_MATCH_DIGITS || secondDigits.length < MIN_PHONE_MATCH_DIGITS) {
    return false
  }

  return (
    firstDigits === secondDigits ||
    firstDigits.endsWith(secondDigits) ||
    secondDigits.endsWith(firstDigits)
  )
}

export const isSameEmail = (first: string, second: string) =>
  first.trim() !== '' && first.trim().toLowerCase() === second.trim().toLowerCase()

export const guestFullName = (guest: Pick<GuestQuickLookupItem, 'first_name' | 'last_name'>) =>
  `${guest.first_name} ${guest.last_name}`.trim()

/** Turn the typed search text into the guest fields it most likely belongs to. */
export const draftFromQuery = (query: string): NewGuestDraft => {
  const value = query.trim()
  const draft: NewGuestDraft = { email: '', firstName: '', lastName: '', phone: '' }

  if (calendarBookingEmailSchema.safeParse(value).success) {
    draft.email = value
  } else if (/^[+0-9().\s-]+$/.test(value) && phoneDigits(value).length > 0) {
    draft.phone = value
  } else {
    const [firstName = '', ...rest] = value.split(/\s+/)
    draft.firstName = firstName
    draft.lastName = rest.join(' ')
  }

  return draft
}

/** Pick the existing guest that owns the typed email, or else the typed phone. */
export const findContactMatch = (
  guests: GuestQuickLookupItem[],
  contact: { email: string; phone: string },
): GuestContactMatch | null => {
  const byEmail = guests.find((guest) => isSameEmail(contact.email, guest.email))
  if (byEmail) {
    return { by: 'email', guest: byEmail }
  }

  const byPhone = guests.find((guest) => isSamePhone(contact.phone, guest.phone))

  return byPhone ? { by: 'phone', guest: byPhone } : null
}

interface UseBookingGuestLookupOptions {
  contact: MaybeRefOrGetter<{ email: string; phone: string }>
  /** Contact matching runs only while no guest is linked and the dialog is open. */
  contactMatchEnabled: MaybeRefOrGetter<boolean>
  propertyId: MaybeRefOrGetter<number>
}

export const useBookingGuestLookup = ({
  contact,
  contactMatchEnabled,
  propertyId,
}: UseBookingGuestLookupOptions) => {
  const results = shallowRef<GuestQuickLookupItem[]>([])
  const query = shallowRef('')
  const isSearching = shallowRef(false)
  const searchFailed = shallowRef(false)
  const contactMatch = shallowRef<GuestContactMatch | null>(null)
  const isMatching = shallowRef(false)
  const contactMatchFailed = shallowRef(false)
  let searchRequest = 0
  let matchRequest = 0
  let matchTimer: ReturnType<typeof setTimeout> | null = null

  const clearMatchTimer = () => {
    if (matchTimer !== null) {
      clearTimeout(matchTimer)
      matchTimer = null
    }
  }

  const search = async (value: string) => {
    const request = ++searchRequest
    query.value = value.trim()
    searchFailed.value = false

    if (query.value.length < GUEST_SEARCH_MIN_CHARACTERS) {
      results.value = []
      isSearching.value = false
      return
    }

    isSearching.value = true
    try {
      const guests = await searchGuestsQuick(createApiClient(), {
        q: query.value,
        property_id: toValue(propertyId),
      })
      if (request === searchRequest) {
        results.value = guests.slice(0, GUEST_SEARCH_MAX_RESULTS)
      }
    } catch (caught) {
      if (request === searchRequest) {
        results.value = []
        searchFailed.value = true
        console.error(caught)
      }
    } finally {
      if (request === searchRequest) {
        isSearching.value = false
      }
    }
  }

  const lookupContact = async (email: string, phone: string, request: number) => {
    const queries = [
      calendarBookingEmailSchema.safeParse(email.trim()).success ? email.trim().toLowerCase() : '',
      phoneDigits(phone).length >= MIN_PHONE_MATCH_DIGITS ? phone.trim() : '',
    ].filter(Boolean)

    for (const value of queries) {
      try {
        const guests = await searchGuestsQuick(createApiClient(), {
          q: value,
          property_id: toValue(propertyId),
        })
        if (request !== matchRequest) {
          return
        }
        const match = findContactMatch(guests, { email, phone })
        if (match) {
          contactMatch.value = match
          return
        }
      } catch (caught) {
        if (request !== matchRequest) return
        if (isSameEmail(value, email)) {
          contactMatchFailed.value = true
          console.error(caught)
          return
        }
        console.error(caught)
      }
    }
  }

  const checkContact = async (email: string, phone: string, request: number) => {
    try {
      await lookupContact(email, phone, request)
    } finally {
      if (request === matchRequest) isMatching.value = false
    }
  }

  const retryContactMatch = () => {
    const { email, phone } = toValue(contact)
    clearMatchTimer()
    contactMatchFailed.value = false
    isMatching.value = true
    void checkContact(email, phone, ++matchRequest)
  }

  const reset = () => {
    searchRequest++
    matchRequest++
    clearMatchTimer()
    results.value = []
    query.value = ''
    isSearching.value = false
    searchFailed.value = false
    contactMatch.value = null
    isMatching.value = false
    contactMatchFailed.value = false
  }

  // Responses for the previous property must not become selectable guests.
  watch(() => toValue(propertyId), reset)

  watch(
    () => [toValue(contactMatchEnabled), toValue(contact).email, toValue(contact).phone] as const,
    ([enabled, email, phone]) => {
      const request = ++matchRequest
      clearMatchTimer()
      contactMatch.value = null
      contactMatchFailed.value = false
      isMatching.value = false
      if (!enabled) {
        return
      }

      if (
        !calendarBookingEmailSchema.safeParse(email.trim()).success &&
        phoneDigits(phone).length < MIN_PHONE_MATCH_DIGITS
      )
        return
      isMatching.value = true
      matchTimer = setTimeout(() => {
        matchTimer = null
        void checkContact(email, phone, request)
      }, CONTACT_MATCH_DELAY_MS)
    },
    { immediate: true, flush: 'sync' },
  )

  onScopeDispose(() => {
    searchRequest++
    matchRequest++
    clearMatchTimer()
  })

  return {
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
  }
}
