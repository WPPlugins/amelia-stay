<template>
  <!-- View Dialog -->
  <AmDialog
    :model-value="true"
    :title="t(mode === 'settings' ? 'pricing.settingsTitle' : 'pricing.legend')"
    :subtitle="mode === 'settings' ? t('pricing.settingsSubtitle') : null"
    :width="mode === 'settings' ? '600' : '400'"
    :class="{ 'amst-rate-settings-dialog': mode === 'settings' }"
    :show-close="!mobile && !saving"
    :close-on-click-modal="!saving"
    :close-on-press-escape="!saving"
    @update:model-value="emit('close')"
  >
    <div v-if="mode === 'settings'" class="am-flex am-flex-direction-column am-gap-16">
      <strong class="medium-16">{{ t('pricing.display') }}</strong>
      <AmSwitch
        v-for="setting in settings"
        :key="setting.key"
        v-model="draft[setting.key]"
        :disabled="saving"
        text-position="left"
        text-size="small"
        :title="t(`pricing.${setting.title}`)"
        :description="t(`pricing.${setting.description}`)"
      />
      <p v-if="error" role="alert" class="regular-14">{{ error }}</p>
    </div>
    <div v-else class="amst-rate-legend am-flex am-flex-direction-column am-gap-16">
      <section
        v-for="section in legendSections"
        :key="section.title"
        class="am-flex am-flex-direction-column am-gap-12"
      >
        <h3 class="medium-12 text-secondary">{{ t(`pricing.${section.title}`) }}</h3>
        <div
          v-for="item in section.items"
          :key="item.key"
          class="amst-rate-legend__item am-flex am-align-items-stretch am-gap-12"
        >
          <span class="amst-rate-legend__mark medium-12" :class="`is-${item.key}`">{{
            t(`pricing.${item.marker}`, { percent: '+25' })
          }}</span>
          <div class="amst-rate-legend__meaning am-flex am-flex-direction-column am-gap-2">
            <span class="regular-14">{{ t(`pricing.${item.title}`) }}</span>
            <span class="amst-rate-legend__description regular-12 text-secondary">{{
              t(`pricing.${item.description}`)
            }}</span>
          </div>
        </div>
      </section>
    </div>
    <template v-if="mode === 'settings'" #footer
      ><AmButtonAction
        priority="secondary"
        type="border"
        :disabled="saving"
        @click="emit('close')"
        >{{ t('pricing.cancel') }}</AmButtonAction
      ><AmButtonAction :loading="saving" :disabled="!dirty" @click="save">{{
        t('pricing.save')
      }}</AmButtonAction></template
    >
  </AmDialog>
  <!-- /View Dialog -->
</template>
<script setup lang="ts">
import type { RateCalendarPreferences } from '@ameliastay/shared'
import { pricingError } from '../rateCalendar'
const { t } = useI18n()
const props = defineProps<{
  mode: 'legend' | 'settings'
  mobile: boolean
  preferences: RateCalendarPreferences
  savePreferences: (value: RateCalendarPreferences) => Promise<void>
}>()
const emit = defineEmits<{ close: []; saved: [] }>()
const draft = reactive({ ...props.preferences })
const saving = shallowRef(false)
const error = shallowRef('')
const dirty = computed(() => JSON.stringify(draft) !== JSON.stringify(props.preferences))
const settings = [
  { key: 'occupancy_percentage', title: 'occupancy', description: 'occupancyDescription' },
  { key: 'remaining_rooms', title: 'remaining', description: 'remainingDescription' },
  { key: 'length_of_stay', title: 'losSettings', description: 'losDescription' },
] as const
const legendSections = [
  {
    title: 'restrictionsLegend',
    items: [
      { key: 'cta', marker: 'cta', title: 'ctaMeaning', description: 'ctaDescription' },
      { key: 'ctd', marker: 'ctd', title: 'ctdMeaning', description: 'ctdDescription' },
      {
        key: 'stopSell',
        marker: 'stopSell',
        title: 'stopSellMeaning',
        description: 'stopSellDescription',
      },
      {
        key: 'minMax',
        marker: 'minMaxMarker',
        title: 'minMaxMeaning',
        description: 'minMaxDescription',
      },
    ],
  },
  {
    title: 'pricingLegend',
    items: [
      { key: 'dow', marker: 'dow', title: 'dowMeaning', description: 'dowDescription' },
      {
        key: 'derived',
        marker: 'derived',
        title: 'derivedMeaning',
        description: 'derivedDescription',
      },
      {
        key: 'override',
        marker: 'overrideMarker',
        title: 'override',
        description: 'overrideDescription',
      },
      {
        key: 'missing',
        marker: 'missing',
        title: 'missingMeaning',
        description: 'missingDescription',
      },
    ],
  },
]
const save = async () => {
  saving.value = true
  error.value = ''
  try {
    await props.savePreferences({ ...draft })
    emit('saved')
  } catch (caught) {
    error.value = pricingError(caught).message || t('pricing.saveFailed')
  } finally {
    saving.value = false
  }
}
</script>
<style scoped lang="scss">
:deep(.am-switch.text-position-left) {
  justify-content: space-between;
}
.amst-rate-legend {
  // Sections
  h3 {
    margin: 0;
  }
  section + section {
    border-top: 1px solid var(--theme-divider);
    padding-top: 16px;
  }
  // Markers and Descriptions
  &__mark {
    flex: 0 0 88px;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 0 6px;
    box-sizing: border-box;
    text-align: center;
    &.is-cta {
      background: var(--map-status-error-fill--4);
    }
    &.is-ctd {
      background: var(--map-status-warning-fill--4);
    }
    &.is-stopSell {
      background: var(--theme-main-yankees--4);
    }
  }
  &__meaning {
    flex: 1;
    min-width: 0;
  }
  &__description {
    white-space: pre-line;
  }
}
</style>

<style lang="scss">
.amst-rate-settings-dialog.el-dialog {
  // Include the divider in the 72px footer height.
  .el-dialog__footer {
    padding-top: 15px;
  }

  // Include the border in the shared action padding and mobile widths.
  .el-dialog__footer .am-button-action__type__border {
    padding-inline: 23px;
  }
}
</style>
