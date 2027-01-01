<template>
  <!-- Shared Rules -->
  <AmAlert
    v-if="lines.length || scope === 'type'"
    :type="scope === 'type' ? 'warning' : 'info'"
    :title="t(scope === 'type' ? 'pricing.scopeWarningTitle' : 'pricing.sharedRestrictions')"
    full-width
  >
    <template #description>
      <div class="am-flex am-flex-direction-column am-gap-8">
        <div v-if="lines.length">
          <div v-for="line in lines" :key="line">{{ line }}</div>
        </div>
        <div>
          {{ t(scope === 'type' ? 'pricing.scopeTypeHint' : 'pricing.sharedRestrictionsHint') }}
        </div>
      </div>
    </template>
  </AmAlert>
  <!-- /Shared Rules -->
</template>
<script setup lang="ts">
import type { RestrictionValues } from '../rateRestrictionGuidance'
import { restrictionLines } from '../rateRestrictionLines'
const { t } = useI18n()
const props = defineProps<{
  values: RestrictionValues | null
  scope: 'plan' | 'type'
}>()
const lines = computed(() => (props.values ? restrictionLines(props.values, t) : []))
</script>
