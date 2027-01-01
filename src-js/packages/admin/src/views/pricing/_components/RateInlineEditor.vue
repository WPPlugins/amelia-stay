<template>
  <!-- Inline Base Editor -->
  <div
    ref="root"
    class="amst-rate-inline am-flex am-align-items-center am-justify-content-center"
    @pointerdown.stop
  >
    <RateMoneyInput
      v-model="amount"
      :currency="currency"
      :disabled="locked"
      :aria-label="t('pricing.base', { currency })"
      @keydown.enter.prevent="save"
      @keydown.esc.prevent="cancel"
    />
    <Teleport to="body">
      <CalendarDateRangeActionBar
        v-if="!hideActions"
        class="amst-rate-inline__bar"
        :style="barStyle"
        :locale="locale"
        :timezone="timezone"
        :close-label="t('pricing.cancel')"
        :close-disabled="locked"
        @close="cancel"
      >
        <template #summary>
          <span class="am-flex am-flex-direction-column am-gap-4">
            <span :title="summary">{{ summary }}</span>
            <span v-if="errorMessage" class="amst-rate-inline__error regular-12" role="alert">{{
              errorMessage
            }}</span>
          </span>
        </template>
        <template #actions>
          <AmButtonAction
            class="amst-rate-inline__cancel"
            priority="white"
            :disabled="locked"
            @click="cancel"
            >{{ t('pricing.cancel') }}</AmButtonAction
          >
          <AmButtonAction :loading="editor.saving.value" :disabled="!canSave" @click="save">{{
            t(editor.uncertain.value ? 'pricing.retry' : 'pricing.inlineSave')
          }}</AmButtonAction>
        </template>
      </CalendarDateRangeActionBar>
    </Teleport>
  </div>
  <!-- /Inline Base Editor -->
</template>
<script setup lang="ts">
import type { RateCalendarCell } from '@ameliastay/shared'
import { AmMessage } from 'amelia-booking-ui'
import { useElementBounding } from '@vueuse/core'
import { DateTime } from 'luxon'
import CalendarDateRangeActionBar from '../../calendar/_components/CalendarDateRangeActionBar.vue'
import { amountToCents } from '../rateCalendar'
import { usePricingEditor } from '../usePricingEditor'
import RateMoneyInput from './RateMoneyInput.vue'
const { t, locale } = useI18n()
const { formatCompactPrice } = utilPrice()
const props = defineProps<{
  propertyId: number
  cell: RateCalendarCell
  currency: string
  typeName: string
  timezone: string
  hideActions?: boolean
}>()
const emit = defineEmits<{ close: []; saved: []; stale: [] }>()
const root = ref<HTMLElement>()
const { left: gridLeft, width: gridWidth } = useElementBounding(
  computed(() => root.value?.closest<HTMLElement>('.amst-rate-grid')),
)
const amount = shallowRef<number | null>(
  props.cell.amount_cents == null ? null : props.cell.amount_cents / 100,
)
const editor = usePricingEditor(() => props.propertyId)
const locked = computed(() => editor.saving.value || editor.uncertain.value)
const dirty = computed(() =>
  props.cell.amount_cents === null
    ? amount.value !== null
    : amountToCents(amount.value) !== props.cell.amount_cents,
)
const canSave = computed(
  () =>
    !editor.saving.value &&
    (editor.uncertain.value || (dirty.value && !!editor.preview.value && !editor.pending.value)),
)
defineExpose({ dirty, locked })
const errorMessage = computed(() =>
  amountToCents(amount.value) === null ? t('pricing.amountInvalid') : editor.error.value,
)
const barStyle = computed(() =>
  gridWidth.value
    ? {
        left: `${gridLeft.value + gridWidth.value / 2}px`,
        width: `${Math.min(960, gridWidth.value)}px`,
      }
    : undefined,
)
const effectiveCents = computed(() => {
  const after = editor.preview.value?.changes.find(
    (change) =>
      change.rate_plan_id === props.cell.rate_plan_id &&
      change.accommodation_type_id === props.cell.accommodation_type_id,
  )?.after?.amount_adjusted_cents
  return typeof after === 'number' ? after : props.cell.amount_adjusted_cents
})
const summary = computed(() =>
  t(
    editor.preview.value && amountToCents(amount.value) === effectiveCents.value
      ? 'pricing.inlineSummaryEqual'
      : 'pricing.inlineSummary',
    {
      type: props.typeName,
      date: DateTime.fromISO(props.cell.date, { zone: props.timezone })
        .setLocale(locale.value.replace('_', '-'))
        .toFormat('LLL d'),
      base: money(amountToCents(amount.value)),
      effective:
        amountToCents(amount.value) === null
          ? t('common.emptyValue')
          : editor.preview.value
            ? money(effectiveCents.value)
            : t('pricing.loading'),
    },
  ),
)
let timer: ReturnType<typeof setTimeout> | undefined
watch(
  amount,
  () => {
    clearTimeout(timer)
    editor.invalidate()
    const cents = amountToCents(amount.value)
    if (cents !== null)
      timer = setTimeout(() => {
        void editor.review({
          kind: 'date',
          input: {
            rate_plan_id: props.cell.rate_plan_id,
            accommodation_type_id: props.cell.accommodation_type_id,
            date: props.cell.date,
            amount_cents: cents,
          },
        })
      }, 250)
  },
  { immediate: true },
)
onMounted(() => {
  const input = root.value?.querySelector('input')
  input?.focus()
  input?.select()
})
onBeforeUnmount(() => {
  clearTimeout(timer)
  editor.reset()
})
const cancel = () => {
  if (!locked.value) emit('close')
}
const money = (cents: number | null) =>
  cents === null ? t('common.emptyValue') : formatCompactPrice(cents / 100, props.currency)
const save = async () => {
  if (!canSave.value) return
  const result = await editor.commit()
  if (result === 'saved') {
    AmMessage({ message: t('pricing.saved'), type: 'success' })
    emit('saved')
  } else if (result === 'stale') emit('stale')
}
</script>
<style scoped lang="scss">
.amst-rate-inline {
  position: relative;
  z-index: 3;
  padding: 12px 4px;
  min-height: 68px;
  min-width: 0;
  box-sizing: border-box;
  // Keep the money field inside even the narrowest calendar column.
  :deep(.el-input) {
    width: 100%;
    min-width: 0;
  }
  :deep(.el-input .el-input__wrapper) {
    padding-inline: 4px;
    min-width: 0;
    gap: 2px;
    background: var(--theme-ground-level-1-foreground);
  }
  :deep(.el-input__inner) {
    min-width: 0;
    text-align: start;
  }
  :deep(.el-input .el-input__inner),
  :deep(.el-input__prefix-inner > span),
  :deep(.el-input__suffix-inner > span) {
    font-size: 14px;
    line-height: 20px;
  }
  // Actions remain within the calendar, clear of the WordPress sidebar.
  &__bar {
    z-index: 100;
    :deep(.amst-calendar-date-range-actions__summary) {
      white-space: normal;
    }
  }
  &__cancel {
    color: var(--amst-calendar-action-secondary-text);
    :deep(*) {
      color: var(--amst-calendar-action-secondary-text);
    }
  }
  &__error {
    white-space: normal;
  }
}
</style>
