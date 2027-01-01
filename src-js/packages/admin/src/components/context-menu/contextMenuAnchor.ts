import type { ComponentPublicInstance, Ref } from 'vue'

type TemplateRef = Element | ComponentPublicInstance | null

const unwrapRef = (anchor: unknown): TemplateRef => {
  if (!anchor) return null
  // Buttons and inputs expose a DOM `value` property, so check for elements before refs.
  if (anchor instanceof Element) return anchor
  if (typeof anchor === 'object' && 'value' in anchor) {
    return (anchor as Ref<TemplateRef>).value
  }

  return anchor as TemplateRef
}

/**
 * Resolve the element a context menu anchors to from a ref, component instance or element.
 */
export const resolveContextMenuAnchor = (anchor: unknown): HTMLElement | null => {
  const target = unwrapRef(anchor)
  if (!target) return null
  if (target instanceof Element) return target as HTMLElement
  if ('$el' in target) return target.$el as HTMLElement

  return null
}
