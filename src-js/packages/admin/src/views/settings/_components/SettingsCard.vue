<template>
  <section
    class="amst-settings-card am-flex am-flex-direction-column am-gap-16 am-p-16"
    :class="{ 'amst-settings-card--danger': props.danger }"
  >
    <!-- Heading -->
    <div
      class="am-flex am-gap-12"
      :class="props.actionsTop ? 'am-align-items-start' : 'am-align-items-center'"
    >
      <!-- Icon -->
      <div v-if="$slots.icon" class="amst-settings-card__icon am-flex"><slot name="icon" /></div>
      <!-- /Icon -->
      <div class="amst-settings-card__heading am-flex am-flex-direction-column am-gap-2">
        <h2 class="am-m-0 medium-16">{{ props.title }}</h2>
        <p v-if="props.description" class="amst-settings-card__description am-m-0 regular-12">
          {{ props.description }}
        </p>
      </div>
      <!-- Actions -->
      <div
        v-if="$slots.actions"
        class="amst-settings-card__actions am-flex am-align-items-center am-gap-12"
      >
        <slot name="actions" />
      </div>
      <!-- /Actions -->
    </div>
    <!-- /Heading -->
    <slot />
  </section>
</template>
<script setup lang="ts">
const props = withDefaults(
  defineProps<{ title: string; description?: string; danger?: boolean; actionsTop?: boolean }>(),
  { actionsTop: false },
)
</script>
<style scoped lang="scss">
.amst-settings-card {
  min-width: 0;
  border: 1px solid var(--theme-divider);
  border-radius: 8px;
  // Header
  &__heading {
    flex: 1;
    min-width: 0;
  }
  &__icon,
  &__actions {
    flex-shrink: 0;
  }
  // Description
  &__description {
    color: var(--theme-main-text--1);
  }
  // Danger
  &--danger {
    border-color: var(--map-status-error-stroke-0);
  }
  // Info notes are filled in the design; the design system leaves the info type transparent.
  :deep(.am-form-item__info.am-info) {
    --am-info-bgr-color: var(--theme-accent-sky-blue-o10);
  }
}
</style>
