import { computed, shallowRef, watch } from 'vue'
import {
  createApiClient,
  getBookingPendingTransfers,
  type PendingBankTransfer,
} from '@ameliastay/shared'

/** Loads expected transfers only while the bank-transfer form is open. */
export const useRecordPaymentTransfers = (
  scope: () => { bookingId: number; propertyId: number; active: boolean },
) => {
  const transfers = shallowRef<PendingBankTransfer[]>([])
  const selectedId = shallowRef<number | undefined>()
  const loading = shallowRef(false)
  const failed = shallowRef(false)
  const revision = shallowRef(0)
  const selected = computed(() => transfers.value.find((item) => item.id === selectedId.value))
  const ready = computed(
    () =>
      !loading.value && !failed.value && (transfers.value.length === 0 || Boolean(selected.value)),
  )

  watch(
    [scope, revision],
    async ([current], _previous, onCleanup) => {
      let stale = false
      onCleanup(() => {
        stale = true
      })
      transfers.value = []
      selectedId.value = undefined
      failed.value = false
      loading.value = current.active
      if (!current.active) return
      try {
        const items = await getBookingPendingTransfers(
          createApiClient(),
          current.bookingId,
          current.propertyId,
        )
        if (stale) return
        transfers.value = items
        if (items.length === 1) selectedId.value = items[0]!.id
      } catch {
        if (!stale) failed.value = true
      } finally {
        if (!stale) loading.value = false
      }
    },
    { immediate: true, flush: 'sync' },
  )

  const reload = () => {
    revision.value += 1
  }
  return { transfers, selectedId, selected, loading, failed, ready, reload }
}
