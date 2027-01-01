<template>
  <div class="amst-welcome-policy am-flex am-flex-direction-column am-gap-16">
    <!-- From Assistant: its terms are matched to the closest preset, never silently -->
    <AmAlert
      v-if="store.isFromAssistant"
      type="warning"
      :description="t('welcome.manual.policy.fromAssistant')"
      full-width
    />
    <!-- /From Assistant -->

    <!-- Presets -->
    <div class="am-flex am-flex-direction-column am-gap-8">
      <div
        class="amst-welcome-policy__options"
        role="radiogroup"
        :aria-label="t('welcome.fields.cancellationPolicy')"
      >
        <button
          v-for="(policy, index) in MANUAL_POLICIES"
          :key="policy"
          ref="options"
          type="button"
          role="radio"
          :tabindex="tabIndexOf(policy)"
          @keydown="onKeydown($event, index)"
          class="amst-welcome-policy__option am-flex am-flex-direction-column am-gap-8"
          :class="{ 'amst-welcome-policy__option--selected': form.policy === policy }"
          :aria-checked="form.policy === policy"
          @click="form.policy = policy"
        >
          <div class="am-flex am-align-items-center am-justify-content-between am-gap-8">
            <span class="am-flex am-align-items-center am-gap-8">
              <AmIcon
                :name="POLICY_ICONS[policy]"
                size="s"
                :color="
                  form.policy === policy
                    ? 'var(--map-brand-primary-symbol-0)'
                    : 'var(--map-base-danube-symbol-2)'
                "
              />
              <span class="medium-16">{{ t(`welcome.manual.policy.${policy}.title`) }}</span>
            </span>
            <AmBadge v-if="policy === DEFAULT_POLICY" color="primary" size="s">
              {{ t('welcome.manual.policy.default') }}
            </AmBadge>
          </div>
          <span class="regular-14 text-secondary">
            {{ t(`welcome.manual.policy.${policy}.description`) }}
          </span>
        </button>
      </div>
      <span
        v-if="store.infoFor('policy').showInfo"
        class="amst-welcome-policy__error regular-12"
        role="alert"
      >
        {{ store.infoFor('policy').infoText }}
      </span>
    </div>
    <!-- /Presets -->

    <!-- Guest Preview: the policy in the words the booking page uses -->
    <div class="amst-welcome-policy__preview am-flex am-flex-direction-column am-gap-8">
      <span class="medium-12 text-secondary">{{ t('welcome.manual.policy.previewTitle') }}</span>
      <p class="regular-14 amst-welcome-policy__text">
        {{ t(`welcome.manual.policy.${form.policy}.guestText`) }}
      </p>
    </div>
    <!-- /Guest Preview -->

    <span class="regular-12 text-secondary">{{ t('welcome.manual.policy.hint') }}</span>
  </div>
</template>

<script setup lang="ts">
import { useRadioGroupKeys } from '@admin/composables/useRadioGroupKeys'
import { useWelcomeManualStore } from '@admin/stores/pages/welcome/welcomeManualStore'
import type { ManualSetupPolicy } from '@ameliastay/shared'
import { DEFAULT_POLICY, MANUAL_POLICIES } from '../welcomeManualForm'

/** How open each preset is, at a glance: open, until a deadline, closed. */
const POLICY_ICONS: Record<ManualSetupPolicy, string> = {
  flexible: 'lock-opened',
  moderate: 'clock-circle',
  strict: 'lock-closed',
}

const { t } = useI18n()
const store = useWelcomeManualStore()
const { form } = storeToRefs(store)

const options = useTemplateRef<HTMLButtonElement[]>('options')

const { tabIndexOf, onKeydown } = useRadioGroupKeys(
  options,
  MANUAL_POLICIES,
  () => form.value.policy,
  (policy) => {
    form.value.policy = policy
  },
)
</script>

<style scoped lang="scss">
// Policy Step
.amst-welcome-policy {
  // Options
  &__options {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 12px;

    // Mobile
    @container (max-width: 640px) {
      grid-template-columns: minmax(0, 1fr);
    }
  }

  // Option
  &__option {
    padding: 16px;
    border: 1px solid var(--theme-divider);
    border-radius: 12px;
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

  // Error: under the policy cards
  &__error {
    color: var(--map-status-error-fill-3);
  }

  // Preview
  &__preview {
    padding: 16px;
    border-radius: 8px;
    background: var(--theme-main-danube-o5);
  }

  // Text
  &__text {
    margin: 0;
  }
}
</style>
