import { defineAsyncComponent, defineComponent, h, shallowRef } from 'vue'
import type { AsyncComponentLoader, Component } from 'vue'
import AsyncOverlayLoadError from './AsyncOverlayLoadError.vue'

/** Keep overlay props/events intact and allow a failed first import to be retried. */
export const defineAsyncOverlay = <T extends Component>(loader: AsyncComponentLoader<T>): T =>
  defineComponent({
    name: 'AsyncOverlay',
    inheritAttrs: false,
    emits: ['update:modelValue'],
    setup: (_, { attrs, emit, slots }) => {
      const updateVisible = (visible: boolean) => emit('update:modelValue', visible)
      const errorComponent = defineComponent({
        inheritAttrs: false,
        setup: () => () =>
          h(AsyncOverlayLoadError, {
            modelValue: attrs.modelValue === true,
            'onUpdate:modelValue': updateVisible,
            onRetry: () => {
              overlay.value = createOverlay()
            },
          }),
      })
      const createOverlay = () =>
        defineAsyncComponent({ loader, errorComponent, timeout: 30000, suspensible: false })
      const overlay = shallowRef(createOverlay())

      return () => h(overlay.value, { ...attrs, 'onUpdate:modelValue': updateVisible }, slots)
    },
  }) as T
