<template>
  <!-- Applied -->
  <template v-if="applyReceipt">
    <WelcomeSetupReceipt :receipt="applyReceipt">
      <template #failed-actions>
        <AmButtonAction priority="secondary" @click="emit('manual')">
          {{ t('welcome.ai.continueManually') }}
        </AmButtonAction>
        <!-- Retry: nothing was created, the same plan may run again (a renewed one once it expired) -->
        <AmButtonAction v-if="canConfirmAgain" :loading="isConfirming" @click="reconfirm">
          {{ t('welcome.ai.done.confirmAgain') }}
        </AmButtonAction>
        <AmButtonAction v-else-if="confirmation && !isPlanChanged" @click="applyPlan">
          {{ t('welcome.ai.chat.tryAgain') }}
        </AmButtonAction>
        <!-- /Retry -->
      </template>
    </WelcomeSetupReceipt>
    <!-- Booking Page -->
    <div v-if="showBookingPage" class="am-flex am-flex-direction-column am-gap-16 am-mt-24">
      <WelcomeBookingPageCard />
    </div>
    <!-- /Booking Page -->
    <WelcomePaymentsNote class="am-mt-24" />
  </template>
  <!-- /Applied -->

  <!-- Confirmed, Not Applied Yet -->
  <div v-else-if="confirmation" class="amst-welcome-ai-done">
    <!-- Header -->
    <div class="amst-welcome-ai-done__head">
      <AmIcon name="check-circle" color="var(--map-status-success-symbol-0)" />
      <div class="am-flex am-flex-direction-column am-gap-4">
        <span class="medium-16">{{ t('welcome.ai.done.title') }}</span>
        <span class="text-secondary regular-14">
          {{ t('welcome.ai.done.description') }}
        </span>
      </div>
    </div>
    <!-- /Header -->

    <!-- What Will Change -->
    <div v-if="summary.length" class="amst-welcome-ai-done__stats">
      <span
        v-for="entry in summary"
        :key="entry.entity"
        class="amst-welcome-ai-done__stat regular-14"
      >
        {{ entityLabel(entry.entity) }} <span class="medium-14">{{ entry.count }}</span>
      </span>
    </div>
    <!-- /What Will Change -->

    <!-- Apply Error -->
    <AmAlert v-if="applyError" type="warning" :description="applyErrorText" full-width />
    <!-- /Apply Error -->

    <!-- Expired: shown again after a reload, confirmed again in one click -->
    <AmAlert
      v-else-if="confirmation.expired"
      type="info"
      :description="t('welcome.ai.done.expired')"
      full-width
    />
    <!-- /Expired -->

    <!-- Apply -->
    <span v-if="isApplying" class="text-secondary regular-12" role="status">
      {{ t('welcome.ai.done.applying') }}
    </span>
    <div class="am-flex am-justify-content-end am-gap-8 am-flex-wrap">
      <AmButtonAction
        v-if="applyError"
        priority="secondary"
        :disabled="isApplying"
        @click="emit('manual')"
      >
        {{ t('welcome.ai.continueManually') }}
      </AmButtonAction>
      <!-- Change Something: a platform that reopens a confirmed session -->
      <AmButtonAction
        v-if="canChange"
        priority="secondary"
        :disabled="isApplying || isConfirming"
        @click="changeSetup"
      >
        {{ t('welcome.ai.done.changeSomething') }}
      </AmButtonAction>
      <!-- /Change Something -->
      <AmButtonAction v-if="alreadyApplied" @click="openDashboard">
        {{ t('welcome.ai.done.openDashboard') }}
      </AmButtonAction>
      <AmButtonAction v-else-if="canConfirmAgain" :loading="isConfirming" @click="reconfirm">
        {{ t('welcome.ai.done.confirmAgain') }}
      </AmButtonAction>
      <AmButtonAction v-else-if="!isPlanChanged" :loading="isApplying" @click="applyPlan">
        {{ applyError ? t('welcome.ai.chat.tryAgain') : t('welcome.ai.done.apply') }}
      </AmButtonAction>
    </div>
    <!-- /Apply -->
  </div>
  <!-- /Confirmed, Not Applied Yet -->
</template>

<script setup lang="ts">
import { WP_AMELIA_STAY_DASHBOARD_PAGE } from '@admin/constants/pages'
import { useWelcomeAiStore } from '@admin/stores/pages/welcome/welcomeAiStore'
import WelcomeBookingPageCard from '../../_components/WelcomeBookingPageCard.vue'
import WelcomeSetupReceipt from '../../_components/WelcomeSetupReceipt.vue'
import { countOperations, welcomeEntityLabel } from '../../_components/welcomeSetupReceipt'
import { isWelcomeAiLoggedOut } from '@admin/utils/pages/welcome/utilWelcomeAi'
import WelcomePaymentsNote from '../../_components/WelcomePaymentsNote.vue'

const emit = defineEmits<{ manual: [] }>()

const { t } = useI18n()
const { redirectToWordPressAdminPage } = utilRedirect()

const store = useWelcomeAiStore()
const { confirmation, isApplying, isConfirming, isApplied, applyReceipt, applyError, canReopen } =
  storeToRefs(store)
const { applyPlan, reconfirm, changeSetup } = store

const showBookingPage = computed(() => {
  const receipt = applyReceipt.value
  return (
    (receipt?.outcome === 'applied' || receipt?.outcome === 'partial') && !!receipt.created.property
  )
})

const summary = computed(() => countOperations(confirmation.value?.apply_plan.operations ?? []))

/** One setup per site: trying again cannot help, the dashboard is where changes are made. */
const alreadyApplied = computed(
  () => applyError.value?.code === 'ALREADY_APPLIED' || applyError.value?.code === 'ALREADY_SET_UP',
)

/**
 * The plan expired, is gone or no longer verifies (the site re-registered since): trying again
 * sends the same plan, so the draft (unchanged) is confirmed again instead, in one click.
 */
const canConfirmAgain = computed(
  () =>
    !!confirmation.value &&
    (confirmation.value.expired ||
      ['PLAN_EXPIRED', 'PLAN_NOT_FOUND', 'PLAN_INVALID'].includes(applyError.value?.code ?? '')),
)

/**
 * The plan was made before the site's plugins changed: confirming the same session again cannot
 * help (the platform closes it then). Start over, or set up manually.
 */
const isPlanChanged = computed(() => applyError.value?.code === 'PLAN_CHANGED')

/**
 * Not while the plan runs or once it ran (an applied setup is changed from the dashboard), nor
 * once the plan no longer fits the site: the manual setup is the way on from there.
 */
const canChange = computed(
  () =>
    canReopen.value &&
    !isApplying.value &&
    !isApplied.value &&
    !alreadyApplied.value &&
    !isPlanChanged.value,
)

/** The refusal in words; `APPLY_IN_PROGRESS` (another apply still running) keeps "Try again". */
const applyErrorText = computed(() => {
  if (isWelcomeAiLoggedOut(applyError.value)) {
    return t('welcome.ai.chat.loggedOut')
  }

  switch (applyError.value?.code) {
    case 'ALREADY_APPLIED':
    case 'ALREADY_SET_UP':
      return t('welcome.ai.done.alreadyApplied')
    case 'PLAN_EXPIRED':
    case 'PLAN_NOT_FOUND':
      return t('welcome.ai.done.expired')
    case 'PLAN_INVALID':
      return t('welcome.ai.done.invalid')
    case 'PLAN_CHANGED':
      return t('welcome.ai.done.planChanged')
    case 'APPLY_IN_PROGRESS':
      return t('welcome.ai.done.applyInProgress')
    default:
      return applyError.value?.message || t('welcome.ai.somethingWrong')
  }
})

const entityLabel = (entity: string) => welcomeEntityLabel(t, entity)

/** A full page load, so the dashboard sees the property. */
const openDashboard = () => {
  redirectToWordPressAdminPage(WP_AMELIA_STAY_DASHBOARD_PAGE)
}
</script>

<style scoped lang="scss">
// Confirmed
.amst-welcome-ai-done {
  display: flex;
  flex-direction: column;
  gap: 12px;
  padding: 16px;
  border: 1px solid var(--theme-divider);
  border-radius: 12px;
  background: var(--theme-ground-level-1-foreground);

  // Head: icon beside the title and its line
  &__head {
    display: flex;
    align-items: flex-start;
    gap: 8px;
  }

  // Stats: what changes, as one wrapping row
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
}
</style>
