<template>
  <AmPopover
    placement="top"
    :title="props.title"
    :width="208"
    trigger="click"
    :content="props.content"
    :persistent="false"
    @click.stop
  >
    <template #reference>
      <AmIcon
        name="note"
        type="line"
        color="var(--map-base-danube-symbol-2)"
        color-hover="var(--map-brand-primary-symbol-0)"
      />
    </template>
  </AmPopover>
</template>

<script setup lang="ts">
interface Props {
  title: string
  content: string
}

const props = defineProps<Props>()
</script>
