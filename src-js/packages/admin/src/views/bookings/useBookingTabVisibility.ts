import type { Ref } from 'vue'

/** AmTabs exposes navigation arrows but no public scroll-to-active method. */
export const useBookingTabVisibility = (
  root: Readonly<Ref<HTMLElement | null>>,
  width: Ref<number>,
  view: () => string | undefined,
) => {
  watch(
    [width, view],
    (_value, _previous, cleanup) => {
      let timer: ReturnType<typeof setTimeout>
      let attempts = 0
      const reveal = () => {
        const active = root.value?.querySelector<HTMLElement>('.el-tabs__item.is-active')
        const viewport = root.value?.querySelector<HTMLElement>('.el-tabs__nav-scroll')
        if (!active || !viewport) return
        const tab = active.getBoundingClientRect()
        const bounds = viewport.getBoundingClientRect()
        const direction =
          tab.left < bounds.left - 1 ? 'prev' : tab.right > bounds.right + 1 ? 'next' : null
        if (!direction || ++attempts > 5) return
        const arrow = root.value?.querySelector<HTMLElement>(`.el-tabs__nav-${direction}`)
        if (!arrow || arrow.classList.contains('is-disabled')) return
        arrow.click()
        timer = setTimeout(reveal, 250)
      }
      // Wait for AmTabs to measure overflow; use its own navigation and animation.
      timer = setTimeout(reveal, 100)
      cleanup(() => clearTimeout(timer))
    },
    { immediate: true, flush: 'post' },
  )
}
