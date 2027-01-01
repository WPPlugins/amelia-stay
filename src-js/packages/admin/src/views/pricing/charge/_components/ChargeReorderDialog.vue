<template>
  <!-- Tax Reorder Dialog -->
  <AmDialog
    v-model="localModelValue"
    class="amst-tax-reorder-dialog"
    :title="t('pricing.tax.reorderDialog.title')"
    width="475"
    destroy-on-close
    @open="onOpen"
    @closed="onClosed"
  >
    <!-- Body -->
    <div class="amst-tax-reorder-dialog__body am-flex am-flex-direction-column am-gap-24">
      <!-- Description -->
      <div>
        <span class="regular-16 text-secondary">
          {{ t('pricing.tax.reorderDialog.description') }}
        </span>
      </div>
      <!-- /Description -->

      <!-- Loading -->
      <AmSkeleton v-if="isLoadingFetch">
        <template #template>
          <div class="am-flex am-flex-direction-column am-gap-8">
            <div
              v-for="item in 4"
              :key="item"
              class="amst-tax-reorder-dialog__tax amst-tax-reorder-dialog__tax-skeleton"
            >
              <AmSkeletonItem class="amst-tax-reorder-dialog__drag-skeleton" />
              <div class="am-flex am-flex-direction-column am-gap-4 am-flex-1">
                <AmSkeletonItem class="amst-tax-reorder-dialog__title-skeleton" />
                <AmSkeletonItem class="amst-tax-reorder-dialog__meta-skeleton" />
              </div>
            </div>
          </div>
        </template>
      </AmSkeleton>
      <!-- /Loading -->

      <!-- Taxes -->
      <Draggable
        v-else
        v-model="taxes"
        item-key="id"
        class="am-flex am-flex-direction-column am-gap-8"
      >
        <template #item="{ element }">
          <div class="amst-tax-reorder-dialog__tax amst-tax-reorder-dialog__tax-item">
            <AmIcon name="drag" color="var(--map-base-danube-symbol-2)" />
            <div class="am-flex am-flex-direction-column am-gap-2">
              <span class="regular-16">{{ element.name }}</span>
              <span class="regular-12 text-muted">
                {{ reorderMeta(element) }}
              </span>
            </div>
          </div>
        </template>
      </Draggable>
      <!-- /Taxes -->
    </div>
    <!-- /Body -->

    <!-- Footer -->
    <template #footer>
      <AmButtonAction priority="secondary" @click="localModelValue = false">
        {{ t('common.close') }}
      </AmButtonAction>
      <AmButtonAction :disabled="isLoadingFetch" :loading="isLoadingSave" @click="onSave">
        {{ t('common.save') }}
      </AmButtonAction>
    </template>
    <!-- /Footer -->
  </AmDialog>
  <!-- /Tax Reorder Dialog -->
</template>

<script setup lang="ts">
import { AmMessage } from 'amelia-booking-ui'
import type { ChargeRule } from '@ameliastay/shared'
import { useChargeStore } from '@admin/stores/pages/pricing/chargeStore'
import Draggable from 'vuedraggable'
import { chargeTypeLabel, formatChargeAmount, formatChargeBehavior } from './chargeFormatters'

const props = defineProps<{
  modelValue: boolean
}>()

const emit = defineEmits<{
  'update:modelValue': [value: boolean]
}>()

const { t } = useI18n()
const { formatPrice } = utilPrice()
const chargeStore = useChargeStore()
const { currentProperty } = storeToRefs(chargeStore)

const isLoadingFetch = shallowRef(false)
const isLoadingSave = shallowRef(false)
const taxes = ref<ChargeRule[]>([])

const localModelValue = computed({
  get() {
    return props.modelValue
  },
  set(value: boolean) {
    emit('update:modelValue', value)
  },
})

const onOpen = async () => {
  try {
    isLoadingFetch.value = true
    taxes.value = await chargeStore.fetchChargeRulesForReorder()
  } catch {
    AmMessage({ message: t('pricing.tax.messages.loadFailed'), type: 'error' })
  } finally {
    isLoadingFetch.value = false
  }
}

const onClosed = () => {
  taxes.value = []
  isLoadingFetch.value = false
  isLoadingSave.value = false
}

const reorderMeta = (chargeRule: ChargeRule): string =>
  [
    formatChargeAmount(chargeRule, t, formatPrice, currentProperty.value?.baseCurrency),
    chargeTypeLabel(chargeRule.charge_type, t),
    formatChargeBehavior(chargeRule, t),
  ].join(' · ')

const onSave = async () => {
  try {
    isLoadingSave.value = true
    await chargeStore.reorderCharges(taxes.value.map((chargeRule) => chargeRule.id))
    AmMessage({ message: t('pricing.tax.messages.reordered'), type: 'success' })
    localModelValue.value = false
  } catch {
    AmMessage({ message: t('pricing.tax.messages.reorderFailed'), type: 'error' })
  } finally {
    isLoadingSave.value = false
  }
}
</script>

<style scoped lang="scss">
// Tax Reorder Dialog
.amst-tax-reorder-dialog {
  // Tax
  &__tax {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 7px 12px 7px 8px;
    border-radius: 4px;
    cursor: grab;

    // RTL
    @include rtl {
      padding: 7px 8px 7px 12px;
    }
  }

  &__tax-item {
    border-left: 4px solid var(--map-base-danube-fill-2);
  }

  // Skeleton
  &__tax-skeleton {
    min-height: 40px;
    cursor: default;
  }

  &__drag-skeleton {
    width: 20px;
    height: 20px;
    border-radius: 4px;
    flex: 0 0 20px;
  }

  &__title-skeleton {
    width: 38%;
    height: 20px;
  }

  &__meta-skeleton {
    width: 64%;
    height: 16px;
  }
}
</style>
