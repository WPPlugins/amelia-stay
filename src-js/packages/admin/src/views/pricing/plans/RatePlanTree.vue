<template>
  <div ref="container" class="amst-plan-tree" @scroll.capture="measure">
    <slot />
    <!-- Hierarchy -->
    <svg class="amst-plan-tree__lines" aria-hidden="true" focusable="false">
      <path v-for="(path, index) in paths" :key="index" :d="path" />
    </svg>
    <!-- /Hierarchy -->
  </div>
</template>
<script setup lang="ts">
import type { hierarchyRows } from './ratePlans'

const props = defineProps<{
  rows: ReturnType<typeof hierarchyRows>
  mobile: boolean
}>()
const container = useTemplateRef<HTMLElement>('container')
const paths = shallowRef<string[]>([])

watch(
  () => [props.rows, props.mobile],
  () => observeRows(),
  { flush: 'post' },
)
onMounted(() => {
  observer = new ResizeObserver(measure)
  observeRows()
})
onBeforeUnmount(() => observer?.disconnect())

let observer: ResizeObserver | undefined

// Measure our slot anchors so lines cross cell boundaries without changing AmTable.
const measure = () => {
  if (!container.value) return
  const origin = container.value.getBoundingClientRect()
  const anchors = new Map(
    [...container.value.querySelectorAll<HTMLElement>('[data-rate-plan-id]')].map((node) => {
      const rect = node.getBoundingClientRect()
      const label = node.querySelector('[data-rate-plan-label]')?.getBoundingClientRect() ?? rect
      return [
        Number(node.dataset.ratePlanId),
        { rect, center: label.top + label.height / 2 },
      ] as const
    }),
  )
  const result: string[] = []
  for (const parent of props.rows) {
    const parentAnchor = anchors.get(parent.plan.id)
    if (!parentAnchor) continue
    const parentRect = parentAnchor.rect
    const children = props.rows
      .filter((row) => row.plan.parent_rate_plan_id === parent.plan.id)
      .map((row) => anchors.get(row.plan.id))
      .filter((anchor) => anchor !== undefined)
    if (!children.length) continue
    const x =
      parentRect.left -
      origin.left +
      (props.mobile ? 20 + parent.depth * 24 : 24 + parent.depth * 36)
    const start = props.mobile
      ? children[0]!.rect.top - origin.top
      : parentAnchor.center - origin.top + 12
    const end = children.at(-1)!.center - origin.top
    const width = props.mobile ? 12 : 18
    const radius = 4
    const elbow = (y: number) => `Q ${x} ${y} ${x + radius} ${y} H ${x + width}`
    result.push(`M ${x} ${start} V ${end - radius} ${elbow(end)}`)
    for (const child of children.slice(0, -1)) {
      const y = child.center - origin.top
      result.push(`M ${x} ${y - radius} ${elbow(y)}`)
    }
  }
  paths.value = result
}
const observeRows = () => {
  observer?.disconnect()
  if (!container.value) return
  observer?.observe(container.value)
  container.value.querySelectorAll('[data-rate-plan-id]').forEach((node) => observer?.observe(node))
  measure()
}
</script>
<style scoped lang="scss">
// Feature-owned overlay follows the rendered list without intercepting row actions.
.amst-plan-tree {
  position: relative;
  min-width: 0;

  &__lines {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    pointer-events: none;
    fill: none;
    stroke: var(--map-base-danube-stroke--2);
    stroke-width: 1.5px;
  }
}
</style>
