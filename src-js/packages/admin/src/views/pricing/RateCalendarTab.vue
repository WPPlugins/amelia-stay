<template>
  <!-- Rate Calendar -->
  <div class="amst-rate-calendar am-flex am-flex-direction-column am-gap-20">
    <div class="amst-rate-calendar__toolbar">
      <RateToolbar
        :loading="initialLoading"
        :plans="store.plans"
        :types="store.types"
        :plan-id="planId"
        :type-ids="typeIds"
        :mobile-type-id="mobileTypeId"
        :mobile="mobile"
        :anchor="anchor"
        :range-label="rangeLabel"
        @plan="changePlan"
        @types="changeTypes"
        @mobile-type="changeMobileType"
        @navigate="navigate"
        @anchor="changeAnchor"
        @auxiliary="auxiliary = $event"
      />
    </div>
    <!-- Data Status -->
    <div v-if="store.error" class="am-flex am-align-items-center am-gap-12" role="alert">
      <span>{{ store.error }}</span
      ><AmButtonAction priority="secondary" @click="retry">{{ t('pricing.retry') }}</AmButtonAction>
    </div>
    <RateCalendarSkeleton
      v-if="initialLoading || (store.loading && !store.data)"
      :mobile="mobile"
      :days="dayCount"
      :rows="visibleTypes.length || 3"
      :preferences="store.preferences"
    />
    <PageEmptyState
      v-if="
        !initialLoading &&
        !store.loading &&
        !store.error &&
        (!store.plans.length || !visibleTypes.length)
      "
      :title="t('pricing.noData')"
      :subtitle="t('pricing.noDataDescription')"
    />
    <!-- /Data Status -->
    <template v-if="store.data && visibleTypes.length">
      <RateMobileList
        v-if="mobile && !inlineCell"
        :data="store.data"
        :type-id="mobileTypeId"
        :preferences="store.preferences"
        @edit="openCell"
      />
      <RateCalendarGrid
        v-else
        :data="store.data"
        :types="visibleTypes"
        :dates="dates"
        :preferences="store.preferences"
        :inline-key="
          inlineCell ? rateCellKey(inlineCell.accommodation_type_id, inlineCell.date) : undefined
        "
        @edit="openCell"
        @inline="openInline"
      >
        <template v-if="inlineCell" #inline
          ><RateInlineEditor
            ref="inlineEditor"
            :property-id="propertyId"
            :cell="inlineCell"
            :currency="store.data.currency"
            :timezone="timezone"
            :hide-actions="!!auxiliary || !!pendingNavigation"
            :type-name="
              store.types.find((type) => type.id === inlineCell?.accommodation_type_id)?.name ?? ''
            "
            @close="inlineCell = null"
            @saved="saved"
            @stale="refresh"
        /></template>
      </RateCalendarGrid>
    </template>
  </div>
  <!-- /Rate Calendar -->

  <!-- Editors and Views -->
  <Teleport to="body">
    <!-- Unsaved Inline Edit -->
    <AmDialog
      v-if="pendingNavigation"
      :model-value="true"
      :title="t('pricing.discardTitle')"
      width="475"
      :show-close="!mobile"
      @update:model-value="keepEditing"
    >
      <div class="regular-14">{{ t('pricing.discardDescription') }}</div>
      <template #footer>
        <AmButtonAction @click="keepEditing">{{ t('pricing.keepEditing') }}</AmButtonAction>
        <AmButtonAction priority="secondary" type="border" @click="discardInlineEdit">{{
          t('pricing.discard')
        }}</AmButtonAction>
      </template>
    </AmDialog>
    <!-- /Unsaved Inline Edit -->
    <RateEditorDialog
      v-if="editCell && store.data"
      :property-id="propertyId"
      :data="store.data"
      :plans="store.plans"
      :types="store.types"
      :cell="editCell"
      :mobile="mobile"
      @close="editCell = null"
      @saved="saved"
      @stale="refresh"
    />
    <RateViewDialog
      v-if="auxiliary === 'settings' || auxiliary === 'legend'"
      :mode="auxiliary"
      :mobile="mobile"
      :preferences="store.preferences"
      :save-preferences="store.savePreferences"
      @close="auxiliary = null"
      @saved="preferencesSaved"
    />
  </Teleport>
  <!-- /Editors and Views -->
</template>
<script setup lang="ts">
import { DateTime } from 'luxon'
import { useMediaQuery } from '@vueuse/core'
import { AmMessage } from 'amelia-booking-ui'
import type { RateCalendarCell } from '@ameliastay/shared'
import { useRateStore } from '@admin/stores/pages/pricing/rateStore'
import { rateDays, addRateDays, rateCellKey } from './rateCalendar'
import { useRateEditNavigation } from './useRateEditNavigation'
import { readRateCalendarContext } from './rateCalendarRoute'
import RateToolbar from './_components/RateToolbar.vue'
import RateCalendarGrid from './_components/RateCalendarGrid.vue'
import RateCalendarSkeleton from './_components/RateCalendarSkeleton.vue'
import RateMobileList from './_components/RateMobileList.vue'
import RateEditorDialog from './_components/RateEditorDialog.vue'
import RateInlineEditor from './_components/RateInlineEditor.vue'
import RateViewDialog from './_components/RateViewDialog.vue'
const { t, locale } = useI18n()
const store = useRateStore()
const windowSettings = useWindowSettingsStore()
const mobile = useMediaQuery('(max-width: 767px)')
const route = useRoute()
const planId = shallowRef(0)
const typeIds = ref<number[]>([])
const mobileTypeId = shallowRef(0)
const anchor = shallowRef('')
const inlineCell = ref<RateCalendarCell | null>(null)
const inlineEditor = ref<InstanceType<typeof RateInlineEditor>>()
const {
  pending: pendingNavigation,
  run: changeCalendarView,
  confirm: confirmRouteChange,
  keepEditing,
  discard: discardInlineEdit,
} = useRateEditNavigation({
  state: () =>
    inlineCell.value
      ? { dirty: inlineEditor.value?.dirty ?? false, locked: inlineEditor.value?.locked ?? true }
      : null,
  close: () => {
    inlineCell.value = null
  },
  blocked: () => AmMessage({ message: t('pricing.finishInlineSave'), type: 'warning' }),
})
const editCell = ref<RateCalendarCell | null>(null)
const auxiliary = shallowRef<'settings' | 'legend' | null>(null)
const ready = shallowRef(false)
const propertyId = computed(() => windowSettings.windowSettings.currentProperty?.id ?? 0)
const routeContext = computed(() => readRateCalendarContext(route.query, propertyId.value))
const routeContextKey = computed(() => JSON.stringify(routeContext.value))
const initialLoading = computed(() => !!propertyId.value && !ready.value && !store.error)
const timezone = computed(
  () => store.data?.timezone ?? windowSettings.windowSettings.currentProperty?.timezone ?? 'UTC',
)
const dayCount = computed(() => (mobile.value && !inlineCell.value ? 7 : 14))
const through = computed(() => (anchor.value ? addRateDays(anchor.value, dayCount.value - 1) : ''))
const dates = computed(() => (anchor.value ? rateDays(anchor.value, through.value) : []))
const visibleTypes = computed(() =>
  store.types.filter((type) =>
    mobile.value && !inlineCell.value
      ? type.id === mobileTypeId.value
      : !typeIds.value.length || typeIds.value.includes(type.id),
  ),
)
const rangeLabel = computed(() =>
  anchor.value
    ? `${DateTime.fromISO(anchor.value).setLocale(locale.value.replace('_', '-')).toFormat('LLL d')} – ${DateTime.fromISO(through.value).setLocale(locale.value.replace('_', '-')).toFormat('LLL d, yyyy')}`
    : '',
)
watch(
  [planId, typeIds, mobileTypeId, anchor, dayCount],
  () => {
    if (ready.value) {
      if (!editCell.value && !inlineCell.value) store.data = null
      void refresh()
    }
  },
  { deep: true },
)
watch(routeContextKey, () => {
  if (ready.value) applyRouteContext()
})
onBeforeRouteUpdate((to) => {
  const nextContextKey = JSON.stringify(readRateCalendarContext(to.query, propertyId.value))
  return nextContextKey === routeContextKey.value ? true : confirmRouteChange()
})
onMounted(async () => {
  await initialize()
})
onBeforeUnmount(keepEditing)
const initialize = async () => {
  if (!propertyId.value) return
  ready.value = false
  await store.initialize(propertyId.value)
  applyRouteContext()
  await nextTick()
  ready.value = true
  await refresh()
}
const applyRouteContext = () => {
  const context = routeContext.value
  planId.value =
    store.plans.find((plan) => plan.id === context.planId)?.id ??
    store.plans.find((plan) => plan.status === 'active' && !plan.parent_rate_plan_id)?.id ??
    store.plans[0]?.id ??
    0
  typeIds.value = context.typeIds.filter((id) => store.types.some((type) => type.id === id))
  mobileTypeId.value = typeIds.value[0] ?? store.types[0]?.id ?? 0
  anchor.value = context.startDate ?? DateTime.now().setZone(timezone.value).toISODate()!
}
const refresh = async () => {
  if (!planId.value || !anchor.value) return false
  return await store.load(propertyId.value, {
    start_date: anchor.value,
    end_date: through.value,
    rate_plan_ids: [planId.value],
    accommodation_type_ids: visibleTypes.value.map((type) => type.id),
    include_occupancy: store.preferences.occupancy_percentage,
  })
}
const retry = () => {
  if (!store.plans.length) void initialize()
  else void refresh()
}
const navigate = (direction: number) => {
  changeCalendarView(() => {
    anchor.value = addRateDays(anchor.value, direction * dayCount.value)
  })
}
const changePlan = (value: number) => {
  if (value !== planId.value)
    changeCalendarView(() => {
      planId.value = value
    })
}
const changeTypes = (value: number[]) => {
  changeCalendarView(() => {
    typeIds.value = value
  })
}
const changeMobileType = (value: number) => {
  if (value !== mobileTypeId.value)
    changeCalendarView(() => {
      mobileTypeId.value = value
    })
}
const changeAnchor = (value: string) => {
  if (value !== anchor.value)
    changeCalendarView(() => {
      anchor.value = value
    })
}
const openCell = (cell: RateCalendarCell) => {
  if (!cell.editable) return
  changeCalendarView(() => {
    editCell.value = cell
  })
}
const openInline = (cell: RateCalendarCell) => {
  if (cell.parent_rate_plan_id) openCell(cell)
  else {
    changeCalendarView(() => {
      inlineCell.value = cell
    })
  }
}
const saved = async () => {
  editCell.value = null
  inlineCell.value = null
  if (!(await refresh())) AmMessage({ message: t('pricing.refreshFailed'), type: 'warning' })
}
const preferencesSaved = () => {
  auxiliary.value = null
  void refresh()
}
</script>
<style scoped lang="scss">
.amst-rate-calendar {
  container-type: inline-size;
  container-name: rate-calendar;
  min-width: 0;
  // Mobile
  @include mobile-only {
    gap: 16px;
  }
  // Toolbar
  &__toolbar {
    border: 0;
    margin: 0;
    padding: 0;
    min-width: 0;
  }
}
</style>
