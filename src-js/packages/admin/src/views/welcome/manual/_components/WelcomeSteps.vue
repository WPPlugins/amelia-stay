<template>
  <!-- Step Count: where the owner is, without a bar of labels -->
  <span class="medium-12 text-secondary" role="status">
    {{ t('welcome.manual.stepOf', { current: currentNumber, total: props.steps.length }) }}
  </span>
  <!-- /Step Count -->
</template>

<script setup lang="ts">
import type { WelcomeManualStep } from '../welcomeManualForm'

const props = defineProps<{
  steps: readonly WelcomeManualStep[]
  current: WelcomeManualStep
}>()

const { t } = useI18n()

const currentNumber = computed(() => Math.max(props.steps.indexOf(props.current), 0) + 1)
</script>
