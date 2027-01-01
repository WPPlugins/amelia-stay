<template>
  <!-- Tax List Mobile -->
  <div class="amst-tax-list-mobile am-flex am-flex-direction-column am-align-items-start">
    <AmSkeleton v-if="isLoading">
      <template #template>
        <div v-for="item in 10" :key="item" class="amst-tax-list-mobile__item">
          <AmSkeletonItem style="height: 68px" />
        </div>
      </template>
    </AmSkeleton>

    <template v-else>
      <div
        v-for="chargeRule in items"
        :key="chargeRule.id"
        class="amst-tax-list-mobile__item am-flex am-align-items-start am-gap-8"
        role="button"
        tabindex="0"
        @click="emit('rowClick', chargeRule.id)"
        @keydown.enter="handleRowKeyEvent($event, chargeRule)"
        @keydown.space="handleRowKeyEvent($event, chargeRule)"
      >
        <!-- Tax Info -->
        <div class="amst-tax-list-mobile__item__content am-flex am-flex-direction-column">
          <!-- Name -->
          <span class="amst-tax-list-mobile__item__name regular-14 am-text-cut">
            {{ chargeRule.public_title }}
          </span>
          <!-- /Name -->

          <!-- Amount -->
          <span class="amst-tax-list-mobile__item__amount regular-14 text-secondary am-text-cut">
            {{ formatTaxAmount(chargeRule, t, formatPrice, currentProperty?.baseCurrency) }}
          </span>
          <!-- /Amount -->

          <!-- Meta -->
          <span class="amst-tax-list-mobile__item__meta regular-12 am-text-cut">
            {{ formatTaxMeta(chargeRule) }}
          </span>
          <!-- /Meta -->
        </div>
        <!-- /Tax Info -->

        <!-- Actions -->
        <div
          class="amst-tax-list-mobile__item__action am-flex am-align-items-start am-justify-content-end"
        >
          <AmButtonAction
            v-if="props.actions.length"
            :ref="(el: unknown) => setContextMenuButtonRef(chargeRule.id, el)"
            priority="secondary"
            type="ghost"
            size="xs"
            icon-start="dots"
            @click.stop="openTaxContextMenu(chargeRule)"
          />
        </div>
        <!-- /Actions -->
      </div>
    </template>
  </div>
  <!-- /Tax List Mobile -->
</template>

<script setup lang="ts">
import type { ChargeRule } from '@ameliastay/shared'
import { useContextMenuStore } from '@admin/stores/global/contextMenuStore'
import type { ContextMenuAction } from '@admin/types'
import { formatTaxAmount, chargeTypeLabel } from './chargeFormatters'

interface Props {
  actions: ContextMenuAction[]
  items: ChargeRule[]
  isLoading: boolean
}

const props = defineProps<Props>()

const emit = defineEmits<{
  rowClick: [chargeRuleId: number]
}>()

const { formatPrice } = utilPrice()
const { t } = useI18n()
const { openContextMenu } = useContextMenuStore()
const { windowSettings } = storeToRefs(useWindowSettingsStore())

const contextMenuActionsButtonRef: Record<number, Ref<unknown | null> | undefined> = {}

const currentProperty = computed(() => windowSettings.value.currentProperty)

const getContextMenuButtonRef = (chargeRuleId: number): Ref<unknown | null> => {
  if (!contextMenuActionsButtonRef[chargeRuleId]) {
    contextMenuActionsButtonRef[chargeRuleId] = ref(null)
  }

  return contextMenuActionsButtonRef[chargeRuleId] as Ref<unknown | null>
}

const setContextMenuButtonRef = (chargeRuleId: number, value: unknown) => {
  getContextMenuButtonRef(chargeRuleId).value = value
}

const formatTaxMeta = (chargeRule: ChargeRule): string => chargeTypeLabel(chargeRule.charge_type, t)

const openTaxContextMenu = (chargeRule: ChargeRule) => {
  if (!props.actions.length) {
    return
  }

  openContextMenu({
    actions: props.actions,
    contextMenuButtonRef: getContextMenuButtonRef(chargeRule.id),
    entityId: chargeRule.id,
  })
}

const isInteractiveEventTarget = (target: EventTarget | null): boolean => {
  if (!(target instanceof Element)) {
    return false
  }

  return Boolean(
    target.closest(
      'a, button, input, select, textarea, summary, [contenteditable="true"], [tabindex]',
    ),
  )
}

const handleRowKeyEvent = (event: KeyboardEvent, chargeRule: ChargeRule) => {
  if (event.currentTarget !== event.target && isInteractiveEventTarget(event.target)) {
    return
  }

  if (event.key === ' ') {
    event.preventDefault()
  }

  emit('rowClick', chargeRule.id)
}
</script>

<style scoped lang="scss">
// Tax List Mobile
.amst-tax-list-mobile {
  align-self: stretch;

  // Item
  &__item {
    margin: 0 -16px;
    padding: 12px 16px;
    border-bottom: 1px solid var(--map-base-danube-stroke--2);
    background: var(--theme-ground-level-2-foreground);
    align-self: stretch;
    min-height: 92px;
    box-sizing: border-box;

    // Content
    &__content {
      flex: 1 0 0;
      gap: 6px;
      min-width: 0;
    }

    // Name
    &__name {
      width: 100%;
    }

    // Amount
    &__amount {
      width: 100%;
    }

    // Meta
    &__meta {
      width: 100%;
      color: var(--theme-main-text--1);
    }

    // Action
    &__action {
      align-self: flex-start;
      flex: 0 0 32px;
      width: 32px;
      min-width: 32px;
    }
  }
}
</style>
