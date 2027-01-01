<template>
  <!-- Booking Policy Select -->
  <div class="amst-policy-select am-flex am-flex-direction-column am-gap-8">
    <AmFormItem :label="t('ratePlans.policy')" :tooltip="t('ratePlans.policyHint')">
      <!-- Mobile Trigger -->
      <AmInput
        v-if="isMobile"
        :model-value="label"
        readonly
        :disabled="disabled"
        icon-end="arrow-down"
        icon-end-category="arrows"
        icon-end-type="line"
        role="button"
        aria-haspopup="dialog"
        :aria-expanded="open"
        @click="openSheet"
        @keydown.enter.prevent="openSheet"
        @keydown.space.prevent="openSheet"
      />
      <!-- /Mobile Trigger -->
      <!-- Dropdown -->
      <AmSelect
        v-else
        v-model="selected"
        full-width
        fit-input-width
        :disabled="disabled"
        popper-class="amst-policy-select__popper"
      >
        <AmOption :value="0" :label="defaultLabel" class="amst-policy-select__default">
          <div class="am-flex am-flex-direction-column am-gap-4 am-min-width-0">
            <span class="regular-14">{{ defaultLabel }}</span>
            <span class="regular-12">{{ t('ratePlans.propertyDefaultFollows') }}</span>
          </div>
        </AmOption>
        <AmOption
          value="group"
          :label="t('bookingPolicies.title')"
          disabled
          class="amst-policy-select__group"
        >
          <span class="regular-12 text-secondary">{{ t('bookingPolicies.title') }}</span>
        </AmOption>
        <AmOption
          v-if="!policies.length"
          value="empty"
          :label="t('bookingPolicies.empty')"
          disabled
        >
          <span class="regular-14 text-secondary">{{ t('bookingPolicies.empty') }}</span>
        </AmOption>
        <AmOption
          v-for="policy in policies"
          :key="policy.id"
          :value="policy.id"
          :label="policy.name"
          class="amst-policy-select__option"
        >
          <RatePlanPolicyOption :policy="policy" />
        </AmOption>
        <AmOption
          v-if="unavailableId"
          :value="unavailableId"
          :label="t('ratePlans.policyUnavailable')"
        />
      </AmSelect>
      <!-- /Dropdown -->
    </AmFormItem>
    <!-- Resolved Terms -->
    <RatePlanPolicyTerms
      v-if="resolved.policy"
      :policy="resolved.policy"
      class="amst-policy-select__terms am-px-12"
    />
    <!-- /Resolved Terms -->
    <!-- Missing Default -->
    <AmAlert
      v-else-if="missingDefault"
      type="warning"
      full-width
      :title="t('ratePlans.noDefaultTitle')"
      :description="t('ratePlans.noDefaultHint')"
      :action="canOpenPolicies ? manage : undefined"
      :action-text="canOpenPolicies ? t('ratePlans.managePolicies') : undefined"
    />
    <!-- /Missing Default -->
    <!-- Manage Link -->
    <div v-if="canOpenPolicies && !missingDefault">
      <AmButtonAction type="ghost" size="xs" :disabled="disabled" @click="manage">{{
        t('ratePlans.managePolicies')
      }}</AmButtonAction>
    </div>
    <!-- /Manage Link -->
    <!-- Mobile Sheet -->
    <AmDialog
      v-if="isMobile"
      v-model="open"
      :title="t('ratePlans.policy')"
      show-close
      class="amst-policy-select__sheet"
    >
      <div
        role="listbox"
        :aria-label="t('ratePlans.policy')"
        class="amst-policy-select__list am-flex am-flex-direction-column"
        @keydown="moveFocus"
      >
        <button
          type="button"
          role="option"
          class="amst-policy-select__sheet-option is-default am-flex am-flex-direction-column am-gap-4"
          :class="{ 'is-selected': model === null }"
          :aria-selected="model === null"
          @click="choose(null)"
        >
          <span class="regular-14">{{ defaultLabel }}</span>
          <span class="regular-12">{{ t('ratePlans.propertyDefaultFollows') }}</span>
        </button>
        <span class="amst-policy-select__sheet-group regular-12 text-secondary">{{
          t('bookingPolicies.title')
        }}</span>
        <p v-if="!policies.length" class="regular-14 text-secondary am-m-0 am-p-8">
          {{ t('bookingPolicies.empty') }}
        </p>
        <button
          v-for="policy in policies"
          :key="policy.id"
          type="button"
          role="option"
          class="amst-policy-select__sheet-option"
          :class="{ 'is-selected': model === policy.id }"
          :aria-selected="model === policy.id"
          @click="choose(policy.id)"
        >
          <RatePlanPolicyOption :policy="policy" />
        </button>
      </div>
    </AmDialog>
    <!-- /Mobile Sheet -->
  </div>
  <!-- /Booking Policy Select -->
</template>
<script setup lang="ts">
import type { BookingPolicy } from '@ameliastay/shared'
import { resolveBookingPolicy } from '../policies/bookingPolicySummary'
import { ratePlanPolicyLabel } from './ratePlanPolicy'
import RatePlanPolicyOption from './RatePlanPolicyOption.vue'
import RatePlanPolicyTerms from './RatePlanPolicyTerms.vue'
const { t } = useI18n()
const { isMobile } = utilResponsive()
const props = withDefaults(
  defineProps<{
    policies: BookingPolicy[]
    disabled?: boolean
    canOpenPolicies?: boolean
    /** False while the policy list is unavailable, so a load failure never reads as a missing default. */
    ready?: boolean
  }>(),
  { disabled: false, canOpenPolicies: false, ready: true },
)
const emit = defineEmits<{ managePolicies: [] }>()
const model = defineModel<number | null>({ required: true })
const open = ref(false)
const resolved = computed(() => resolveBookingPolicy(props.policies, model.value))
const missingDefault = computed(
  () => props.ready && resolved.value.mode === 'default' && !resolved.value.policy,
)
const defaultLabel = computed(() =>
  props.ready ? ratePlanPolicyLabel(null, props.policies, t) : t('ratePlans.propertyDefault'),
)
const label = computed(() =>
  model.value === null ? defaultLabel.value : ratePlanPolicyLabel(model.value, props.policies, t),
)
const unavailableId = computed(() =>
  model.value !== null && !resolved.value.policy ? model.value : undefined,
)
const selected = computed({
  get: () => model.value ?? 0,
  set: (value: number) => {
    model.value = value || null
  },
})
const openSheet = () => {
  if (!props.disabled) open.value = true
}
const choose = (value: number | null) => {
  model.value = value
  open.value = false
}
const manage = () => emit('managePolicies')
const moveFocus = (event: KeyboardEvent) => {
  const keys = ['ArrowDown', 'ArrowUp', 'Home', 'End']
  if (!keys.includes(event.key)) return
  const options = [
    ...(event.currentTarget as HTMLElement).querySelectorAll<HTMLElement>('[role="option"]'),
  ]
  const index = options.indexOf(document.activeElement as HTMLElement)
  const next =
    event.key === 'Home'
      ? 0
      : event.key === 'End'
        ? options.length - 1
        : Math.min(options.length - 1, Math.max(0, index + (event.key === 'ArrowDown' ? 1 : -1)))
  event.preventDefault()
  options[next]?.focus()
}
</script>
<style scoped lang="scss">
.amst-policy-select {
  // Mobile sheet options
  &__sheet-option {
    width: 100%;
    padding: 8px;
    border: 0;
    border-radius: 6px;
    background: transparent;
    color: var(--map-base-yankees-text-0);
    text-align: start;
    cursor: pointer;
    &:hover,
    &:focus-visible {
      background: var(--map-base-danube-fill--4);
    }
    &.is-selected {
      background: var(--theme-main-brand-o10);
    }
    &.is-default {
      border-radius: 0;
      color: var(--map-brand-primary-symbol-0);
    }
  }
  &__sheet-group {
    padding: 6px 8px 2px;
    margin-top: 4px;
    border-top: 1px solid var(--theme-divider);
  }
}
</style>
<style lang="scss">
// Popper (teleported outside the component)
.amst-policy-select__popper {
  // Three-line options: show the whole list before scrolling
  .el-select-dropdown__wrap {
    max-height: 480px;
  }
  .el-select-dropdown__item {
    height: auto;
    padding: 8px;
    line-height: normal;
    white-space: normal;
  }
  // Property default
  .amst-policy-select__default {
    border-radius: 0;
    &.is-selected {
      background: var(--theme-main-brand-o10);
      color: var(--map-brand-primary-symbol-0);
    }
  }
  // Group label
  .amst-policy-select__group.is-disabled {
    margin-top: 4px;
    padding: 6px 8px 2px;
    border-top: 1px solid var(--theme-divider);
    cursor: default;
    &:hover {
      background: transparent;
    }
  }
  // Named policies
  .amst-policy-select__option {
    border-radius: 6px;
    color: var(--map-base-yankees-text-0);
    &.is-selected {
      background: var(--theme-main-brand-o10);
    }
  }
}
</style>
