<template>
  <!-- External Block -->
  <AmDialog
    :model-value="open"
    width="475"
    show-close
    :title="t('calendar.externalBlockDialog.title', { number: roomNumber })"
    :subtitle="t('calendar.block.assignmentBody', { number: roomNumber })"
    @update:model-value="handleVisibility"
  >
    <!-- Connections -->
    <div class="am-flex am-flex-direction-column am-gap-12">
      <div
        v-for="(block, index) in visibleBlocks"
        :key="`${block.id}:${index}`"
        class="amst-external-block-dialog__card am-flex am-align-items-center am-gap-12 am-px-16 am-py-12"
      >
        <div class="amst-external-block-dialog__text am-flex am-flex-direction-column am-gap-2">
          <span class="medium-14">{{ t('calendar.block.title') }}</span>
          <span class="regular-12 text-secondary">{{
            t(
              'calendar.block.assignmentCardMeta',
              {
                range: dateRangeLabel(block.start_date, block.end_date, locale),
                nights: nightsBetween(block.start_date, block.end_date),
              },
              nightsBetween(block.start_date, block.end_date),
            )
          }}</span>
        </div>
      </div>
      <span v-if="blocks.length > 5" class="regular-12 text-secondary">{{
        t('calendar.externalBlockDialog.more', { count: blocks.length - 5 })
      }}</span>
    </div>
    <!-- /Connections -->
    <template #footer>
      <div
        class="amst-external-block-dialog__actions am-flex am-justify-content-end am-gap-12"
        :class="{ 'is-mobile': isMobile }"
      >
        <AmButtonAction type="border" :disabled="loading" @click="close">{{
          t('calendar.externalBlockDialog.close')
        }}</AmButtonAction>
        <AmButtonAction v-if="changeRoom" :loading="loading" @click="emit('changeRoom')">{{
          t('calendar.externalBlockDialog.changeRoom')
        }}</AmButtonAction>
      </div>
    </template>
  </AmDialog>
  <!-- /External Block -->
</template>
<script setup lang="ts">
import type { ICalExternalBlock } from '@ameliastay/shared'
import { dateRangeLabel, nightsBetween } from '@admin/views/calendar/dateRange'

const { t, locale } = useI18n()
const { isMobile } = utilResponsive()
const open = defineModel<boolean>({ default: false })
const props = defineProps<{
  roomNumber: string
  blocks: ICalExternalBlock[]
  changeRoom: boolean
  loading?: boolean
}>()
const emit = defineEmits<{ changeRoom: []; close: [] }>()
const visibleBlocks = computed(() => props.blocks.slice(0, 5))
const close = () => {
  open.value = false
  emit('close')
}
const handleVisibility = (visible: boolean) => {
  if (!visible) close()
  else open.value = true
}
</script>
<style scoped lang="scss">
.amst-external-block-dialog {
  // Connections
  &__card {
    background: var(--map-base-danube-fill--3);
    border-radius: 8px;
  }
  &__text {
    min-width: 0;
    overflow-wrap: anywhere;
  }
  // Mobile Actions
  &__actions.is-mobile {
    width: 100%;
    > * {
      flex: 1;
    }
  }
}
</style>
