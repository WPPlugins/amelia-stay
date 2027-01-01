<template>
  <!-- Restriction Preview -->
  <section
    class="amst-restriction-preview am-flex am-flex-direction-column am-gap-16 am-p-16"
    aria-live="polite"
  >
    <!-- Heading -->
    <div class="am-flex am-flex-direction-column am-gap-4">
      <strong class="medium-14">{{ t('pricing.restrictionPreview') }}</strong>
      <span class="regular-12 text-secondary">{{ planName }} · {{ scopeLabel }}</span>
    </div>
    <!-- /Heading -->
    <RateRestrictionChange v-if="change" :change="change" />
    <span v-else class="regular-12 text-secondary">{{ t('pricing.noRestrictionChanges') }}</span>
  </section>
  <!-- /Restriction Preview -->
</template>
<script setup lang="ts">
import type { PricingPreview } from '@ameliastay/shared'
import RateRestrictionChange from './RateRestrictionChange.vue'

const { t } = useI18n()
const props = defineProps<{
  preview: PricingPreview
  planName: string
  scopeLabel: string
}>()
const change = computed(() => props.preview.effective_restrictions[0])
</script>
<style scoped lang="scss">
.amst-restriction-preview {
  background: var(--theme-main-yankees--4);
  border-radius: 8px;
  min-width: 0;
  overflow-wrap: anywhere;
}
</style>
