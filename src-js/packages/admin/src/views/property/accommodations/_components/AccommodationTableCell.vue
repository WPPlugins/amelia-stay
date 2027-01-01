<template>
  <!-- Name -->
  <span v-if="props.prop === 'name'" class="medium-14 am-text-cut">
    {{ props.row.accommodation_number }}
  </span>
  <!-- /Name -->

  <!-- Accommodation Type -->
  <span v-else-if="props.prop === 'accommodation_type'" class="regular-14 am-text-cut">
    {{ props.row.accommodation_type_name || '—' }}
  </span>
  <!-- /Accommodation Type -->

  <!-- Status -->
  <div v-else-if="props.prop === 'status'" class="am-flex am-align-items-center am-gap-8">
    <AmBadge v-if="props.row.status === 'inactive'" color="dusk" size="s">
      {{ t('property.accommodations.status.inactive') }}
    </AmBadge>
    <AccommodationServiceChip v-else-if="period" :period="period" />
    <span v-else class="regular-14 text-secondary">—</span>
  </div>
  <!-- /Status -->

  <!-- Notes -->
  <AmTooltip
    v-else-if="props.prop === 'notes'"
    :content="props.row.notes ?? ''"
    :disabled="!isTruncated"
    placement="top"
  >
    <span
      ref="notes"
      class="amst-accommodation-cell__notes regular-14 text-secondary"
      @mouseenter="measureNotes"
    >
      {{ props.row.notes || '—' }}
    </span>
  </AmTooltip>
  <!-- /Notes -->

  <!-- Floor -->
  <span
    v-else-if="props.prop === 'floor'"
    class="regular-14"
    :class="{ 'text-secondary': !props.row.floor }"
  >
    {{ props.row.floor || '—' }}
  </span>
  <!-- /Floor -->
</template>

<script setup lang="ts">
import { useAccommodationStore } from '@admin/stores/pages/property/accommodationStore'
import type { Accommodation } from '@ameliastay/shared'
import AccommodationServiceChip from './AccommodationServiceChip.vue'

const props = defineProps<{
  prop: string
  row: Accommodation
}>()

const { t } = useI18n()
const accommodationStore = useAccommodationStore()
const notes = useTemplateRef<HTMLElement>('notes')
const isTruncated = shallowRef(false)

const period = computed(() => accommodationStore.getActiveServicePeriod(props.row.id))

const measureNotes = () => {
  const element = notes.value
  isTruncated.value = Boolean(
    props.row.notes && element && element.scrollWidth > element.clientWidth,
  )
}
</script>

<style scoped lang="scss">
// Accommodation Cell
.amst-accommodation-cell {
  &__notes {
    display: block;
    overflow: hidden;
    white-space: nowrap;
    text-overflow: ellipsis;
  }
}
</style>
