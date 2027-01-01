<template>
  <!-- Calendar Page -->
  <ViewPageLayout class="amst-calendar">
    <CalendarSurface
      :refresh-paused="isPersonalSettingsDialogOpen || isSavingPersonalSettings"
      @open-personal-settings="openPersonalSettings"
    />
  </ViewPageLayout>
  <!-- /Calendar Page -->

  <!-- Personal Settings Dialog -->
  <Teleport to="body">
    <CalendarPersonalSettingsDialog
      v-if="isPersonalSettingsDialogOpen"
      v-model="isPersonalSettingsDialogOpen"
      :preferences="personalSettings"
      :saving="isSavingPersonalSettings"
      @save="savePersonalSettings"
    />
  </Teleport>
  <!-- /Personal Settings Dialog -->
</template>

<script setup lang="ts">
import { defineAsyncOverlay } from '@admin/components/async-overlay/defineAsyncOverlay'
import { useCalendarStore } from '@admin/stores/pages/calendar/calendarStore'
import type { CalendarPreferences } from '@ameliastay/shared'
import { AmMessage } from 'amelia-booking-ui'

const CalendarPersonalSettingsDialog = defineAsyncOverlay(
  () => import('./_components/CalendarPersonalSettingsDialog.vue'),
)

const { t } = useI18n()
const calendarStore = useCalendarStore()
const { isSavingPersonalSettings, personalSettings } = storeToRefs(calendarStore)
const isPersonalSettingsDialogOpen = shallowRef(false)

const openPersonalSettings = async () => {
  if (!(await calendarStore.fetchPersonalSettings())) {
    AmMessage({
      message: t('calendar.personalSettings.messages.loadFailed'),
      type: 'error',
    })
    return
  }

  isPersonalSettingsDialogOpen.value = true
}

const savePersonalSettings = async (preferences: CalendarPreferences) => {
  if (!(await calendarStore.savePersonalSettings(preferences))) {
    AmMessage({
      message: t('calendar.personalSettings.messages.saveFailed'),
      type: 'error',
    })
    return
  }

  isPersonalSettingsDialogOpen.value = false
}

provide('pageTitle', t('calendar.title'))
</script>

<style scoped lang="scss">
// Calendar Page
.amst-calendar {
  height: auto;
  max-height: calc(100vh - var(--wp-admin--admin-bar--height, 46px));
  // Scrollable Content
  :deep(.am-tabs),
  :deep(.el-tabs__content),
  :deep(.amst-vp-layout__main) {
    min-height: 0;
  }

  :deep(.am-tabs.am-card-mode .el-tabs__content) {
    display: flex;
    flex-direction: column;
  }

  // Surface
  :deep(.amst-calendar-surface) {
    flex: 1;
    min-height: 0;
  }

  // Timeline
  :deep(.amst-calendar-room-timeline) {
    flex: 1;
    height: var(--calendar-content-height);
    min-height: 0;
    max-height: var(--calendar-content-height);
  }

  // Tablet & Up
  @include tablet-and-up {
    max-height: calc(100vh - var(--wp-admin--admin-bar--height, 32px));
    box-sizing: border-box;
  }
}
</style>
