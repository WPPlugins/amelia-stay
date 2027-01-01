<template>
  <FormSection>
    <div class="amst-welcome-property">
      <!-- Type -->
      <div
        class="amst-welcome-property__wide am-flex am-flex-direction-column am-gap-8"
        role="radiogroup"
        :aria-label="t('welcome.fields.propertyType')"
      >
        <span class="medium-12">{{ t('welcome.fields.propertyType') }}</span>
        <div class="amst-welcome-property__types">
          <button
            v-for="(type, index) in MANUAL_PROPERTY_TYPES"
            :key="type"
            ref="typeOptions"
            type="button"
            role="radio"
            :tabindex="tabIndexOf(type)"
            @keydown="onKeydown($event, index)"
            class="amst-welcome-property__type am-flex am-align-items-center am-gap-8"
            :class="{ 'amst-welcome-property__type--selected': form.property.type === type }"
            :aria-checked="form.property.type === type"
            @click="store.setPropertyType(type)"
          >
            <AmIcon
              v-if="form.property.type === type"
              name="check-circle"
              size="s"
              color="var(--map-brand-primary-symbol-0)"
            />
            <span class="medium-14">{{ t(`welcome.propertyTypes.${type}`) }}</span>
          </button>
        </div>
        <span
          v-if="store.infoFor('property.type').showInfo"
          class="amst-welcome-property__error regular-12"
          role="alert"
        >
          {{ store.infoFor('property.type').infoText }}
        </span>
      </div>
      <!-- /Type -->

      <!-- Name -->
      <AmFormItem
        class="amst-welcome-property__wide"
        :label="t('welcome.fields.propertyName')"
        v-bind="store.infoFor('property.name')"
      >
        <AmInput v-model="form.property.name" :maxlength="MANUAL_LIMITS.propertyName" />
      </AmFormItem>
      <!-- /Name -->

      <!-- Address -->
      <AmFormItem
        class="amst-welcome-property__wide"
        :label="t('welcome.manual.fields.addressOptional')"
        v-bind="store.infoFor('property.address')"
      >
        <AmInput
          v-model="form.property.address"
          :maxlength="MANUAL_LIMITS.address"
          autocomplete="street-address"
        />
      </AmFormItem>
      <!-- /Address -->

      <!-- Currency -->
      <AmFormItem
        class="amst-welcome-property__half"
        :label="t('welcome.fields.currency')"
        v-bind="store.infoFor('property.currency')"
      >
        <AmSelect v-model="form.property.currency" filterable>
          <AmOption
            v-for="currency in currencyList"
            :key="currency.value"
            :value="currency.value"
            :label="currency.label"
          />
        </AmSelect>
      </AmFormItem>
      <!-- /Currency -->

      <!-- Timezone -->
      <AmFormItem
        class="amst-welcome-property__half"
        :label="t('welcome.fields.timezone')"
        v-bind="store.infoFor('property.timezone')"
      >
        <AmSelect v-model="form.property.timezone" filterable @visible-change="loadZoneTimes">
          <AmOption
            v-for="zone in zoneOptions"
            :key="zone.value"
            :value="zone.value"
            :label="zone.label"
          >
            <!-- Zone With Its Current Time -->
            <div
              class="amst-welcome-property__zone am-flex am-align-items-center am-justify-content-between am-gap-12"
            >
              <span class="am-text-cut">{{ zone.label }}</span>
              <span class="regular-12 text-secondary">{{ zoneTimes[zone.value] }}</span>
            </div>
            <!-- /Zone With Its Current Time -->
          </AmOption>
        </AmSelect>
      </AmFormItem>
      <!-- /Timezone -->

      <!-- Country -->
      <AmFormItem
        class="amst-welcome-property__half"
        :label="t('welcome.fields.country')"
        v-bind="store.infoFor('property.country_code')"
      >
        <AmSelect
          :model-value="form.property.country_code"
          filterable
          @update:model-value="store.setCountry($event as string)"
        >
          <AmOption
            v-for="country in countryOptions"
            :key="country.value"
            :value="country.value"
            :label="country.label"
          />
        </AmSelect>
      </AmFormItem>
      <!-- /Country -->

      <!-- Notification Email -->
      <AmFormItem
        class="amst-welcome-property__half"
        :label="t('welcome.fields.notifyEmail')"
        :tooltip="t('welcome.manual.fields.notifyEmailHint')"
        v-bind="store.infoFor('property.notification_email')"
      >
        <AmInput
          v-model="form.property.notification_email"
          type="email"
          :maxlength="MANUAL_LIMITS.email"
          autocomplete="email"
        />
      </AmFormItem>
      <!-- /Notification Email -->
    </div>
  </FormSection>
</template>

<script setup lang="ts">
import { currencyOptions, timeInZone } from '@admin/utils/pages/welcome/utilWelcomeForm'
import { propertyZoneOptions } from '@admin/utils/pages/welcome/utilWelcomeCountry'
import FormSection from '@admin/components/form/FormSection.vue'
import { useWelcomeManualStore } from '@admin/stores/pages/welcome/welcomeManualStore'
import { useRadioGroupKeys } from '@admin/composables/useRadioGroupKeys'
import { MANUAL_LIMITS, MANUAL_PROPERTY_TYPES } from '../welcomeManualForm'

const { t, locale } = useI18n()
const { getCountryOptions } = utilCountry()
const store = useWelcomeManualStore()
const { form } = storeToRefs(store)
const { windowSettings } = storeToRefs(useWindowSettingsStore())

const typeOptions = useTemplateRef<HTMLButtonElement[]>('typeOptions')

const { tabIndexOf, onKeydown } = useRadioGroupKeys(
  typeOptions,
  MANUAL_PROPERTY_TYPES,
  () => form.value.property.type,
  store.setPropertyType,
)

/** The time it is now in each zone, shown beside it in the list to tell the zones apart. */
const zoneTimes = ref<Record<string, string>>({})

const countryOptions = computed(() => getCountryOptions(locale.value.split('_')[0]))
const currencyList = computed(() => currencyOptions(locale.value))
const zoneOptions = computed(() =>
  propertyZoneOptions(
    form.value.property.country_code,
    form.value.property.timezone,
    windowSettings.value.timeZoneCountries,
  ),
)

/** Read when the list opens, so the times are current and a closed list costs nothing. */
const loadZoneTimes = (isOpen: boolean) => {
  if (!isOpen) {
    return
  }

  const now = new Date()

  zoneTimes.value = Object.fromEntries(
    zoneOptions.value.map((zone) => [zone.value, timeInZone(zone.value, now)]),
  )
}
</script>

<style scoped lang="scss">
// Property Step
.amst-welcome-property {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  // More room between lines than between columns: each field's label sits on its top border
  gap: 24px 16px;

  // Mobile
  @container (max-width: 640px) {
    grid-template-columns: minmax(0, 1fr);
  }

  // Wide: a field across the section
  &__wide {
    grid-column: 1 / -1;
  }

  // Half: two fields per line
  &__half {
    grid-column: span 1;

    // Mobile
    @container (max-width: 640px) {
      grid-column: 1 / -1;
    }
  }

  // Types
  &__types {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 8px;

    // Mobile
    @container (max-width: 640px) {
      grid-template-columns: minmax(0, 1fr);
    }
  }

  // Type
  &__type {
    padding: 12px 16px;
    border: 1px solid var(--theme-divider);
    border-radius: 8px;
    background: var(--theme-ground-level-1-foreground);
    color: inherit;
    cursor: pointer;
    text-align: left;

    // Selected
    &--selected {
      border-color: var(--map-brand-primary-stroke-0);
      background: var(--theme-main-brand-o5);
    }

    // Focus: the keyboard's place in the group
    &:focus-visible {
      border-color: var(--map-brand-primary-stroke-0);
      outline: none;
      box-shadow: 0 0 0 1px var(--map-brand-primary-stroke-0);
    }
  }

  // Error: under the type cards
  &__error {
    color: var(--map-status-error-fill-3);
  }

  // Zone: a time zone option, its current time at the far end
  &__zone {
    width: 100%;
  }
}
</style>
