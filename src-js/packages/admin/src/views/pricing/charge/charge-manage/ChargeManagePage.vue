<template>
  <!-- Tax Manage Page -->
  <ManagePageLayout
    :parent-title="t('pricing.taxes')"
    :page-title="managePageTitle"
    :parent-route="{ name: VIEW_PRICING_TAXES_PAGE }"
    :on-back="goBack"
    class="amst-tax-manage"
  >
    <!-- Menu -->
    <template #menu>
      <ChargeManagePageMenu />
    </template>
    <!-- /Menu -->

    <!-- Main -->
    <div ref="mainRef" class="amst-tax-manage__main">
      <!-- No Property -->
      <PageEmptyState
        v-if="!currentProperty"
        :title="t('pricing.tax.empty.noPropertyTitle')"
        :subtitle="t('pricing.tax.empty.noPropertySubtitle')"
      />
      <!-- /No Property -->

      <!-- Skeleton -->
      <AmSkeleton v-else-if="isLoadingFetch" class="amst-tax-manage-form">
        <template #template>
          <AmSkeletonItem v-for="item in 8" :key="item" style="height: 40px" />
        </template>
      </AmSkeleton>
      <!-- /Skeleton -->

      <!-- Section -->
      <RouterView v-else />
      <!-- /Section -->
    </div>
    <!-- /Main -->

    <!-- Footer -->
    <template #footer>
      <AmButtonAction priority="secondary" @click="goBack">
        {{ t('common.close') }}
      </AmButtonAction>
      <AmButtonAction :disabled="!currentProperty" :loading="isLoadingSave" @click="handleSave">
        {{ t('common.save') }}
      </AmButtonAction>
    </template>
    <!-- /Footer -->
  </ManagePageLayout>
  <!-- /Tax Manage Page -->
</template>

<script setup lang="ts">
import { AmMessage } from 'amelia-booking-ui'
import { computed } from 'vue'
import {
  MANAGE_TAX_APPLICABILITY_PAGE,
  MANAGE_TAX_DETAILS_PAGE,
  VIEW_PRICING_TAXES_PAGE,
} from '@admin/constants/pages'
import { useChargeManageStore } from '@admin/stores/pages/pricing/chargeManageStore'
import { useChargeStore } from '@admin/stores/pages/pricing/chargeStore'
import { focusFirstInvalidField } from '@admin/utils/global/utilFocusInvalidField'
import ChargeManagePageMenu from './_components/ChargeManagePageMenu.vue'

const route = useRoute()
const router = useRouter()
const { t } = useI18n()

const chargeManageStore = useChargeManageStore()
const chargeStore = useChargeStore()
const { currentProperty } = storeToRefs(chargeStore)
const { invalidTabs, isEdit, isLoadingFetch, isLoadingSave } = storeToRefs(chargeManageStore)

const INVALID_ROUTE_ID = Symbol('invalid-route-id')
let loadRequestSequence = 0
let isUnmounted = false

const mainRef = ref<HTMLElement | null>(null)

const pageTitle = computed(() => t('pricing.title'))

provide('pageTitle', pageTitle)

const routeTaxId = computed(() => {
  const rawId = route.params.id
  const id = Array.isArray(rawId) ? rawId[0] : rawId

  if (!id) {
    return null
  }

  const numericId = Number(id)

  return Number.isInteger(numericId) && numericId > 0 ? numericId : INVALID_ROUTE_ID
})

const managePageTitle = computed(() =>
  routeTaxId.value === null ? t('pricing.tax.form.createTitle') : t('pricing.tax.form.editTitle'),
)

const loadTaxFromRoute = async () => {
  loadRequestSequence += 1
  const requestSequence = loadRequestSequence
  chargeManageStore.resetCharge()

  if (routeTaxId.value === INVALID_ROUTE_ID) {
    AmMessage({ message: t('pricing.tax.messages.loadSingleFailed'), type: 'error' })
    await router.replace({ name: VIEW_PRICING_TAXES_PAGE })
    return
  }

  if (routeTaxId.value === null || !currentProperty.value) {
    return
  }

  try {
    await chargeManageStore.fetchCharge(routeTaxId.value)
  } catch {
    if (requestSequence !== loadRequestSequence) {
      return
    }

    AmMessage({ message: t('pricing.tax.messages.loadSingleFailed'), type: 'error' })
    await router.replace({ name: VIEW_PRICING_TAXES_PAGE })
  }
}

watch(
  [routeTaxId, () => currentProperty.value?.id],
  () => {
    void loadTaxFromRoute()
  },
  { immediate: true },
)

onUnmounted(() => {
  isUnmounted = true
  chargeManageStore.resetCharge()
})

const goBack = () => {
  void router.replace({ name: VIEW_PRICING_TAXES_PAGE })
}

/** Open the first tab that shows an error and put the cursor in its first invalid field. */
const revealFirstInvalidField = async () => {
  const [firstInvalidTab] = invalidTabs.value

  if (!firstInvalidTab) {
    return
  }

  if (route.name !== firstInvalidTab) {
    await router.replace({ name: firstInvalidTab, params: route.params, query: route.query })
  }

  await nextTick()
  focusFirstInvalidField(mainRef.value)
}

const handleSave = async () => {
  if (!chargeManageStore.validateAllForms()) {
    AmMessage({ message: t('common.validationFailed'), type: 'error' })
    await revealFirstInvalidField()
    return
  }

  const wasEdit = isEdit.value
  // Every route change reloads the form, even back to the same tax. A save that outlived its
  // form, or the page, must not navigate.
  const saveLoadSequence = loadRequestSequence
  const hasLeftForm = () => isUnmounted || loadRequestSequence !== saveLoadSequence
  let chargeRule: Awaited<ReturnType<typeof chargeManageStore.saveCharge>> = null

  try {
    chargeRule = await chargeManageStore.saveCharge()
  } catch {
    AmMessage({ message: t('pricing.tax.messages.saveFailed'), type: 'error' })
    return
  }

  if (chargeRule === null) {
    return
  }

  AmMessage({
    message: wasEdit ? t('pricing.tax.messages.updated') : t('pricing.tax.messages.created'),
    type: 'success',
  })

  try {
    await chargeStore.fetchChargeRules()

    if (!hasLeftForm()) {
      await router.replace({ name: VIEW_PRICING_TAXES_PAGE })
    }
  } catch {
    AmMessage({ message: t('pricing.tax.messages.loadFailed'), type: 'error' })
  }
}
</script>

<style lang="scss">
// Tax Manage
.amst-tax-manage {
  // Main
  &__main {
    // Form
    .amst-tax-manage-form {
      display: flex;
      flex-direction: column;
      gap: 24px;

      // Tablet & Up
      @include tablet-and-up {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        column-gap: 16px;
      }
    }
  }
}
</style>
