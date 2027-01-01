<template>
  <!-- Personal Calendar Settings Dialog -->
  <AmDialog
    v-model="visible"
    class="amst-calendar-personal-settings-dialog"
    :title="t('calendar.personalSettings.title')"
    :subtitle="t('calendar.personalSettings.subtitle')"
    width="600"
    show-close
    destroy-on-close
    @closed="resetDraft"
  >
    <div class="amst-calendar-personal-settings">
      <AmTabs v-model="activeTab" type="" full-width>
        <!-- Display -->
        <AmTabPane name="display" :label="t('calendar.personalSettings.tabs.display')">
          <div class="am-flex am-flex-direction-column am-gap-20">
            <section class="am-flex am-flex-direction-column am-gap-16">
              <h3 class="amst-calendar-personal-settings__section-title medium-16">
                {{ t('calendar.personalSettings.display.statistics') }}
              </h3>
              <AmSwitch
                v-model="draft.occupancy_percentage"
                text-position="left"
                text-size="small"
                :title="t('calendar.personalSettings.display.occupancyPercentage')"
                :description="t('calendar.personalSettings.display.occupancyPercentageDescription')"
              />
              <AmSwitch
                v-model="draft.room_type_availability"
                text-position="left"
                text-size="small"
                :title="t('calendar.personalSettings.display.roomTypeAvailability')"
                :description="
                  t('calendar.personalSettings.display.roomTypeAvailabilityDescription')
                "
              />
              <AmSwitch
                v-model="draft.base_room_rate"
                text-position="left"
                text-size="small"
                :title="t('calendar.personalSettings.display.baseRoomRate')"
                :description="t('calendar.personalSettings.display.baseRoomRateDescription')"
              />
            </section>

            <div class="amst-calendar-personal-settings__divider" />

            <section class="am-flex am-flex-direction-column am-gap-16">
              <h3 class="amst-calendar-personal-settings__section-title medium-16">
                {{ t('calendar.personalSettings.display.bookingBars') }}
              </h3>
              <AmSwitch
                v-model="draft.booking_source_icon"
                text-position="left"
                text-size="small"
                :title="t('calendar.personalSettings.display.bookingSourceIcon')"
                :description="t('calendar.personalSettings.display.bookingSourceIconDescription')"
              />
              <AmSwitch
                v-model="draft.stay_length"
                text-position="left"
                text-size="small"
                :title="t('calendar.personalSettings.display.stayLength')"
                :description="t('calendar.personalSettings.display.stayLengthDescription')"
              />
            </section>
          </div>
        </AmTabPane>
        <!-- /Display -->

        <!-- Appearance -->
        <AmTabPane name="appearance" :label="t('calendar.personalSettings.tabs.appearance')">
          <div class="am-flex am-flex-direction-column am-gap-20">
            <section class="am-flex am-flex-direction-column am-gap-16">
              <h3 class="amst-calendar-personal-settings__section-title medium-16">
                {{ t('calendar.personalSettings.appearance.calendarLayout') }}
              </h3>
              <AmFormItem
                :label="t('calendar.personalSettings.appearance.defaultRange')"
                force-has-value
              >
                <AmSelect v-model="draft.default_range" full-width>
                  <AmOption
                    v-for="option in rangeOptions"
                    :key="option.value"
                    :value="option.value"
                    :label="option.label"
                  />
                </AmSelect>
              </AmFormItem>
            </section>

            <div class="amst-calendar-personal-settings__divider" />

            <section class="am-flex am-flex-direction-column am-gap-16">
              <h3 class="amst-calendar-personal-settings__section-title medium-16">
                {{ t('calendar.personalSettings.appearance.visualHighlights') }}
              </h3>
              <AmSwitch
                v-model="draft.highlight_today"
                text-position="left"
                text-size="small"
                :title="t('calendar.personalSettings.appearance.highlightToday')"
                :description="t('calendar.personalSettings.appearance.highlightTodayDescription')"
              />
              <AmSwitch
                v-model="draft.highlight_weekends"
                text-position="left"
                text-size="small"
                :title="t('calendar.personalSettings.appearance.highlightWeekends')"
                :description="
                  t('calendar.personalSettings.appearance.highlightWeekendsDescription')
                "
              />
            </section>
          </div>
        </AmTabPane>
        <!-- /Appearance -->

        <!-- Behavior -->
        <AmTabPane name="behavior" :label="t('calendar.personalSettings.tabs.behavior')">
          <div class="am-flex am-flex-direction-column am-gap-20">
            <section class="am-flex am-flex-direction-column am-gap-16">
              <h3 class="amst-calendar-personal-settings__section-title medium-16">
                {{ t('calendar.personalSettings.behavior.rememberView') }}
              </h3>
              <AmSwitch
                v-model="draft.remember_status_filters"
                text-position="left"
                text-size="small"
                :title="t('calendar.personalSettings.behavior.rememberStatusFilters')"
                :description="
                  t('calendar.personalSettings.behavior.rememberStatusFiltersDescription')
                "
              />
              <AmSwitch
                v-model="draft.remember_expanded_room_types"
                text-position="left"
                text-size="small"
                :title="t('calendar.personalSettings.behavior.rememberExpandedRoomTypes')"
                :description="
                  t('calendar.personalSettings.behavior.rememberExpandedRoomTypesDescription')
                "
              />
            </section>

            <div class="amst-calendar-personal-settings__divider" />

            <section class="am-flex am-flex-direction-column am-gap-16">
              <h3 class="amst-calendar-personal-settings__section-title medium-16">
                {{ t('calendar.personalSettings.behavior.keyboardShortcuts') }}
              </h3>
              <AmSwitch
                v-model="draft.keyboard_shortcuts"
                text-position="left"
                text-size="small"
                :title="t('calendar.personalSettings.behavior.enableKeyboardShortcuts')"
                :description="
                  t('calendar.personalSettings.behavior.enableKeyboardShortcutsDescription')
                "
              />
              <dl
                class="amst-calendar-personal-settings__shortcuts am-flex am-flex-direction-column am-gap-8 am-p-12"
                :class="{ 'is-disabled': !draft.keyboard_shortcuts }"
              >
                <div v-for="shortcut in shortcuts" :key="shortcut.key" class="am-flex am-gap-12">
                  <dt class="regular-12 text-secondary">{{ shortcut.label }}</dt>
                  <dd class="medium-12">{{ shortcut.key }}</dd>
                </div>
              </dl>
            </section>
          </div>
        </AmTabPane>
        <!-- /Behavior -->
      </AmTabs>
    </div>

    <!-- Footer -->
    <template #footer>
      <AmButtonAction priority="secondary" type="border" :disabled="props.saving" @click="cancel">
        {{ t('common.cancel') }}
      </AmButtonAction>
      <AmButtonAction :disabled="!isDirty || props.saving" :loading="props.saving" @click="save">
        {{ t('calendar.personalSettings.saveChanges') }}
      </AmButtonAction>
    </template>
    <!-- /Footer -->
  </AmDialog>
  <!-- /Personal Calendar Settings Dialog -->
</template>

<script setup lang="ts">
import { DEFAULT_CALENDAR_PREFERENCES } from '@ameliastay/shared'
import type { CalendarPreferences, CalendarRange } from '@ameliastay/shared'

type PersonalSettingsTab = 'display' | 'appearance' | 'behavior'

const props = defineProps<{
  modelValue: boolean
  preferences: CalendarPreferences
  saving?: boolean
}>()

const emit = defineEmits<{
  save: [preferences: CalendarPreferences]
  'update:modelValue': [value: boolean]
}>()

const { t } = useI18n()
const activeTab = shallowRef<PersonalSettingsTab>('display')
const draft = reactive<CalendarPreferences>({
  ...props.preferences,
  base_rate_plan_ids: { ...props.preferences.base_rate_plan_ids },
})

const visible = computed({
  get: () => props.modelValue,
  set: (value: boolean) => {
    if (!value && props.saving) return

    emit('update:modelValue', value)
  },
})
const isDirty = computed(() =>
  (Object.keys(DEFAULT_CALENDAR_PREFERENCES) as Array<keyof CalendarPreferences>).some(
    (key) => key !== 'base_rate_plan_ids' && draft[key] !== props.preferences[key],
  ),
)
const rangeOptions = computed(() => [
  { value: 'four_days' satisfies CalendarRange, label: t('calendar.scales.fourDays') },
  { value: 'one_week' satisfies CalendarRange, label: t('calendar.scales.oneWeek') },
  { value: 'two_weeks' satisfies CalendarRange, label: t('calendar.scales.twoWeeks') },
  { value: 'three_weeks' satisfies CalendarRange, label: t('calendar.scales.threeWeeks') },
])
const shortcuts = computed(() => [
  { label: t('calendar.personalSettings.behavior.searchReservations'), key: '/' },
  { label: t('calendar.personalSettings.behavior.nextResult'), key: 'Enter' },
  { label: t('calendar.personalSettings.behavior.previousResult'), key: 'Shift + Enter' },
  { label: t('calendar.personalSettings.behavior.dismissSearch'), key: 'Esc' },
])

watch(
  () => props.modelValue,
  (isVisible) => {
    if (!isVisible) return

    resetDraft()
    activeTab.value = 'display'
  },
)

const copySettings = (source: CalendarPreferences, target: CalendarPreferences) => {
  Object.assign(target, source, { base_rate_plan_ids: { ...source.base_rate_plan_ids } })
}

const resetDraft = () => {
  copySettings(props.preferences, draft)
}

const cancel = () => {
  visible.value = false
}

const save = () => {
  if (!isDirty.value || props.saving) return

  emit('save', { ...draft, base_rate_plan_ids: { ...props.preferences.base_rate_plan_ids } })
}
</script>

<style scoped lang="scss">
.amst-calendar-personal-settings {
  min-width: 0;

  // Switches
  :deep(.am-switch.text-position-left) {
    justify-content: space-between;
  }

  // Tabs
  :deep(.am-tabs.am-standard-mode) {
    overflow: visible;

    .el-tabs__header {
      width: 100%;
      margin-bottom: 20px;
    }
  }

  &__section-title,
  &__shortcuts,
  &__shortcuts dd {
    margin: 0;
  }

  &__divider {
    height: 1px;
    margin: 4px 0;
    background: var(--theme-divider);
  }

  &__shortcuts {
    border-radius: 8px;
    background: var(--map-base-danube-fill--3);

    &.is-disabled {
      opacity: 0.5;
    }

    div {
      justify-content: space-between;
    }

    dd {
      color: var(--map-base-yankees-text-0);
      white-space: nowrap;
    }
  }
}
</style>
