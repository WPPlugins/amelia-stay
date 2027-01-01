<template>
  <div
    class="amst-welcome-receipt"
    :class="{ 'amst-welcome-receipt--problem': outcome !== 'applied' }"
  >
    <!-- Header -->
    <div class="amst-welcome-receipt__head">
      <AmIcon
        :name="outcome === 'applied' ? 'check-circle' : 'warning'"
        :color="
          outcome === 'applied'
            ? 'var(--map-status-success-symbol-0)'
            : 'var(--map-status-warning-symbol-0)'
        "
      />
      <div class="am-flex am-flex-direction-column am-gap-4">
        <span class="medium-16">{{ t(`welcome.receipt.${outcome}.title`) }}</span>
        <span class="text-secondary regular-14">{{
          t(`welcome.receipt.${outcome}.description`)
        }}</span>
      </div>
    </div>
    <!-- /Header -->

    <!-- Created -->
    <template v-if="created.length">
      <span class="medium-14">{{ t('welcome.receipt.created') }}</span>
      <div class="amst-welcome-receipt__stats">
        <span
          v-for="entry in created"
          :key="entry.entity"
          class="amst-welcome-receipt__stat regular-14"
        >
          {{ entityLabel(entry.entity) }} <span class="medium-14">{{ entry.count }}</span>
        </span>
      </div>
    </template>
    <!-- /Created -->

    <!-- Updated -->
    <template v-if="updated.length">
      <span class="medium-14">{{ t('welcome.receipt.updated') }}</span>
      <div class="amst-welcome-receipt__stats">
        <span
          v-for="entry in updated"
          :key="entry.entity"
          class="amst-welcome-receipt__stat regular-14"
        >
          {{ entityLabel(entry.entity) }} <span class="medium-14">{{ entry.count }}</span>
        </span>
      </div>
    </template>
    <!-- /Updated -->

    <!-- Errors -->
    <template v-if="receipt.errors.length">
      <span class="medium-14">{{ t('welcome.receipt.errors') }}</span>
      <ul class="amst-welcome-receipt__errors">
        <li v-for="error in receipt.errors" :key="error.client_ref + error.code" class="regular-14">
          <span class="medium-14">{{ error.client_ref }}</span>
          <span class="text-secondary">
            — {{ isSkipped(error.code) ? t('welcome.receipt.notSupported') : error.message }}
          </span>
        </li>
      </ul>
    </template>
    <!-- /Errors -->

    <!-- Not Applied: settings of the plan this site does not use -->
    <span v-if="notApplied" class="text-secondary regular-12">
      {{ t('welcome.receipt.notApplied', { fields: notApplied }) }}
    </span>
    <!-- /Not Applied -->

    <!-- Next Steps: a full page load, so every page sees the new property -->
    <template v-if="receipt.outcome !== 'failed'">
      <div class="amst-welcome-receipt__payments">
        <AmIcon name="wallet" size="s" color="var(--map-base-danube-symbol-2)" />
        <span class="regular-14">{{ t('welcome.receipt.payments') }}</span>
      </div>
      <div class="am-flex am-gap-8 am-flex-wrap am-justify-content-end">
        <AmButtonAction
          priority="secondary"
          type="border"
          @click="open(WP_AMELIA_STAY_PRICING_PAGE)"
        >
          {{ t('welcome.receipt.openPricing') }}
        </AmButtonAction>
        <AmButtonAction @click="open(WP_AMELIA_STAY_CALENDAR_PAGE)">
          {{ t('welcome.receipt.openCalendar') }}
        </AmButtonAction>
      </div>
    </template>
    <!-- /Next Steps -->

    <!-- Failed: nothing was created -->
    <div v-else class="am-flex am-gap-8 am-flex-wrap am-justify-content-end">
      <slot name="failed-actions" />
    </div>
    <!-- /Failed -->
  </div>
</template>

<script setup lang="ts">
import type { AiSetupReceipt } from '@ameliastay/shared'
import { WP_AMELIA_STAY_CALENDAR_PAGE, WP_AMELIA_STAY_PRICING_PAGE } from '@admin/constants/pages'
import { toEntityCounts, welcomeEntityLabel } from './welcomeSetupReceipt'

const props = defineProps<{ receipt: AiSetupReceipt }>()

const { t } = useI18n()
const { redirectToWordPressAdminPage } = utilRedirect()

const created = computed(() => toEntityCounts(props.receipt.created))

/** Records that already existed and were updated instead of duplicated. */
const updated = computed(() => toEntityCounts(props.receipt.updated))

/** `quiet_hours` reads as "quiet hours". */
const notApplied = computed(() =>
  (props.receipt.not_applied ?? []).map((field) => field.replaceAll('_', ' ')).join(', '),
)

const entityLabel = (entity: string) => welcomeEntityLabel(t, entity)

/** An operation of the plan this site has nothing for. */
const isSkipped = (code: string) => code === 'INVALID_OPERATION'

/** An applied setup with skipped items must not claim that everything was created. */
const outcome = computed(() =>
  props.receipt.outcome === 'applied' && props.receipt.errors.length
    ? 'skipped'
    : props.receipt.outcome,
)

const open = (page: string) => {
  redirectToWordPressAdminPage(page)
}
</script>

<style scoped lang="scss">
// Setup Receipt
.amst-welcome-receipt {
  display: flex;
  flex-direction: column;
  gap: 12px;
  padding: 16px;
  border: 1px solid var(--theme-divider);
  border-radius: 12px;
  background: var(--theme-ground-level-1-foreground);

  // Partial or failed
  &--problem {
    border-color: var(--map-status-warning-symbol-0);
  }

  // Head: icon beside the title and its line
  &__head {
    display: flex;
    align-items: flex-start;
    gap: 8px;
  }

  // Stats: what changed, as one wrapping row
  &__stats {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
  }

  // Stat
  &__stat {
    padding: 2px 10px;
    border-radius: 999px;
    background: var(--theme-main-danube-o5);
  }

  // Errors
  &__errors {
    margin: 0;
    padding-inline-start: 18px;
  }

  // Payments
  &__payments {
    display: flex;
    align-items: flex-start;
    gap: 8px;
    padding: 8px 12px;
    border-radius: 8px;
    background: var(--theme-main-danube-o5);
  }
}
</style>
