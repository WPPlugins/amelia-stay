<template>
  <div class="amst-welcome-ai-fields">
    <!-- Property Name -->
    <AmFormItem
      class="amst-welcome-ai-fields__wide"
      :label="t('welcome.fields.propertyName')"
      :show-info="!local.name.trim()"
      :info-text="t('welcome.validation.required')"
      info-type="error"
    >
      <AmInput
        v-model="local.name"
        :maxlength="PROPERTY_NAME_MAX"
        :aria-invalid="!local.name.trim() || undefined"
        :aria-describedby="local.name.trim() ? undefined : `${fieldId}-name`"
      />
      <WelcomeAiFieldError
        v-if="!local.name.trim()"
        :id="`${fieldId}-name`"
        :text="t('welcome.validation.required')"
      />
    </AmFormItem>
    <!-- /Property Name -->

    <!-- Property Type: a new type replaces the suggested rooms, prices and taxes -->
    <AmFormItem class="amst-welcome-ai-fields__wide" :label="t('welcome.fields.propertyType')">
      <AmSelect
        :model-value="local.type"
        @update:model-value="askType($event as AiSetupPropertyType)"
      >
        <AmOption
          v-for="type in PROPERTY_TYPES"
          :key="type"
          :value="type"
          :label="t(`welcome.propertyTypes.${type}`)"
        />
      </AmSelect>
    </AmFormItem>
    <div v-if="pendingType" class="amst-welcome-ai-fields__wide amst-welcome-ai-fields__confirm">
      <span class="regular-12">{{ t('welcome.ai.card.typeChangeWarning') }}</span>
      <div class="am-flex am-gap-8">
        <AmButtonAction size="xs" priority="secondary" @click="pendingType = null">
          {{ t('welcome.ai.cancel') }}
        </AmButtonAction>
        <AmButtonAction size="xs" @click="confirmType">
          {{ t('welcome.ai.card.typeChangeConfirm') }}
        </AmButtonAction>
      </div>
    </div>
    <!-- /Property Type -->

    <!-- Address -->
    <AmFormItem
      class="amst-welcome-ai-fields__wide"
      :label="t('welcome.fields.address')"
      :show-info="!local.address.trim()"
      :info-text="t('welcome.validation.required')"
      info-type="error"
    >
      <AmInput
        v-model="local.address"
        :maxlength="PROPERTY_ADDRESS_MAX"
        autocomplete="address-line1"
        :aria-invalid="!local.address.trim() || undefined"
        :aria-describedby="local.address.trim() ? undefined : `${fieldId}-address`"
      />
      <WelcomeAiFieldError
        v-if="!local.address.trim()"
        :id="`${fieldId}-address`"
        :text="t('welcome.validation.required')"
      />
    </AmFormItem>
    <AmFormItem
      :label="t('welcome.fields.city')"
      :show-info="!local.city.trim()"
      :info-text="t('welcome.validation.required')"
      info-type="error"
    >
      <AmInput
        v-model="local.city"
        :maxlength="PROPERTY_CITY_MAX"
        autocomplete="address-level2"
        :aria-invalid="!local.city.trim() || undefined"
        :aria-describedby="local.city.trim() ? undefined : `${fieldId}-city`"
      />
      <WelcomeAiFieldError
        v-if="!local.city.trim()"
        :id="`${fieldId}-city`"
        :text="t('welcome.validation.required')"
      />
    </AmFormItem>
    <AmFormItem
      :label="t('welcome.fields.country')"
      :show-info="!local.country_code"
      :info-text="t('welcome.validation.required')"
      info-type="error"
    >
      <AmSelect
        :model-value="local.country_code"
        filterable
        @update:model-value="pickCountry($event as string)"
      >
        <AmOption
          v-for="country in countryOptions"
          :key="country.value"
          :value="country.value"
          :label="country.label"
        />
      </AmSelect>
    </AmFormItem>
    <!-- /Address -->

    <!-- Time Zone & Currency: long values, a line each -->
    <AmFormItem
      class="amst-welcome-ai-fields__wide"
      :label="t('welcome.fields.timezone')"
      :show-info="!local.timezone"
      :info-text="t('welcome.validation.required')"
      info-type="error"
    >
      <AmSelect v-model="local.timezone" filterable>
        <AmOption
          v-for="zone in zoneOptions"
          :key="zone.value"
          :value="zone.value"
          :label="zone.label"
        />
      </AmSelect>
    </AmFormItem>
    <AmFormItem class="amst-welcome-ai-fields__wide" :label="t('welcome.fields.currency')">
      <AmSelect v-model="local.currency" filterable>
        <AmOption
          v-for="currency in currencyList"
          :key="currency.value"
          :value="currency.value"
          :label="currency.label"
        />
      </AmSelect>
    </AmFormItem>
    <!-- /Time Zone & Currency -->

    <!-- Check-in & Check-out -->
    <AmFormItem :label="t('welcome.fields.checkIn')">
      <AmSelect v-model="local.check_in">
        <AmOption v-for="time in TIMES" :key="time.value" :value="time.value" :label="time.label" />
      </AmSelect>
    </AmFormItem>
    <AmFormItem :label="t('welcome.fields.checkOut')">
      <AmSelect v-model="local.check_out">
        <AmOption v-for="time in TIMES" :key="time.value" :value="time.value" :label="time.label" />
      </AmSelect>
    </AmFormItem>
    <!-- /Check-in & Check-out -->
  </div>
</template>

<script setup lang="ts">
import type { AiSetupPropertyType } from '@ameliastay/shared'
import type { WelcomeAiCardEmits, WelcomeAiCardProps } from '@admin/types/welcome'
import { useWelcomeAiCard } from '@admin/composables/useWelcomeAiCard'
import { currencyOptions, timeOptions } from '@admin/utils/pages/welcome/utilWelcomeForm'
import {
  PROPERTY_ADDRESS_MAX,
  PROPERTY_CITY_MAX,
  PROPERTY_NAME_MAX,
  PROPERTY_TYPES,
  isPropertyComplete,
  propertyZoneOptions,
  timeZoneForCountry,
  toPropertyForm,
  toPropertyPatch,
} from './welcomeAiCardProperty'
import WelcomeAiFieldError from './WelcomeAiFieldError.vue'

/** Check-in / check-out choices, every half hour. */
const TIMES = timeOptions()

const props = defineProps<WelcomeAiCardProps>()
const emit = defineEmits<WelcomeAiCardEmits>()

/** Prefix of the ids that tie each field to its error message. */
const fieldId = useId()

const { t, locale } = useI18n()
const { getCountryOptions } = utilCountry()
const { windowSettings } = storeToRefs(useWindowSettingsStore())

/** A different type picked in the select, waiting for the user to confirm the re-seed. */
const pendingType = ref<AiSetupPropertyType | null>(null)

const { local } = useWelcomeAiCard({
  stepId: () => props.stepId,
  source: () => toPropertyForm(props.draft),
  toPatch: toPropertyPatch,
  validate: isPropertyComplete,
  onChange: (patch) => emit('change', patch),
  onValidity: (valid) => emit('validity', valid),
})

const countryOptions = computed(() => getCountryOptions(locale.value.split('_')[0]))
const currencyList = computed(() => currencyOptions(locale.value))
/** While a country with several zones waits for its zone, only that country's are offered. */
const zoneOptions = computed(() =>
  propertyZoneOptions(
    local.value.country_code,
    local.value.timezone,
    windowSettings.value.timeZoneCountries,
  ),
)

/** A country picked by the user brings its time zone along, or asks for one of its own. */
const pickCountry = (countryCode: string) => {
  local.value.country_code = countryCode
  local.value.timezone = timeZoneForCountry(
    countryCode,
    local.value.timezone,
    windowSettings.value.timeZoneCountries,
  )
}

const askType = (type: AiSetupPropertyType) => {
  pendingType.value = type === local.value.type ? null : type
}

const confirmType = () => {
  if (pendingType.value) {
    local.value.type = pendingType.value
  }

  pendingType.value = null
}
</script>

<style scoped lang="scss">
// Card Fields
.amst-welcome-ai-fields {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 18px 12px;

  // Wide: a field across both columns
  &__wide {
    grid-column: 1 / -1;
  }

  // Confirm: the type change, said before it happens
  &__confirm {
    display: flex;
    flex-direction: column;
    gap: 8px;
    padding: 10px 12px;
    border-radius: 8px;
    background: color-mix(in srgb, var(--map-status-warning-symbol-0) 10%, transparent);
  }

  // Narrow panel: one column
  @container ai-step (max-width: 340px) {
    grid-template-columns: minmax(0, 1fr);
  }
}
</style>
