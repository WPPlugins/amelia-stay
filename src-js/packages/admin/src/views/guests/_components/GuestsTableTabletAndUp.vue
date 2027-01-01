<template>
  <div>
    <AmTable
      :data="rows"
      :is-loading="isLoading"
      :is-bulk-delete-loading="isBulkDeleteLoading"
      :skeleton-rows="10"
      :hoverable="true"
      @sort="handleSort"
      @row-click="handleRowClick"
      @delete-checked-rows="handleDeleteCheckedRows"
    >
      <AmTableColumn :fixed="true" type="selection" />
      <template v-for="column in columns" :key="column.prop">
        <AmTableColumn
          :fixed="column.prop === 'guest' ? 'left' : false"
          :prop="column.prop"
          :label="column.label"
          :width="column.width"
          :sortable="Boolean(column.sortable)"
        >
          <template #default="{ row }">
            <!-- ID -->
            <span v-if="column.prop === 'id'">
              {{ row.id }}
            </span>
            <!-- /ID -->

            <!-- Guest -->
            <span v-else-if="column.prop === 'guest'">
              {{ getFullName(row.first_name, row.last_name) }}
            </span>
            <!-- /Guest -->

            <!-- Phone -->
            <a
              v-else-if="column.prop === 'phone' && row.phone"
              class="text-link"
              :href="`tel:${row.phone}`"
              dir="ltr"
              @click.stop
            >
              {{ row.phone }}
            </a>
            <span v-else-if="column.prop === 'phone'">{{ t('common.emptyValue') }}</span>
            <!-- /Phone -->

            <!-- Email -->
            <a
              v-else-if="column.prop === 'email' && row.email"
              class="text-link"
              :href="`mailto:${row.email}`"
              @click.stop
            >
              {{ row.email }}
            </a>
            <span v-else-if="column.prop === 'email'">{{ t('common.emptyValue') }}</span>
            <!-- /Email -->

            <!-- Nationality -->
            <span
              v-else-if="column.prop === 'country' && row.nationality_code"
              class="am-flex am-align-items-center am-gap-8"
            >
              <AmIcon :category="'flags'" :name="row.countryFlagIcon" size="s" />
              <span>{{ row.countryLabel }}</span>
            </span>
            <span v-else-if="column.prop === 'country'">{{ t('common.emptyValue') }}</span>
            <!-- /Nationality -->

            <!-- Total Stays -->
            <span v-else-if="column.prop === 'total_stays'">
              {{ row.stats?.total_stays ?? 0 }}
            </span>
            <!-- /Total Stays -->

            <!-- Total Nights -->
            <span v-else-if="column.prop === 'total_nights'">
              {{ row.stats?.total_nights ?? 0 }}
            </span>
            <!-- /Total Nights -->

            <!-- Total Spend -->
            <span v-else-if="column.prop === 'total_spend'">
              {{
                row.stats?.total_revenue == null
                  ? t('common.emptyValue')
                  : formatPrice(
                      row.stats.total_revenue,
                      windowSettings.currentProperty?.baseCurrency,
                    )
              }}
            </span>
            <!-- /Total Spend -->

            <!-- First Stay -->
            <span v-else-if="column.prop === 'first_stay'">
              {{ formatDate(row.stats?.first_stay_date) }}
            </span>
            <!-- /First Stay -->

            <!-- Last Stay -->
            <span v-else-if="column.prop === 'last_stay'">
              {{ formatDate(row.stats?.last_stay_date) }}
            </span>
            <!-- /Last Stay -->

            <!-- Cancelled Bookings -->
            <span v-else-if="column.prop === 'cancelled_bookings'">
              {{ row.stats?.cancelled_bookings ?? 0 }}
            </span>
            <!-- /Cancelled Bookings -->

            <!-- Note -->
            <NoteQuickPopover
              v-else-if="column.prop === 'notes' && row.notes"
              :title="t('guests.guestNote')"
              :content="row.notes"
            />
            <NoteQuickAdd
              v-else-if="column.prop === 'notes' && !row.notes"
              :title="t('guests.guestNote')"
              :loading="isLoadingNote"
              @save="(value: string, onDone: () => void) => saveNote(value, row.id, onDone)"
            />
            <!-- /Note -->

            <!-- Created At -->
            <span v-else-if="column.prop === 'created_at'">
              {{ formatDate(row.created_at) }}
            </span>
            <!-- /Created At -->
          </template>
        </AmTableColumn>
      </template>
      <AmTableColumn v-if="props.actions.length" fixed="right" type="scroll">
        <template #default="{ row }">
          <AmButtonAction
            :ref="(el: unknown) => setContextMenuButtonRef(row.id, el)"
            icon-start="dots"
            type="ghost"
            priority="secondary"
            size="xs"
            @click.stop="showActionsAndTools(row)"
          />
        </template>
      </AmTableColumn>
    </AmTable>
  </div>
</template>

<script setup lang="ts">
import { AmMessage } from 'amelia-booking-ui'
import { createApiClient, deleteGuest } from '@ameliastay/shared'
import type { Guest } from '@ameliastay/shared'
import { GUEST_TABLE_SORT_MAP } from '@admin/stores/pages/guests/guestStore'
import type { ContextMenuAction, EditTableColumn } from '@admin/types'

type GuestTableRow = Guest & {
  checked?: boolean
  countryFlagIcon: string | null
  countryLabel: string
}

interface Props {
  actions: ContextMenuAction[]
}

const props = defineProps<Props>()

const emit = defineEmits<{
  rowClick: [guest: Guest]
}>()

const { getFullName } = utilName()
const { getCountryFlagIcon, getCountryLabel } = utilCountry()
const { formatPrice } = utilPrice()
const { formatDate } = utilDateFormatter()
const { openContextMenu } = useContextMenuStore()
const { t } = useI18n()

const guestsStore = useGuestStore()
const { guests, isLoading, isLoadingNote, page } = storeToRefs(guestsStore)
const { windowSettings } = storeToRefs(useWindowSettingsStore())

const isBulkDeleteLoading = shallowRef(false)
const contextMenuActionsButtonRef: Record<number, unknown> = {}

const columns = computed<EditTableColumn[]>(() =>
  (windowSettings.value.pageColumnSettings.guestsPage ?? []).filter(
    (setting: EditTableColumn) => setting.visible,
  ),
)

const rows = computed<GuestTableRow[]>(() =>
  guests.value.map((guest) => ({
    ...guest,
    checked: false,
    countryFlagIcon: getCountryFlagIcon(guest.nationality_code),
    countryLabel: getCountryLabel(guest.nationality_code),
  })),
)

const setContextMenuButtonRef = (guestId: number, value: unknown) => {
  contextMenuActionsButtonRef[guestId] = value
}

const handleSort = (prop: string, order: 'asc' | 'desc' | null) => {
  if (!order) {
    guestsStore.setSort(null)
    return
  }

  const sortOptions = GUEST_TABLE_SORT_MAP[prop]

  if (!sortOptions) {
    return
  }

  guestsStore.setSort(sortOptions[order])
}

const saveNote = async (value: string, guestId: number, onDone: () => void) => {
  try {
    await guestsStore.updateGuestNoteFromTable(guestId, value)
    AmMessage({ message: t('guests.messages.noteSaved'), type: 'success' })
    onDone()
  } catch {
    AmMessage({ message: t('guests.messages.noteSaveFailed'), type: 'error' })
  }
}

const handleDeleteCheckedRows = async (selectedRows: GuestTableRow[]) => {
  if (!selectedRows.length) {
    return
  }

  isBulkDeleteLoading.value = true

  const client = createApiClient()
  const results = await Promise.all(
    selectedRows.map(async (row) => {
      try {
        await deleteGuest(client, row.id)
        return 'success' as const
      } catch (caught) {
        console.error(caught)
        return 'error' as const
      }
    }),
  )

  const successCount = results.filter((result) => result === 'success').length
  const errorCount = results.length - successCount

  if (successCount) {
    AmMessage({
      message: t('guests.messages.bulkDeleted', { count: successCount }),
      type: 'success',
    })
  }

  if (errorCount) {
    AmMessage({
      message: t('guests.messages.bulkDeleteFailed', { count: errorCount }),
      type: 'error',
    })
  }

  if (successCount) {
    if (successCount >= guests.value.length && page.value > 1) {
      page.value -= 1
    }

    await guestsStore.fetchGuests()
  }

  isBulkDeleteLoading.value = false
}

const showActionsAndTools = (guest: GuestTableRow) => {
  openContextMenu({
    actions: props.actions,
    contextMenuButtonRef: contextMenuActionsButtonRef[guest.id],
    entityId: guest.id,
  })
}

const handleRowClick = (row: GuestTableRow) => {
  emit('rowClick', row)
}
</script>
