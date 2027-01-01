<template>
  <!-- Restriction Change -->
  <div class="amst-restriction-change am-flex am-flex-direction-column am-gap-8">
    <!-- Changed Rules -->
    <table v-if="fields.changed.length" class="amst-restriction-change__table">
      <thead>
        <tr>
          <th scope="col" class="regular-12 text-secondary">{{ t('pricing.restriction') }}</th>
          <th scope="col" class="regular-12 text-secondary">{{ t('pricing.before') }}</th>
          <th scope="col" class="regular-12 text-secondary">{{ t('pricing.after') }}</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="field in fields.changed" :key="field.key">
          <th scope="row" class="regular-14">{{ label(field.key) }}</th>
          <td class="regular-14 text-secondary">{{ value(field.key, field.before) }}</td>
          <td class="medium-14 amst-restriction-change__after">
            {{ value(field.key, field.after) }}
          </td>
        </tr>
      </tbody>
    </table>
    <span v-else class="regular-12 text-secondary">{{
      t('pricing.effectiveRestrictionsUnchanged')
    }}</span>
    <!-- /Changed Rules -->
    <!-- Unchanged Rules -->
    <div v-if="fields.unchanged.length" class="am-flex am-flex-direction-column am-gap-4">
      <span class="medium-12 text-secondary">{{ t('pricing.unchangedRestrictions') }}</span>
      <span v-for="field in fields.unchanged" :key="field.key" class="regular-12 text-secondary">
        {{ label(field.key) }}: {{ value(field.key, field.after) }}
      </span>
    </div>
    <!-- /Unchanged Rules -->
  </div>
  <!-- /Restriction Change -->
</template>
<script setup lang="ts">
import type { PricingChange } from '../rateCalendar'
import { restrictionPreviewFields } from '../rateRestrictionPreview'
import type { RestrictionField } from '../rateRestrictionPreview'

const { t } = useI18n()
const props = defineProps<{ change: Pick<PricingChange, 'before' | 'after'> }>()
const fields = computed(() => restrictionPreviewFields(props.change))
const label = (key: RestrictionField) =>
  t(
    `pricing.${key === 'cta' ? 'previewCta' : key === 'ctd' ? 'previewCtd' : key === 'stop_sell' ? 'stopSell' : key}`,
  )
const value = (key: RestrictionField, amount: unknown) => {
  if (key === 'min_los' || key === 'max_los')
    return typeof amount === 'number'
      ? t('pricing.selectionNights', { count: amount })
      : t('pricing.noLimit')
  return t(amount ? 'pricing.yes' : 'pricing.no')
}
</script>
<style scoped lang="scss">
.amst-restriction-change {
  min-width: 0;
  &__table {
    width: 100%;
    border-collapse: collapse;
    table-layout: fixed;
    th,
    td {
      box-sizing: border-box;
      text-align: left;
      vertical-align: top;
      padding: 8px 0;
      width: 25%;
      &:first-child {
        width: 50%;
      }
      &:not(:last-child) {
        padding-right: 8px;
      }
    }
    thead th {
      padding-top: 0;
    }
    tbody tr {
      border-top: 1px solid var(--theme-divider);
    }
  }
  &__after {
    color: var(--map-brand-primary-symbol-0);
  }
}
</style>
