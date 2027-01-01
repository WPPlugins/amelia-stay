<template>
  <!-- Content -->
  <span class="amst-calendar-create-menu-item">
    <span class="medium-14">
      {{ props.title }}
    </span>
    <span class="regular-12 text-secondary">
      {{ props.description }}
    </span>
  </span>
  <!-- /Content -->
</template>

<script setup lang="ts">
interface Props {
  title: string
  description: string
}

const props = defineProps<Props>()
</script>

<style lang="scss">
// Content
.amst-calendar-create-menu-item {
  display: flex;
  flex: 1;
  flex-direction: column;
  gap: 2px;
  justify-content: center;
  align-self: stretch;
  min-width: 0;
  padding: 8px 0;
  box-sizing: border-box;
  color: var(--map-base-yankees-text-0);

  span {
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }
}
</style>
