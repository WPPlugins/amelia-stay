<template>
  <!-- Drawer Section Skeleton -->
  <DrawerSection>
    <AmSkeleton animated>
      <template #template>
        <div class="amst-drawer-section-skeleton am-flex am-flex-direction-column am-gap-16">
          <!-- Overview Heading -->
          <div
            v-if="props.heading === 'title'"
            class="amst-drawer-section-skeleton__line is-title am-flex am-align-items-center am-justify-content-between am-gap-12"
          >
            <AmSkeletonItem class="amst-drawer-section-skeleton__title" />
            <AmSkeletonItem class="amst-drawer-section-skeleton__badge" />
          </div>
          <!-- /Overview Heading -->

          <!-- Section Heading -->
          <div
            v-else
            class="amst-drawer-section-skeleton__line is-heading am-flex am-align-items-center am-gap-4"
          >
            <AmSkeletonItem class="amst-drawer-section-skeleton__icon" />
            <AmSkeletonItem class="amst-drawer-section-skeleton__heading" />
          </div>
          <!-- /Section Heading -->

          <!-- Label / Value Rows -->
          <template v-for="(count, group) in rowGroups" :key="`rows-${group}`">
            <div v-if="group > 0" class="amst-drawer-section-skeleton__divider" />
            <div class="am-flex am-flex-direction-column am-gap-4">
              <div
                v-for="row in count"
                :key="row"
                class="amst-drawer-section-skeleton__line am-flex am-align-items-center am-justify-content-between am-gap-16"
              >
                <AmSkeletonItem
                  class="amst-drawer-section-skeleton__text"
                  :style="{ width: `${labelWidths[(group + row) % labelWidths.length]}px` }"
                />
                <AmSkeletonItem
                  class="amst-drawer-section-skeleton__text"
                  :style="{ width: `${valueWidths[(group + row) % valueWidths.length]}px` }"
                />
              </div>
            </div>
          </template>
          <!-- /Label / Value Rows -->

          <!-- Paragraph -->
          <div v-if="props.note" class="am-flex am-flex-direction-column">
            <div
              v-for="line in props.note"
              :key="line"
              class="amst-drawer-section-skeleton__line am-flex am-align-items-center"
            >
              <AmSkeletonItem
                class="amst-drawer-section-skeleton__text"
                :style="{ width: line === props.note ? '60%' : '100%' }"
              />
            </div>
          </div>
          <!-- /Paragraph -->

          <!-- Activity Entries -->
          <div v-if="props.entries" class="am-flex am-flex-direction-column am-gap-12">
            <div
              v-for="entry in props.entries"
              :key="entry"
              class="am-flex am-flex-direction-column am-gap-2"
            >
              <div class="amst-drawer-section-skeleton__line am-flex am-align-items-center">
                <AmSkeletonItem
                  class="amst-drawer-section-skeleton__text"
                  :style="{ width: `${labelWidths[entry % labelWidths.length] + 24}px` }"
                />
              </div>
              <div
                class="amst-drawer-section-skeleton__line is-small am-flex am-align-items-center"
              >
                <AmSkeletonItem class="amst-drawer-section-skeleton__meta" />
              </div>
            </div>
          </div>
          <!-- /Activity Entries -->

          <!-- Actions -->
          <template v-if="props.buttons">
            <div v-if="rowGroups.length" class="amst-drawer-section-skeleton__divider" />
            <div class="am-flex am-gap-8">
              <AmSkeletonItem
                v-for="button in props.buttons"
                :key="button"
                class="amst-drawer-section-skeleton__button"
              />
            </div>
          </template>
          <!-- /Actions -->
        </div>
      </template>
    </AmSkeleton>
  </DrawerSection>
  <!-- /Drawer Section Skeleton -->
</template>

<script setup lang="ts">
/**
 * Loading placeholder shaped like a drawer section: an overview title with a
 * badge or an icon heading, label/value rows (groups split by dividers), an
 * optional note, activity entries and action buttons, at the real line heights.
 */
const props = withDefaults(
  defineProps<{
    heading?: 'title' | 'section'
    /** Row count, or row counts per divider-separated group. */
    rows?: number | number[]
    note?: number
    entries?: number
    buttons?: number
  }>(),
  {
    heading: 'section',
    rows: 0,
    note: 0,
    entries: 0,
    buttons: 0,
  },
)

const rowGroups = computed(() =>
  (Array.isArray(props.rows) ? props.rows : [props.rows]).filter((count) => count > 0),
)

// Varied widths read like real labels and values instead of identical bars.
const labelWidths = [72, 96, 64, 112, 88]
const valueWidths = [88, 120, 72, 104, 136]
</script>

<style scoped lang="scss">
// Drawer Section Skeleton
.amst-drawer-section-skeleton {
  // Line: one text line at its real height
  &__line {
    height: 20px;

    // Title (medium-18)
    &.is-title {
      height: 24px;
    }

    // Icon Heading
    &.is-heading {
      height: 24px;
    }

    // Small Text (regular-12)
    &.is-small {
      height: 16px;
    }
  }

  // Title
  &__title {
    width: 132px;
    height: 20px;
  }

  // Badge
  &__badge {
    flex: 0 0 auto;
    width: 56px;
    height: 20px;
    border-radius: 16px;
  }

  // Icon
  &__icon {
    flex: 0 0 auto;
    width: 20px;
    height: 20px;
  }

  // Heading
  &__heading {
    width: 88px;
    height: 16px;
  }

  // Text
  &__text {
    max-width: 100%;
    height: 14px;
  }

  // Meta
  &__meta {
    width: 180px;
    max-width: 100%;
    height: 12px;
  }

  // Divider
  &__divider {
    height: 1px;
    align-self: stretch;
    background: var(--map-base-danube-stroke--2);
  }

  // Button
  &__button {
    width: 112px;
    height: 40px;
    border-radius: 8px;
  }
}
</style>
