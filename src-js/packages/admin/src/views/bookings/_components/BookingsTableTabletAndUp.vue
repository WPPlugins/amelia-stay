<template>
  <!-- Table -->
  <AmTable
    :data="rows"
    :is-loading="loading"
    :skeleton-rows="10"
    :hoverable="!loading"
    :aria-busy="loading"
    @sort="sort"
    @row-click="!loading && emit('open', $event.id)"
  >
    <AmTableColumn
      v-for="column in columns"
      :key="column.prop"
      :prop="column.prop"
      :label="column.label"
      :width="column.width"
      :sortable="column.sortable"
    >
      <template #default="{ row }">
        <BookingListCell
          :row="row"
          :column="column.prop"
          :timezone="timezone"
          @open="emit('open', $event)"
        />
      </template>
    </AmTableColumn>
    <AmTableColumn fixed="right" type="scroll">
      <template #default="{ row }">
        <BookingRowActions :row="row" @action="(action) => emit('action', row, action)" />
      </template>
    </AmTableColumn>
  </AmTable>
  <!-- /Table -->
</template>
<script setup lang="ts">
import type { BookingListItem, BookingListSort } from '@ameliastay/shared'
import type { EditTableColumn } from '@admin/types'
import BookingListCell from './BookingListCell.vue'
import BookingRowActions from './BookingRowActions.vue'
import type { BookingRowAction } from '../bookingRowActions'
defineProps<{
  rows: BookingListItem[]
  loading: boolean
  columns: EditTableColumn[]
  timezone: string
}>()
const emit = defineEmits<{
  open: [id: number]
  action: [row: BookingListItem, action: BookingRowAction]
  sort: [key: BookingListSort | null, direction: 'asc' | 'desc' | null]
}>()
const sort = (key: string, direction: 'asc' | 'desc' | null) => {
  const mapping: Record<string, BookingListSort> = {
    guest: 'guest',
    stay: 'check_in',
    status: 'status',
    payment: 'payment_state',
    total: 'total_amount_cents',
    created_at: 'created_at',
  }
  emit('sort', direction ? (mapping[key] ?? null) : null, direction)
}
</script>
