<template>
  <!-- Field Error: the field's message for assistive technology (AmFormItem shows it on screen) -->
  <span :id="props.id" class="amst-welcome-ai-field-error" role="alert">{{ props.text }}</span>
  <!-- /Field Error -->
</template>

<script setup lang="ts">
/**
 * AmFormItem's info line has no id and is not announced: this hidden copy is, and its id is what
 * the field names in `aria-describedby`. Rendered only while the error shows, so it is announced
 * when it appears.
 */
const props = defineProps<{ id: string; text: string }>()
</script>

<style scoped lang="scss">
// Field Error: visually hidden
.amst-welcome-ai-field-error {
  position: absolute;
  width: 1px;
  height: 1px;
  overflow: hidden;
  clip-path: inset(50%);
  white-space: nowrap;
}
</style>
