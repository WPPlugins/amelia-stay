<template>
  <!-- Rate Plan Form -->
  <ManagePageLayout
    :parent-title="t('ratePlans.title')"
    :page-title="pageTitle"
    :parent-route="{ path: '/plans' }"
    :on-back="goBack"
  >
    <!-- Navigation -->
    <template #menu>
      <RatePlanManageMenu v-model="step" :disabled="locked || loading" :invalid="invalidSteps" />
    </template>
    <!-- /Navigation -->
    <div
      ref="formRoot"
      class="amst-plan-form am-flex am-flex-direction-column am-gap-24"
      :aria-busy="fetching || loading"
    >
      <!-- Status -->
      <PageEmptyState v-if="!property" :title="t('ratePlans.noProperty')" />
      <AmSkeleton v-else-if="fetching || loading" animated aria-hidden="true">
        <template #template>
          <!-- General fields -->
          <div class="amst-plan-form__skeleton am-flex am-flex-direction-column am-gap-24">
            <AmSkeletonItem variant="rect" />
            <AmSkeletonItem variant="rect" />
            <AmSkeletonItem variant="rect" />
            <AmSkeletonItem variant="rect" class="amst-plan-form__skeleton-description" />
          </div>
          <!-- /General fields -->
        </template>
      </AmSkeleton>
      <template v-else>
        <AmAlert
          v-if="dataError || (error && !recovery && !uncertain)"
          type="error"
          :title="error || dataError"
          full-width
        />
        <AmAlert
          v-if="uncertain && !recovery"
          type="warning"
          :title="t('ratePlans.unknownResult')"
          :description="t('ratePlans.saveUncertain')"
          full-width
        />
        <AmAlert v-if="duplicating" type="info" :title="t('ratePlans.duplicateHint')" full-width />
        <!-- Recovery -->
        <div v-if="recovery" class="am-flex am-flex-direction-column am-gap-16">
          <AmAlert
            :type="uncertain ? 'warning' : 'error'"
            :title="t(uncertain ? 'ratePlans.savedPlan' : 'ratePlans.recoveryTitle')"
            :description="
              uncertain ? t('ratePlans.unknownResult') : `${t('ratePlans.recoveryHint')} ${error}`
            "
            full-width
          />
        </div>
        <AmButtonAction
          v-if="recovery && !uncertain && !setupConflict"
          priority="secondary"
          :disabled="busy"
          @click="adjustSetup"
          >{{ t('ratePlans.editSetup') }}</AmButtonAction
        >
        <AmAlert
          v-if="setup.status === 'pending' && !recovery && !uncertain && !duplicating"
          type="info"
          :title="t('ratePlans.editSetupHint')"
          full-width
        />
        <!-- /Recovery -->
        <AmButtonAction
          v-if="setupConflict"
          priority="secondary"
          :disabled="busy"
          @click="reloadSetup"
          >{{ t('ratePlans.reload') }}</AmButtonAction
        >
        <!-- Sections -->
        <AmForm @submit.prevent="save">
          <RatePlanGeneral
            v-if="step === 'general'"
            v-model="draft"
            :type-locked="!!savedId"
            :errors="errors"
            :disabled="locked"
            @touch="touch"
            @hold="hold"
            @choose-meal-plan="chooseMealPlan"
          />
          <RatePlanBasePrices
            v-else-if="step === 'prices' && draft.kind === 'base'"
            v-model="draft"
            :editing="!!editId && !recovery"
            :saved-weekdays="savedWeekdays"
            :types="types"
            :currency="currency"
            :timezone="property.timezone"
            :errors="errors"
            :disabled="locked"
            @touch="touch"
            @hold="hold"
          />
          <RatePlanDerivedRule
            v-else-if="step === 'prices' && property"
            v-model="draft"
            :property-id="property.id"
            :original="original"
            :duplicate-source="duplicateSource"
            :parents="parents"
            :types="types"
            :currency="currency"
            :errors="errors"
            :disabled="locked"
            @touch="touch"
            @hold="hold"
          />
          <RatePlanBooking
            v-else-if="step === 'booking'"
            v-model="draft"
            :policies="policies"
            :errors="errors"
            :disabled="locked"
            :can-open-policies="canOpenPolicies"
            :policies-ready="!dataError"
            @manage-policies="managePolicies"
            @touch="touch"
            @hold="hold"
          />
        </AmForm>
        <!-- /Sections -->
      </template>
      <!-- /Status -->
    </div>
    <!-- Footer -->
    <template #footer>
      <AmButtonAction priority="secondary" :disabled="busy || uncertain" @click="goBack">{{
        t(recovery ? 'ratePlans.finishLater' : 'common.close')
      }}</AmButtonAction>
      <AmButtonAction
        :loading="busy"
        :disabled="
          !property ||
          !!dataError ||
          setupConflict ||
          fetching ||
          sourceUnavailable ||
          loading ||
          (editId && !original)
        "
        @click="save"
        >{{ t(recovery || uncertain ? 'ratePlans.retry' : 'common.save') }}</AmButtonAction
      >
    </template>
    <!-- /Footer -->
  </ManagePageLayout>
  <!-- /Rate Plan Form -->
</template>
<script setup lang="ts">
import { AmMessage } from 'amelia-booking-ui'
import { focusFirstInvalidField } from '@admin/utils/global/utilFocusInvalidField'
import { planWeekdays } from './ratePlans'
import { useRatePlanForm } from './useRatePlanForm'
import RatePlanGeneral from './RatePlanGeneral.vue'
import RatePlanManageMenu from './RatePlanManageMenu.vue'
import RatePlanBasePrices from './RatePlanBasePrices.vue'
import RatePlanDerivedRule from './RatePlanDerivedRule.vue'
import RatePlanBooking from './RatePlanBooking.vue'
const { t } = useI18n()
const router = useRouter()
const form = useRatePlanForm()
const {
  property,
  draft,
  original,
  duplicateSource,
  duplicating,
  sourceUnavailable,
  step,
  busy,
  fetching,
  loading,
  errors,
  failedSaveCount,
  hold,
  invalidSteps,
  touch,
  chooseMealPlan,
  uncertain,
  recovery,
  setup,
  editId,
  savedId,
  parents,
  locked,
  types,
  policies,
  goBack,
  save,
} = form
const error = form.error
const { setupConflict, adjustSetup, reloadSetup } = form
const dataError = form.catalogError
const formRoot = ref<HTMLElement | null>(null)
const currency = computed(() => property.value?.baseCurrency ?? 'EUR')
const savedWeekdays = computed(() => (original.value ? planWeekdays(original.value) : undefined))
const canOpenPolicies = !!window.ameliaStayAdmin?.bookingPolicyPermissions?.canRead
// Unsaved-change confirmation for this navigation is tracked separately.
const managePolicies = () => {
  if (busy.value || uncertain.value) return
  void router.push({ name: 'booking-policies' })
}
const pageTitle = computed(() =>
  editId.value
    ? (original.value?.name ?? t('ratePlans.title'))
    : t(duplicating.value ? 'ratePlans.duplicateTitle' : 'ratePlans.new'),
)
provide(
  'pageTitle',
  computed(() => t('pricing.title')),
)
// Save has already opened the first invalid step; explain why and put the cursor there.
watch(failedSaveCount, async () => {
  AmMessage({ message: t('common.validationFailed'), type: 'error' })
  await nextTick()
  focusFirstInvalidField(formRoot.value)
})
</script>
<style lang="scss">
// Feature form structure
.amst-plan-form {
  min-height: 560px;
  min-width: 0;

  // Match General's three 40px fields and four-row description
  &__skeleton {
    .am-skeleton-item {
      width: 100%;
      height: 40px;
      border-radius: 8px;
    }

    .amst-plan-form__skeleton-description {
      height: 122px;
    }
  }

  // Mobile
  @include mobile-only {
    min-height: 0;
  }
}
.amst-plan-form-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16px;
  // Mobile
  @include mobile-only {
    grid-template-columns: minmax(0, 1fr);
  }
}
</style>
