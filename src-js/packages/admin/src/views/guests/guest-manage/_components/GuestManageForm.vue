<template>
  <!-- Guest Form -->
  <AmForm ref="guestFormRef" class="amst-guest-form" :model="form" :rules="rules" @submit.prevent>
    <!-- First Name -->
    <AmFormItem
      :label="t('guests.manage.fields.firstName')"
      prop="first_name"
      :error="errors.first_name"
    >
      <AmInput
        :model-value="form.first_name"
        :maxlength="100"
        autocomplete="given-name"
        @update:model-value="setTextField('first_name', $event)"
        @change="trimField('first_name')"
      />
    </AmFormItem>
    <!-- /First Name -->

    <!-- Last Name -->
    <AmFormItem
      :label="t('guests.manage.fields.lastName')"
      prop="last_name"
      :error="errors.last_name"
    >
      <AmInput
        :model-value="form.last_name"
        :maxlength="100"
        autocomplete="family-name"
        @update:model-value="setTextField('last_name', $event)"
        @change="trimField('last_name')"
      />
    </AmFormItem>
    <!-- /Last Name -->

    <!-- Email -->
    <AmFormItem :label="t('guests.manage.fields.email')" :error="errors.email" prop="email">
      <AmInput
        :model-value="form.email"
        autocomplete="email"
        @update:model-value="setTextField('email', $event)"
        @change="trimField('email')"
      />
    </AmFormItem>
    <!-- /Email -->

    <!-- Phone -->
    <AmFormItem :label="t('guests.manage.fields.phone')" prop="phone" :error="errors.phone">
      <AmInput
        v-if="usePlainPhoneInput"
        :model-value="form.phone"
        autocomplete="tel"
        @update:model-value="setTextField('phone', $event)"
      />
      <AmPhoneInput
        v-else
        :model-value="form.phone"
        @input="phoneInputText = ($event.target as HTMLInputElement).value"
        @update="phoneInputValid = $event.isValid"
        default-country="US"
        :auto-default-country="false"
        @update:model-value="setTextField('phone', $event)"
      />
    </AmFormItem>
    <!-- /Phone -->

    <!-- Nationality -->
    <AmFormItem :label="t('guests.manage.fields.nationality')" prop="nationality_code">
      <AmSelect
        :model-value="form.nationality_code"
        filterable
        clearable
        @update:model-value="setTextField('nationality_code', $event)"
        @clear="setTextField('nationality_code', '')"
      >
        <AmOption
          v-for="country in nationalityOptions"
          :key="country.value"
          :label="country.label"
          :value="country.value"
          :icon="country.icon ?? undefined"
          icon-category="flags"
          icon-color="var(--map-base-danube-symbol-2)"
        >
          <!-- Country Display -->
          <div class="am-flex am-flex-grow am-justify-content-between am-gap-4 am-text-cut">
            <span>{{ country.label }}</span>
          </div>
          <!-- /Country Display -->
        </AmOption>
      </AmSelect>
    </AmFormItem>
    <!-- /Nationality -->

    <!-- Preferred Language -->
    <AmFormItem
      v-if="shouldShowPreferredLanguage"
      :label="t('guests.manage.fields.preferredLanguage')"
      prop="language_code"
      :tooltip="t('guests.manage.tooltips.preferredLanguage')"
    >
      <AmSelect
        :model-value="form.language_code"
        filterable
        clearable
        @update:model-value="setTextField('language_code', $event)"
        @clear="setTextField('language_code', '')"
      >
        <AmOption
          v-for="language in languageOptions"
          :key="language.value"
          :label="language.label"
          :value="language.value"
        />
      </AmSelect>
    </AmFormItem>
    <!-- /Preferred Language -->

    <!-- Date Of Birth -->
    <AmFormItem :label="t('guests.manage.fields.dateOfBirth')" prop="date_of_birth">
      <AmDatePicker
        :model-value="form.date_of_birth"
        value-format="YYYY-MM-DD"
        :format="convertPhpToDayJsDateFormat(windowSettings.wordpress.dateFormat)"
        clearable
        :week-start="windowSettings.wordpress.startOfWeek"
        :disabled-date="isDateOfBirthDisabled"
        @update:model-value="setTextField('date_of_birth', $event)"
      />
    </AmFormItem>
    <!-- /Date Of Birth -->

    <!-- Gender -->
    <AmFormItem :label="t('guests.manage.fields.gender')" prop="gender">
      <AmSelect
        :model-value="form.gender"
        clearable
        @update:model-value="setTextField('gender', $event)"
        @clear="setTextField('gender', '')"
      >
        <AmOption value="female" :label="t('guests.manage.gender.female')" />
        <AmOption value="male" :label="t('guests.manage.gender.male')" />
        <AmOption value="other" :label="t('guests.manage.gender.other')" />
        <AmOption value="prefer_not_to_say" :label="t('guests.manage.gender.preferNotToSay')" />
      </AmSelect>
    </AmFormItem>
    <!-- /Gender -->

    <!-- ID Document -->
    <GuestIdDocumentFields
      :fields="form"
      :errors="errors"
      :unreadable="currentGuest?.id_document?.number === null"
      @update="setTextField"
    />
    <!-- /ID Document -->

    <!-- Address Line 1 -->
    <AmFormItem
      :label="t('guests.manage.fields.addressLine1')"
      prop="address_line1"
      :error="errors.address_line1"
      class="amst-guest-form__item-tablet-column-left"
    >
      <AmInput
        :model-value="form.address_line1"
        autocomplete="address-line1"
        @update:model-value="setTextField('address_line1', $event)"
        @change="trimField('address_line1')"
      />
    </AmFormItem>
    <!-- /Address Line 1 -->

    <!-- Address Line 2 -->
    <AmFormItem
      :label="t('guests.manage.fields.addressLine2')"
      prop="address_line2"
      :error="errors.address_line2"
    >
      <AmInput
        :model-value="form.address_line2"
        autocomplete="address-line2"
        @update:model-value="setTextField('address_line2', $event)"
        @change="trimField('address_line2')"
      />
    </AmFormItem>
    <!-- /Address Line 2 -->

    <!-- City -->
    <AmFormItem :label="t('guests.manage.fields.city')" prop="city">
      <AmInput
        :model-value="form.city"
        autocomplete="address-level2"
        @update:model-value="setTextField('city', $event)"
        @change="trimField('city')"
      />
    </AmFormItem>
    <!-- /City -->

    <!-- Postal Code -->
    <AmFormItem :label="t('guests.manage.fields.postalCode')" prop="postal_code">
      <AmInput
        :model-value="form.postal_code"
        autocomplete="postal-code"
        @update:model-value="setTextField('postal_code', $event)"
        @change="trimField('postal_code')"
      />
    </AmFormItem>
    <!-- /Postal Code -->

    <!-- Country Of Residence -->
    <AmFormItem :label="t('guests.manage.fields.countryOfResidence')" prop="residence_country_code">
      <AmSelect
        :model-value="form.residence_country_code"
        filterable
        clearable
        @update:model-value="setTextField('residence_country_code', $event)"
        @clear="setTextField('residence_country_code', '')"
      >
        <AmOption
          v-for="country in countryOptions"
          :key="country.value"
          :label="country.label"
          :value="country.value"
          :icon="country.icon ?? undefined"
          icon-category="flags"
          icon-color="var(--map-base-danube-symbol-2)"
        >
          <!-- Country Display -->
          <div class="am-flex am-flex-grow am-justify-content-between am-gap-4 am-text-cut">
            <span>{{ country.label }}</span>
          </div>
          <!-- /Country Display -->
        </AmOption>
      </AmSelect>
    </AmFormItem>
    <!-- /Country Of Residence -->

    <!-- Notes -->
    <AmFormItem
      :label="t('guests.manage.fields.note')"
      prop="notes"
      class="amst-guest-form__item-full"
    >
      <AmInput
        :model-value="form.notes"
        type="textarea"
        :rows="4"
        @update:model-value="setTextField('notes', $event)"
      />
    </AmFormItem>
    <!-- /Notes -->
  </AmForm>
  <!-- /Guest Form -->
</template>

<script setup lang="ts">
import GuestIdDocumentFields from '@admin/components/GuestIdDocumentFields.vue'
import {
  canDisplayGuestPhone,
  isValidGuestPhone,
  GUEST_ADDRESS_MAX_LENGTH,
} from '@ameliastay/shared'
import type {
  GuestManageField,
  GuestManageFormState,
} from '@admin/stores/pages/guests/guestManageStore'

type SelectOption = {
  icon?: string | null
  label: string
  value: string
}

type FormRuleCallback = (error?: string) => void

const { getCountryOptions, getNationalityOptions } = utilCountry()
const { convertPhpToDayJsDateFormat } = utilDateFormatter()
const { isDateOfBirthDisabled, isFutureDay } = utilDateOfBirth()
const { t } = useI18n()

const guestManageStore = useGuestManageStore()
const { errors, form, guestFormRef, currentGuest, isUnchangedLegacyPhone } =
  storeToRefs(guestManageStore)
const phoneInputText = shallowRef(form.value.phone)
const phoneInputValid = shallowRef(isValidGuestPhone(form.value.phone))
const usePlainPhoneInput = computed(() => !canDisplayGuestPhone(currentGuest.value?.phone ?? ''))

const { windowSettings } = storeToRefs(useWindowSettingsStore())

const languageDisplayNames =
  typeof Intl.DisplayNames === 'function'
    ? new Intl.DisplayNames([windowSettings.value.wordpress.locale.replace(/_/g, '-')], {
        type: 'language',
      })
    : null

const countryOptions = computed<SelectOption[]>(() => {
  const selectedCodes = [form.value.residence_country_code].filter(Boolean)
  const locale = windowSettings.value.wordpress.locale.replace(/_/g, '-')

  return getCountryOptions(locale, selectedCodes)
})

const nationalityOptions = computed<SelectOption[]>(() => {
  const selectedCodes = [form.value.nationality_code].filter(Boolean)
  const locale = windowSettings.value.wordpress.locale.replace(/_/g, '-')

  return getNationalityOptions(locale, selectedCodes)
})

const languageOptions = computed<SelectOption[]>(() => {
  const selectedLanguage = form.value.language_code
  const fallbackLocale = windowSettings.value.communicationLanguages.default_language
  const options = windowSettings.value.communicationLanguages.languages.map((language) => ({
    value: language.code,
    label: language.label || getLanguageLabel(language.code),
  }))

  if (!options.length && fallbackLocale) {
    options.push({ value: fallbackLocale, label: getLanguageLabel(fallbackLocale) })
  }

  if (selectedLanguage && !options.some((option) => option.value === selectedLanguage)) {
    options.push({
      value: selectedLanguage,
      label: getLanguageLabel(selectedLanguage),
    })
  }

  return options
})

const shouldShowPreferredLanguage = computed(() => languageOptions.value.length > 1)

const rules = computed(() => ({
  phone: [
    {
      validator: (_rule: unknown, value: string, callback: FormRuleCallback) => {
        const invalidInput =
          !usePlainPhoneInput.value && phoneInputText.value.trim() !== '' && !phoneInputValid.value
        callback(
          !isUnchangedLegacyPhone.value && (invalidInput || !isValidGuestPhone(value))
            ? t('guests.manage.validation.phoneInvalid')
            : undefined,
        )
      },
      trigger: ['blur', 'change'],
    },
  ],
  address_line1: [
    {
      max: GUEST_ADDRESS_MAX_LENGTH,
      message: t('guests.manage.validation.addressTooLong'),
      trigger: ['blur', 'change'],
    },
  ],
  address_line2: [
    {
      max: GUEST_ADDRESS_MAX_LENGTH,
      message: t('guests.manage.validation.addressTooLong'),
      trigger: ['blur', 'change'],
    },
  ],
  first_name: [
    requiredRule(t('guests.manage.validation.firstNameRequired')),
    { max: 100, message: t('guests.manage.validation.nameTooLong'), trigger: ['blur', 'change'] },
  ],
  last_name: [
    requiredRule(t('guests.manage.validation.lastNameRequired')),
    { max: 100, message: t('guests.manage.validation.nameTooLong'), trigger: ['blur', 'change'] },
  ],
  email: [
    requiredRule(t('guests.manage.validation.emailInvalid')),
    { type: 'email', message: t('guests.manage.validation.emailInvalid'), trigger: 'blur' },
  ],
  nationality_code: [{ validator: optionalCountryCodeValidator, trigger: ['blur', 'change'] }],
  date_of_birth: [{ validator: optionalDateOfBirthValidator, trigger: ['blur', 'change'] }],
  gender: [{ validator: optionalGenderValidator, trigger: ['blur', 'change'] }],
  residence_country_code: [
    { validator: optionalCountryCodeValidator, trigger: ['blur', 'change'] },
  ],
}))

const getLanguageLabel = (code: string) => {
  return languageDisplayNames?.of(code.replace(/_/g, '-')) ?? code
}

const requiredRule = (message: string) => ({
  required: true,
  message,
  trigger: 'blur',
})

const optionalCountryCodeValidator = (
  _rule: unknown,
  value: unknown,
  callback: FormRuleCallback,
) => {
  if (typeof value !== 'string' || value.trim() === '') {
    callback()
    return
  }

  if (/^[A-Z]{2}$/.test(value.trim().toUpperCase())) {
    callback()
    return
  }

  callback(t('guests.manage.validation.countryCodeInvalid'))
}

const optionalDateOfBirthValidator = (
  _rule: unknown,
  value: unknown,
  callback: FormRuleCallback,
) => {
  if (typeof value !== 'string' || value.trim() === '') {
    callback()
    return
  }

  if (!/^\d{4}-\d{2}-\d{2}$/.test(value)) {
    callback(t('guests.manage.validation.dateOfBirthInvalid'))
    return
  }

  const dateOfBirth = new Date(`${value}T00:00:00.000Z`)

  if (Number.isNaN(dateOfBirth.getTime())) {
    callback(t('guests.manage.validation.dateOfBirthInvalid'))
    return
  }

  const canonicalDateOfBirth = [
    dateOfBirth.getUTCFullYear(),
    String(dateOfBirth.getUTCMonth() + 1).padStart(2, '0'),
    String(dateOfBirth.getUTCDate()).padStart(2, '0'),
  ].join('-')

  if (canonicalDateOfBirth !== value) {
    callback(t('guests.manage.validation.dateOfBirthInvalid'))
    return
  }

  if (isFutureDay(value)) {
    callback(t('guests.manage.validation.dateOfBirthInvalid'))
    return
  }

  callback()
}

const optionalGenderValidator = (_rule: unknown, value: unknown, callback: FormRuleCallback) => {
  const allowedValues = ['female', 'male', 'other', 'prefer_not_to_say']

  if (typeof value !== 'string' || value.trim() === '' || allowedValues.includes(value)) {
    callback()
    return
  }

  callback(t('guests.manage.validation.genderInvalid'))
}

const setTextField = (field: GuestManageField, value: unknown) => {
  guestManageStore.setFieldValue(field, typeof value === 'string' ? value : '')
}

const trimField = (field: keyof GuestManageFormState) => {
  guestManageStore.setFieldValue(field, form.value[field].trim())
}
</script>

<style lang="scss">
// Guest Form
.amst-guest-form {
  // Item Full Width
  &__item-full {
    grid-column: span 2;
  }

  // Item Tablet Column Left
  &__item-tablet-column-left {
    // Tablet & Up
    @include tablet-and-up {
      grid-column: 1;
    }
  }
}
</style>
