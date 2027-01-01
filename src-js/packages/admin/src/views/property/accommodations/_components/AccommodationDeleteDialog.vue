<template>
  <!-- Delete Accommodation Dialog -->
  <AmDialog
    v-model="dialogVisible"
    :title="
      t('property.accommodations.delete.title', {
        name: props.accommodation?.accommodation_number ?? '',
      })
    "
    width="475"
    show-close
  >
    <div class="am-flex am-flex-direction-column am-gap-16">
      <span class="regular-14">
        {{ t('property.accommodations.delete.description', { type: typeName }) }}
      </span>

      <!-- Upcoming Bookings -->
      <AmAlert
        v-if="upcomingCount > 0"
        type="warning"
        full-width
        :title="
          t(
            'property.accommodations.delete.upcomingTitle',
            { count: upcomingCount, name: props.accommodation?.accommodation_number ?? '' },
            upcomingCount,
          )
        "
        :description="t('property.accommodations.delete.upcomingDescription')"
      />
      <!-- /Upcoming Bookings -->

      <!-- Blocked Dates -->
      <div v-if="props.blockCount > 0" class="am-flex am-flex-direction-column am-gap-12">
        <AmAlert
          type="warning"
          full-width
          :title="
            t(
              'property.accommodations.delete.blocksTitle',
              { count: props.blockCount, name: props.accommodation?.accommodation_number ?? '' },
              props.blockCount,
            )
          "
        />
        <AmRadioGroup
          v-model="blocksAction"
          direction="vertical"
          :aria-label="t('property.accommodations.delete.blocksChoice')"
        >
          <AmRadio value="move">{{
            t('property.accommodations.delete.blocksMove', { type: typeName })
          }}</AmRadio>
          <AmRadio value="delete">{{ t('property.accommodations.delete.blocksDelete') }}</AmRadio>
        </AmRadioGroup>
      </div>
      <!-- /Blocked Dates -->
    </div>

    <template #footer>
      <AmButtonAction
        priority="secondary"
        type="border"
        :disabled="props.isDeleting"
        @click="dialogVisible = false"
      >
        {{ t('common.cancel') }}
      </AmButtonAction>
      <AmButtonAction
        priority="danger"
        :loading="props.isDeleting"
        @click="emit('confirm', props.blockCount > 0 ? blocksAction : null)"
      >
        {{ t('common.delete') }}
      </AmButtonAction>
    </template>
  </AmDialog>
  <!-- /Delete Accommodation Dialog -->
</template>

<script setup lang="ts">
import type { Accommodation } from '@ameliastay/shared'

type AccommodationBlocksAction = 'move' | 'delete'

const props = withDefaults(
  defineProps<{
    accommodation: Accommodation | null
    // Blocked dates on the accommodation; the server reports them when a delete needs a choice.
    blockCount?: number
    isDeleting: boolean
    modelValue: boolean
  }>(),
  { blockCount: 0 },
)

const emit = defineEmits<{
  confirm: [blocks: AccommodationBlocksAction | null]
  'update:modelValue': [value: boolean]
}>()

const { t } = useI18n()

const dialogVisible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => emit('update:modelValue', value),
})

const blocksAction = shallowRef<AccommodationBlocksAction>('move')
watch(
  () => props.blockCount,
  () => {
    blocksAction.value = 'move'
  },
)

const typeName = computed(() => props.accommodation?.accommodation_type_name ?? '')
const upcomingCount = computed(() => props.accommodation?.upcoming_booking_count ?? 0)
</script>
