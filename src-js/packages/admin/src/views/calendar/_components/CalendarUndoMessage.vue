<template>
  <!-- Undo Notice -->
  <div class="amst-calendar-undo-message" role="status" aria-live="polite" aria-atomic="true">
    <AmAlert type="success" full-width>
      <template #description>
        <div class="am-flex am-align-items-center am-gap-12">
          <span>{{ props.state.message }}</span>
          <button
            v-if="props.state.showAction"
            class="amst-calendar-undo-message__action medium-14 text-link"
            type="button"
            :disabled="props.state.disabled || props.state.working"
            @click="emit('undo')"
          >
            {{ props.actionLabel }}
          </button>
        </div>
      </template>
    </AmAlert>
  </div>
  <!-- /Undo Notice -->
</template>

<script setup lang="ts">
const props = defineProps<{
  actionLabel: string
  state: {
    disabled: boolean
    message: string
    showAction: boolean
    working: boolean
  }
}>()

const emit = defineEmits<{ undo: [] }>()
</script>

<style scoped lang="scss">
.amst-calendar-undo-message {
  // Floating Notice
  position: fixed;
  top: 48px;
  left: 50%;
  transform: translateX(-50%);
  z-index: 6000;
  width: max-content;
  max-width: min(640px, calc(100vw - 32px));

  // Action

  &__action {
    padding: 0;
    border: 0;
    background: transparent;
    cursor: pointer;
    font: inherit;

    &:hover:not(:disabled),
    &:focus-visible:not(:disabled) {
      text-decoration: underline;
    }

    &:disabled {
      opacity: 0.4;
      cursor: not-allowed;
    }
  }
}
</style>
