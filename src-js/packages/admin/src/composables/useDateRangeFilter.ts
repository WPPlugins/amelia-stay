import { DateTime } from 'luxon'
import { computed, shallowRef, toValue, watch, type MaybeRefOrGetter } from 'vue'

export interface DateRangeFilterSource {
  /** Preset keys offered in the popover; `custom` opens the From/To fields. */
  presets: readonly string[]
  dateFrom: string
  dateTo: string
  /** Property-local today (YYYY-MM-DD). */
  today: string
}

/** Inclusive property-local dates for a preset, or empty dates for an unknown key. */
export const presetDateRange = (
  preset: string,
  today: string,
  startOfWeek = 1,
): [string, string] => {
  const day = DateTime.fromISO(today)
  let from = day
  let to = day
  switch (preset) {
    case 'today':
      break
    case 'tomorrow':
      from = to = day.plus({ days: 1 })
      break
    case 'yesterday':
      from = to = day.minus({ days: 1 })
      break
    case 'next7':
      to = day.plus({ days: 6 })
      break
    case 'next30':
      to = day.plus({ days: 29 })
      break
    case 'last7':
      from = day.minus({ days: 6 })
      break
    case 'last30':
      from = day.minus({ days: 29 })
      break
    case 'thisMonth':
      from = day.startOf('month')
      to = day.endOf('month')
      break
    case 'lastMonth':
      from = day.minus({ months: 1 }).startOf('month')
      to = from.endOf('month')
      break
    case 'thisWeek':
      from = day.minus({ days: ((day.weekday % 7) - startOfWeek + 7) % 7 })
      to = from.plus({ days: 6 })
      break
    default:
      return ['', '']
  }
  return [from.toISODate()!, to.toISODate()!]
}

/**
 * Draft state of a preset / custom-range date chip. Presets apply immediately,
 * a custom range applies on Apply, and closing the popover discards drafts.
 */
export const useDateRangeFilter = (
  source: MaybeRefOrGetter<DateRangeFilterSource>,
  startOfWeek: () => number,
  commit: (from: string, to: string) => void,
) => {
  const current = computed(() => toValue(source))
  const visible = shallowRef(false)
  const preset = shallowRef('')
  const appliedPreset = shallowRef('')
  const from = shallowRef('')
  const to = shallowRef('')
  const active = computed(() => !!current.value.dateFrom || !!current.value.dateTo)
  /**
   * The preset behind the committed range. The remembered choice only breaks
   * ties between presets with the same range, and is ignored once the range
   * changes from outside (e.g. back/forward on a URL-backed filter).
   */
  const committedPreset = computed(() => {
    if (!active.value) return ''
    const { presets, today, dateFrom, dateTo } = current.value
    const matches = (value: string) => {
      const [rangeFrom, rangeTo] = presetDateRange(value, today, startOfWeek())
      return rangeFrom === dateFrom && rangeTo === dateTo
    }
    if (appliedPreset.value === 'custom') return 'custom'
    if (appliedPreset.value && matches(appliedPreset.value)) return appliedPreset.value
    return presets.find((value) => value !== 'custom' && matches(value)) || 'custom'
  })
  const invalid = computed(
    () =>
      !preset.value ||
      (preset.value === 'custom' && (!from.value || !to.value || from.value > to.value)),
  )

  watch(visible, (open) => {
    if (!open) return
    from.value = current.value.dateFrom
    to.value = current.value.dateTo
    preset.value = committedPreset.value
  })
  watch(active, (value) => {
    if (!value) appliedPreset.value = ''
  })

  const apply = () => {
    if (invalid.value) return false
    const range =
      preset.value === 'custom'
        ? [from.value, to.value]
        : presetDateRange(preset.value, current.value.today, startOfWeek())
    appliedPreset.value = preset.value
    commit(range[0]!, range[1]!)
    visible.value = false
    return true
  }
  const selectPreset = (value: string) => {
    if (!current.value.presets.includes(value)) return false
    preset.value = value
    return value === 'custom' ? false : apply()
  }
  const clear = () => {
    appliedPreset.value = ''
    commit('', '')
    visible.value = false
  }
  /** Close the popover and forget the remembered preset, e.g. when the preset list changes. */
  const reset = () => {
    visible.value = false
    appliedPreset.value = ''
  }

  return {
    visible,
    preset,
    appliedPreset: committedPreset,
    from,
    to,
    active,
    invalid,
    apply,
    selectPreset,
    clear,
    reset,
  }
}

export type DateRangeFilterState = ReturnType<typeof useDateRangeFilter>
