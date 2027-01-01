<template>
  <div class="amst-welcome-ai-policies">
    <!-- Presets: the description under the title (AmRadio's own sits beside it) -->
    <AmRadioGroup
      v-model="local.preset"
      direction="vertical"
      :aria-label="t('welcome.fields.cancellationPolicy')"
    >
      <AmRadio
        v-for="preset in CANCELLATION_PRESETS"
        :key="preset"
        class="amst-welcome-ai-policies__preset"
        :value="preset"
      >
        <span class="am-flex am-flex-direction-column am-gap-2">
          <span class="medium-14">{{ t(`welcome.policies.${preset}.title`) }}</span>
          <span class="regular-12 text-secondary">
            {{ t(`welcome.policies.${preset}.description`) }}
          </span>
        </span>
      </AmRadio>
    </AmRadioGroup>
    <!-- /Presets -->

    <!-- Free Until Days: days before check-in -->
    <AmFormItem
      v-if="local.preset === 'free_until'"
      :label="t('welcome.fields.freeUntilDays')"
      :show-info="!isFreeUntilDaysValid(local)"
      :info-text="
        t('welcome.validation.range', { min: FREE_UNTIL_DAYS_MIN, max: FREE_UNTIL_DAYS_MAX })
      "
      info-type="error"
      force-has-value
    >
      <AmInputNumber
        :model-value="local.days_before_checkin"
        :min="WELCOME_AI_STEPPERS.freeUntilDays.min"
        :max="WELCOME_AI_STEPPERS.freeUntilDays.max"
        full-width
        @update:model-value="local.days_before_checkin = fromNumberField($event)"
      />
    </AmFormItem>
    <!-- /Free Until Days -->

    <!-- Free Until Penalty: what is charged after the free period (a plain label, like the beds group) -->
    <div v-if="local.preset === 'free_until'" class="am-flex am-flex-direction-column am-gap-8">
      <span class="medium-12">{{ t('welcome.fields.penalty') }}</span>
      <AmRadioGroup
        v-model="local.penalty"
        direction="vertical"
        :aria-label="t('welcome.fields.penalty')"
      >
        <AmRadio v-for="penalty in CANCELLATION_PENALTIES" :key="penalty" :value="penalty">
          <span class="regular-14">{{ t(`welcome.penalties.${penalty}`) }}</span>
        </AmRadio>
      </AmRadioGroup>
    </div>
    <!-- /Free Until Penalty -->
  </div>
</template>

<script setup lang="ts">
import type { WelcomeAiCardEmits, WelcomeAiCardProps } from '@admin/types/welcome'
import { useWelcomeAiCard } from '@admin/composables/useWelcomeAiCard'
import { fromNumberField } from '@admin/utils/pages/welcome/utilWelcomeForm'
import {
  CANCELLATION_PENALTIES,
  CANCELLATION_PRESETS,
  FREE_UNTIL_DAYS_MAX,
  FREE_UNTIL_DAYS_MIN,
  isFreeUntilDaysValid,
  toPoliciesForm,
  toPoliciesPatch,
} from './welcomeAiCardPolicies'
import { WELCOME_AI_STEPPERS } from './welcomeAiStepper'

const props = defineProps<WelcomeAiCardProps>()
const emit = defineEmits<WelcomeAiCardEmits>()

const { t } = useI18n()

const { local } = useWelcomeAiCard({
  stepId: () => props.stepId,
  source: () => toPoliciesForm(props.draft),
  toPatch: toPoliciesPatch,
  onChange: (patch) => emit('change', patch),
  onValidity: (valid) => emit('validity', valid),
})
</script>

<style scoped lang="scss">
// Policies Card
.amst-welcome-ai-policies {
  display: flex;
  flex-direction: column;
  gap: 18px;

  // Preset: the radio beside the title, not the middle of the description
  &__preset {
    align-items: flex-start;
  }
}
</style>
