<template>
  <!-- Attention Menu -->
  <AmDropdown
    v-if="total > 0"
    trigger="click"
    placement="bottom-end"
    hide-on-click
    popper-background="level-1-foreground"
    popper-class="amst-calendar-attention-menu"
    @command="handleCommand"
  >
    <!-- Trigger -->
    <AmButtonAction
      class="amst-calendar-attention-trigger"
      priority="warning"
      type="fill"
      icon-end="arrow-down"
      icon-end-type="line"
      icon-end-category="arrows"
    >
      {{ t('calendar.attention.count', { count: total }) }}
    </AmButtonAction>
    <!-- /Trigger -->

    <template #dropdown>
      <!-- Queues -->
      <AmDropdownMenu>
        <AmDropdownItem v-if="props.overdueCount > 0" command="overdue">
          {{ t('calendar.overdue.count', { count: props.overdueCount }) }}
        </AmDropdownItem>
        <AmDropdownItem v-if="props.conflictCount > 0" command="conflicts">
          {{ t('calendar.attention.conflicts', { count: props.conflictCount }) }}
        </AmDropdownItem>
        <AmDropdownItem v-if="props.unassignedCount > 0" command="unassigned">
          {{ t('calendar.unassigned.entry.accessible', { count: props.unassignedCount }) }}
        </AmDropdownItem>
      </AmDropdownMenu>
      <!-- /Queues -->
    </template>
  </AmDropdown>
  <!-- /Attention Menu -->
</template>

<script setup lang="ts">
const { t } = useI18n()
const props = defineProps<{
  overdueCount: number
  conflictCount: number
  unassignedCount: number
}>()
const emit = defineEmits<{
  openOverdue: []
  openConflicts: []
  openUnassigned: []
}>()

const total = computed(() => props.overdueCount + props.conflictCount + props.unassignedCount)

const handleCommand = (command: string) => {
  if (command === 'overdue') emit('openOverdue')
  if (command === 'conflicts') emit('openConflicts')
  if (command === 'unassigned') emit('openUnassigned')
}
</script>

<style lang="scss">
// Attention Trigger
.amst-calendar-attention-trigger {
  min-width: 210px;
  line-height: 22px;

  .am-button-action__icon-end .am-icon__svg {
    width: 16px;
    height: 16px;
  }
}

// Attention Menu
.amst-calendar-attention-menu {
  width: 280px;
  max-width: calc(100vw - 32px);
  font-family: Roboto, sans-serif;
}
</style>
