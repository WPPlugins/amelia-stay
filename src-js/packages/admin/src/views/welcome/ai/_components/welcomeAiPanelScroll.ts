/**
 * The scroll position of a list that brings an item into view with the least movement (what
 * `scrollIntoView({ block: 'nearest' })` does), without scrolling anything but the list: when the
 * setup panel is stacked under the chat it does not scroll itself, and following the current step
 * must not take the page away from the chat. `itemTop` is the item's offset in the list's content.
 */
export const nearestScrollTop = (
  list: { scrollTop: number; clientHeight: number },
  itemTop: number,
  itemHeight: number,
): number => {
  if (itemTop < list.scrollTop) {
    return itemTop
  }

  const itemBottom = itemTop + itemHeight

  if (itemBottom > list.scrollTop + list.clientHeight) {
    // Taller than the list: its top, not its bottom.
    return Math.min(itemTop, itemBottom - list.clientHeight)
  }

  return list.scrollTop
}
