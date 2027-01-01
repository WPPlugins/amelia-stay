<template>
  <!-- Tax Drawer -->
  <AmDrawer
    v-if="drawerCharge"
    v-model="localModelValue"
    :title="drawerTitle"
    class="amst-tax-drawer"
    @closed="chargeStore.closeDrawer"
  >
    <!-- Header Actions -->
    <template #headerActions>
      <AmButtonAction
        ref="headerActionsButtonRef"
        icon-start="dots"
        type="ghost"
        priority="secondary"
        :size="isMobile ? 'l' : 's'"
        @click="handleOpenContextMenu"
      />
    </template>
    <!-- /Header Actions -->

    <!-- Content -->
    <div class="amst-tax-drawer__content am-flex am-flex-direction-column">
      <!-- Summary -->
      <DrawerSection>
        <!-- Summary Header -->
        <div
          class="amst-tax-drawer__header am-flex am-align-items-center am-justify-content-between am-gap-12"
        >
          <span class="amst-tax-drawer__title medium-18 am-text-cut">
            {{ drawerCharge.public_title }}
          </span>
          <AmBadge class="amst-tax-drawer__status" :color="statusBadgeColor">
            {{ statusLabel }}
          </AmBadge>
        </div>
        <!-- /Summary Header -->

        <!-- Summary Properties -->
        <div class="amst-tax-drawer__properties am-flex am-flex-direction-column am-gap-4">
          <div v-for="item in summaryItems" :key="item.label" class="amst-tax-drawer__property">
            <span class="regular-14 text-secondary">{{ item.label }}</span>
            <span class="regular-14 text-align-right">{{ item.value }}</span>
          </div>
        </div>
        <!-- /Summary Properties -->

        <div class="amst-tax-drawer__divider" />

        <!-- Edit Action -->
        <AmButtonAction class="amst-tax-drawer__edit" type="border" @click="handleEditTax">
          {{ editButtonLabel }}
        </AmButtonAction>
        <!-- /Edit Action -->
      </DrawerSection>
      <!-- /Summary -->

      <!-- Calculation Explanation -->
      <DrawerSection>
        <ChargeDrawerSummarySection
          :explanation="calculationExplanation"
          icon="pie-chart"
          :rows="calculationRows"
          :tiles="calculationTiles"
          :title="t('pricing.tax.form.menu.calculation')"
        />
      </DrawerSection>
      <!-- /Calculation Explanation -->

      <!-- Applicability Summary -->
      <DrawerSection>
        <ChargeDrawerSummarySection
          :explanation="applicabilityExplanation"
          icon="filter"
          :rows="applicabilityRows"
          :tiles="[]"
          :title="t('pricing.tax.form.menu.applicability')"
        />
      </DrawerSection>
      <!-- /Applicability Summary -->
    </div>
    <!-- /Content -->
  </AmDrawer>
  <!-- /Tax Drawer -->
</template>

<script setup lang="ts">
import { useChargeStore } from '@admin/stores/pages/pricing/chargeStore'
import { useDrawerContextMenu } from '@admin/composables/useDrawerContextMenu'
import type { ContextMenuAction } from '@admin/types'
import {
  formatChargeAmount,
  formatChargeAppliesTo,
  formatChargeBehavior,
  formatChargeDateScope,
  formatChargeLimits,
  formatChargeAccommodationTypes,
} from './chargeFormatters'
import ChargeDrawerSummarySection from './ChargeDrawerSummarySection.vue'

const props = defineProps<{
  actions: ContextMenuAction[]
  modelValue: boolean
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
}>()

const { isMobile } = utilResponsive()
const { formatDate } = utilDateFormatter()
const { formatPrice } = utilPrice()
const { t } = useI18n()
const router = useRouter()

const chargeStore = useChargeStore()
const { currentProperty, drawerCharge } = storeToRefs(chargeStore)
const headerActionsButtonRef = ref()
const { handleOpenContextMenu } = useDrawerContextMenu({
  actions: () => props.actions,
  buttonRef: headerActionsButtonRef,
  entityId: () => drawerCharge.value?.id,
})

const localModelValue = computed({
  get() {
    return props.modelValue
  },
  set(value: boolean) {
    emit('update:modelValue', value)
  },
})

const statusLabel = computed(() =>
  drawerCharge.value?.is_active ? t('pricing.tax.status.active') : t('pricing.tax.status.inactive'),
)

const statusBadgeColor = computed(() => (drawerCharge.value?.is_active ? 'leaf' : 'dusk'))

const drawerTitle = computed(() =>
  drawerCharge.value?.kind === 'fee'
    ? t('pricing.tax.drawer.feeTitle')
    : t('pricing.tax.drawer.taxTitle'),
)

const editButtonLabel = computed(() =>
  drawerCharge.value?.kind === 'fee'
    ? t('pricing.tax.drawer.editFee')
    : t('pricing.tax.drawer.editTax'),
)

const summaryItems = computed(() => {
  if (!drawerCharge.value) {
    return []
  }

  return [
    { label: t('pricing.tax.columns.internalName'), value: drawerCharge.value.internal_name },
    {
      label: t('pricing.tax.columns.code'),
      value: drawerCharge.value.code || t('common.emptyValue'),
    },
    {
      label: t('pricing.tax.columns.kind'),
      value: t(`pricing.tax.values.${drawerCharge.value.kind}`),
    },
  ]
})

const shortChargeTypeLabel = computed(() => {
  if (!drawerCharge.value) {
    return ''
  }

  const labels = {
    percentage_of_accommodation: t('pricing.tax.drawer.shortTypes.percentage'),
    flat_per_person: t('pricing.tax.drawer.shortTypes.perPerson'),
    flat_per_booking: t('pricing.tax.drawer.shortTypes.perBooking'),
    flat_per_person_per_night: t('pricing.tax.drawer.shortTypes.perPersonNight'),
    flat_per_accommodation_night: t('pricing.tax.drawer.shortTypes.perAccommodationNight'),
    flat_per_accommodation: t('pricing.tax.drawer.shortTypes.perAccommodation'),
  }

  return labels[drawerCharge.value.charge_type]
})

const amountLabel = computed(() => {
  if (!drawerCharge.value) {
    return ''
  }

  if (['flat_per_person', 'flat_per_person_per_night'].includes(drawerCharge.value.charge_type)) {
    const adult = formatPrice(
      (drawerCharge.value.adult_amount_cents ?? 0) / 100,
      currentProperty.value?.baseCurrency,
    )
    const child = formatPrice(
      (drawerCharge.value.child_amount_cents ?? 0) / 100,
      currentProperty.value?.baseCurrency,
    )

    return t('pricing.tax.values.adultChildAmountLabel', { adult, child })
  }

  return formatChargeAmount(drawerCharge.value, t, formatPrice, currentProperty.value?.baseCurrency)
})

const calculationTiles = computed(() => [
  { label: t('pricing.tax.drawer.type'), value: shortChargeTypeLabel.value },
  { label: t('pricing.tax.columns.amount'), value: amountLabel.value },
])

const compoundOrderLabel = computed(() => {
  if (!drawerCharge.value) {
    return ''
  }

  if (drawerCharge.value.kind === 'fee') {
    return t('pricing.tax.drawer.compoundOrderValues.afterAccommodationSubtotal')
  }

  if (
    drawerCharge.value.charge_type === 'percentage_of_accommodation' &&
    drawerCharge.value.is_compound
  ) {
    return t('pricing.tax.drawer.compoundOrderValues.afterPreviousTaxes')
  }

  return t('pricing.tax.drawer.compoundOrderValues.beforeExclusiveTaxes')
})

const calculationRows = computed(() => {
  if (!drawerCharge.value) {
    return []
  }

  return [
    {
      label: t('pricing.tax.columns.behavior'),
      value: formatChargeBehavior(drawerCharge.value, t),
    },
    {
      label: t('pricing.tax.drawer.calculationBase'),
      value: formatChargeAppliesTo(drawerCharge.value, t),
    },
    {
      label: t('pricing.tax.drawer.compoundOrder'),
      value: compoundOrderLabel.value,
    },
  ]
})

const calculationExplanation = computed(() => {
  if (!drawerCharge.value) {
    return ''
  }

  if (drawerCharge.value.kind === 'fee') {
    const feeExplanations = {
      percentage_of_accommodation: t('pricing.tax.drawer.explanations.feeGeneric'),
      flat_per_person: t('pricing.tax.drawer.explanations.feePerPerson'),
      flat_per_booking: t('pricing.tax.drawer.explanations.feePerBooking'),
      flat_per_person_per_night: t('pricing.tax.drawer.explanations.feePerPersonNight'),
      flat_per_accommodation_night: t('pricing.tax.drawer.explanations.feePerAccommodationNight'),
      flat_per_accommodation: t('pricing.tax.drawer.explanations.feePerAccommodation'),
    }

    return feeExplanations[drawerCharge.value.charge_type]
  }

  if (drawerCharge.value.is_inclusive) {
    return t('pricing.tax.drawer.explanations.inclusiveTax')
  }

  if (drawerCharge.value.is_compound) {
    return t('pricing.tax.drawer.explanations.compoundTax')
  }

  return t('pricing.tax.drawer.explanations.exclusiveTax')
})

const dateScopeLabel = computed(() =>
  drawerCharge.value ? formatChargeDateScope(drawerCharge.value, t, formatDate) : '',
)

const accommodationTypesLabel = computed(() =>
  drawerCharge.value ? formatChargeAccommodationTypes(drawerCharge.value, t) : '',
)

const guestApplicabilityLabel = computed(() => {
  if (!drawerCharge.value) {
    return ''
  }

  if (!['flat_per_person', 'flat_per_person_per_night'].includes(drawerCharge.value.charge_type)) {
    return t('pricing.tax.values.allGuests')
  }

  return formatChargeAppliesTo(drawerCharge.value, t)
})

const limitsLabel = computed(() =>
  drawerCharge.value ? formatChargeLimits(drawerCharge.value, t) : '',
)

const applicabilityRows = computed(() => [
  { label: t('pricing.tax.columns.accommodationTypes'), value: accommodationTypesLabel.value },
  { label: t('pricing.tax.drawer.guestApplicability'), value: guestApplicabilityLabel.value },
  { label: t('pricing.tax.columns.dateScope'), value: dateScopeLabel.value },
  { label: t('pricing.tax.columns.limits'), value: limitsLabel.value },
])

const applicabilityExplanation = computed(() => {
  if (!drawerCharge.value) {
    return ''
  }

  const hasAccommodationTypeScope = !drawerCharge.value.applies_to_all_accommodation_types
  const hasDateScope = Boolean(drawerCharge.value.starts_at || drawerCharge.value.ends_at)

  if (hasAccommodationTypeScope && hasDateScope) {
    return t('pricing.tax.drawer.explanations.selectedAccommodationsDateRange')
  }

  if (hasAccommodationTypeScope) {
    return t('pricing.tax.drawer.explanations.selectedAccommodations')
  }

  if (hasDateScope) {
    return t('pricing.tax.drawer.explanations.dateRange')
  }

  return t('pricing.tax.drawer.explanations.allAccommodationsAllDates')
})

const handleEditTax = () => {
  if (!drawerCharge.value) {
    return
  }

  const chargeRuleId = drawerCharge.value.id
  chargeStore.closeDrawer()
  void router.push({ name: MANAGE_TAX_PAGE, params: { id: chargeRuleId } })
}
</script>

<style scoped lang="scss">
// Tax Drawer
.amst-tax-drawer {
  // Content
  &__content {
    align-items: stretch;
  }

  // Header
  &__header {
    min-width: 0;
  }

  // Title
  &__title {
    min-width: 0;
  }

  // Properties
  &__properties {
    min-width: 0;
  }

  // Property
  &__property {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    min-width: 0;
  }

  // Status
  &__status {
    width: fit-content;
  }

  // Divider
  &__divider {
    height: 1px;
    align-self: stretch;
    background: var(--map-base-danube-stroke--2);
  }

  // Edit
  &__edit {
    align-self: flex-start;
  }
}
</style>
