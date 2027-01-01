import { shallowRef, watch, type Ref } from 'vue'

/** Mount on first open, then keep the instance alive for close transitions and focus restoration. */
export const useDeferredMount = (visible: Ref<boolean>) => {
  const shouldMount = shallowRef(visible.value)
  watch(visible, (open) => {
    if (open) shouldMount.value = true
  })
  return shouldMount
}
