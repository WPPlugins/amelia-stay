import type { Ref } from 'vue'
import type { PolicyDraft, RuleDraft } from './bookingPolicies'

export const useBookingPolicyRuleOrder = (
  draft: Ref<PolicyDraft>,
  fixedKey: () => string | undefined,
) => {
  const order = ref<string[]>([])
  const highlighted = ref<string>()
  const compare = (a: RuleDraft, b: RuleDraft) => {
    if (a.key === fixedKey()) return 1
    if (b.key === fixedKey()) return -1
    if (a.days === '') return b.days === '' ? 0 : 1
    if (b.days === '') return -1
    return Number(b.days) - Number(a.days)
  }
  const rows = computed(() => {
    const byKey = new Map(draft.value.rules.map((rule) => [rule.key, rule]))
    return order.value.flatMap((key) => (byKey.has(key) ? [byKey.get(key)!] : []))
  })
  watch(
    () => draft.value.rules.map((rule) => rule.key),
    (keys) => {
      const kept = order.value.filter((key) => keys.includes(key))
      if (!kept.length) {
        order.value = [...draft.value.rules].sort(compare).map((rule) => rule.key)
        return
      }
      const added = keys.filter((key) => !kept.includes(key))
      const fixedIndex = kept.indexOf(fixedKey() ?? '')
      kept.splice(fixedIndex < 0 ? kept.length : fixedIndex, 0, ...added)
      order.value = kept
    },
    { immediate: true },
  )
  onUnmounted(() => clearTimeout(highlightTimer))
  let highlightTimer: ReturnType<typeof setTimeout> | undefined
  const sortOnBlur = (key: string) => {
    const before = order.value.indexOf(key)
    order.value = [...rows.value].sort(compare).map((rule) => rule.key)
    if (order.value.indexOf(key) !== before) {
      highlighted.value = key
      clearTimeout(highlightTimer)
      highlightTimer = setTimeout(() => {
        highlighted.value = undefined
      }, 1200)
    }
  }
  return { rows, highlighted, sortOnBlur }
}
