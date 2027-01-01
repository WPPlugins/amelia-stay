<template>
  <!-- General -->
  <AmForm
    ref="sectionRef"
    class="amst-settings-general am-flex am-flex-direction-column am-gap-24"
    @submit.prevent
  >
    <!-- Price Format -->
    <SettingsCard
      :title="t('settings.general.priceFormat')"
      :description="t('settings.general.priceFormatDescription')"
    >
      <div class="amst-settings-general__row">
        <AmFormItem
          :label="t('settings.general.symbolPosition')"
          :error="store.errors.general.symbolPosition"
        >
          <AmSelect
            :model-value="form.symbolPosition"
            full-width
            @update:model-value="store.setField('general', 'symbolPosition', $event)"
          >
            <AmOption
              v-for="option in symbolOptions"
              :key="option.value"
              :value="option.value"
              :label="option.label"
            />
          </AmSelect>
        </AmFormItem>
        <AmFormItem
          :label="t('settings.general.decimalPlaces')"
          :error="store.errors.general.decimalPlaces"
        >
          <AmInputNumber
            :model-value="form.decimalPlaces"
            :min="0"
            :max="4"
            :step="1"
            :precision="0"
            full-width
            @update:model-value="store.setField('general', 'decimalPlaces', $event)"
          />
        </AmFormItem>
      </div>
      <div class="amst-settings-general__row">
        <AmFormItem
          :label="t('settings.general.decimalSeparator')"
          :error="store.errors.general.decimalSeparator"
        >
          <AmSelect
            :model-value="form.decimalSeparator"
            full-width
            @update:model-value="store.setField('general', 'decimalSeparator', $event)"
          >
            <AmOption
              v-for="separator in PRICE_DECIMAL_SEPARATORS"
              :key="separator"
              :value="separator"
              :label="
                t(
                  separator === '.'
                    ? 'settings.general.decimalDot'
                    : 'settings.general.decimalComma',
                )
              "
            />
          </AmSelect>
        </AmFormItem>
        <AmFormItem
          :label="t('settings.general.thousandSeparator')"
          :error="store.errors.general.thousandSeparator"
        >
          <AmSelect
            :model-value="form.thousandSeparator"
            full-width
            @update:model-value="store.setField('general', 'thousandSeparator', $event)"
          >
            <AmOption
              v-for="separator in PRICE_THOUSAND_SEPARATORS"
              :key="separator"
              :value="separator"
              :label="t(thousandLabels[separator])"
            />
          </AmSelect>
        </AmFormItem>
      </div>
      <AmFormItem
        show-info
        info-type="info"
        :info-text="t('settings.general.preview', { prices: preview })"
      />
    </SettingsCard>
    <!-- /Price Format -->
    <!-- Room Size -->
    <SettingsCard
      :title="t('settings.general.roomSizeUnit')"
      :description="t('settings.general.roomSizeDescription')"
    >
      <AmFormItem :error="store.errors.general.roomSizeUnit">
        <AmSegmented
          :model-value="form.roomSizeUnit"
          :options="roomSizeOptions"
          variant="d"
          full-width
          :aria-label="t('settings.general.roomSizeUnit')"
          @update:model-value="store.setField('general', 'roomSizeUnit', $event)"
        />
      </AmFormItem>
    </SettingsCard>
    <!-- /Room Size -->
    <!-- Usage Tracking: only an administrator decides for the site -->
    <SettingsCard
      v-if="windowSettings.usageTracking?.canManage"
      :title="t('settings.general.usageTracking')"
      :description="t('settings.general.usageTrackingDescription')"
    >
      <AmFormItem :error="store.errors.general.usageTrackingEnabled">
        <AmSwitch
          :model-value="form.usageTrackingEnabled"
          :title="t('settings.general.usageTrackingToggle')"
          :description="t('settings.general.usageTrackingToggleHint')"
          @update:model-value="store.setField('general', 'usageTrackingEnabled', $event)"
        />
      </AmFormItem>
      <AmAlert type="info" full-width>
        <template #description>
          <div class="am-flex am-align-items-center am-gap-12">
            <AmIcon
              name="info"
              size="l"
              outer-size="16px"
              color="var(--map-base-danube-symbol-2)"
              class="am-flex-shrink-0"
            />
            <p class="am-m-0 regular-12">
              {{ t('settings.general.usageTrackingNote') }}
              {{ ' ' }}
              <a
                :href="USAGE_TRACKING_PRIVACY_POLICY_URL"
                target="_blank"
                rel="noopener noreferrer"
                class="amst-settings-general__privacy-link"
              >
                {{ t('settings.general.usageTrackingPrivacy') }}
              </a>
            </p>
          </div>
        </template>
      </AmAlert>
    </SettingsCard>
    <!-- /Usage Tracking -->
    <!-- Property Note -->
    <AmAlert
      :title="t('settings.general.propertyNoteTitle')"
      :description="t('settings.general.propertyNote')"
      full-width
    />
    <!-- /Property Note -->
  </AmForm>
  <!-- /General -->
</template>
<script setup lang="ts">
import { useElementSize } from '@vueuse/core'
import {
  formatPrice,
  PRICE_DECIMAL_SEPARATORS,
  PRICE_THOUSAND_SEPARATORS,
  PRICE_SYMBOL_POSITIONS,
  DEFAULT_PRICE_FORMAT,
} from '@ameliastay/shared'
import { USAGE_TRACKING_PRIVACY_POLICY_URL } from '@admin/constants/links'
import SettingsCard from '../../_components/SettingsCard.vue'

const { t } = useI18n()
const store = useSettingsStore()
const { windowSettings } = storeToRefs(useWindowSettingsStore())
const thousandLabels = {
  ',': 'settings.general.thousandComma',
  '.': 'settings.general.thousandDot',
  ' ': 'settings.general.thousandSpace',
}
const sectionRef = useTemplateRef('sectionRef')
const { width } = useElementSize(sectionRef)
const form = computed(() => store.forms.general)
const currency = computed(() => windowSettings.value.currentProperty?.baseCurrency || '')
const preview = computed(() =>
  [1234.5, 12, 0.5].map((amount) => formatPrice(amount, currency.value, form.value)).join(' · '),
)
const symbolOptions = computed(() =>
  PRICE_SYMBOL_POSITIONS.map((value) => ({
    value,
    label: t(`settings.general.symbolPositions.${value}`, {
      example: formatPrice(100, currency.value || 'EUR', {
        ...DEFAULT_PRICE_FORMAT,
        decimalPlaces: 0,
        symbolPosition: value,
      }),
    }),
  })),
)
// Same width as the container query below.
const isNarrow = computed(() => width.value < 440)
const roomSizeOptions = computed(() => [
  {
    value: 'sqm',
    label: t(isNarrow.value ? 'settings.general.sqmShort' : 'settings.general.sqm'),
  },
  {
    value: 'sqft',
    label: t(isNarrow.value ? 'settings.general.sqftShort' : 'settings.general.sqft'),
  },
])
</script>
<style scoped lang="scss">
.amst-settings-general {
  container-type: inline-size;
  // Rows
  &__row {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: 16px 12px;
  }
  // Wide Content
  @container (min-width: 440px) {
    &__row {
      grid-template-columns: repeat(2, minmax(0, 1fr));
    }
  }
  // Links: the brand link colour of the admin's other text links
  &__privacy-link {
    color: var(--map-brand-primary-symbol-0);
    text-decoration: underline;
  }
}
</style>
