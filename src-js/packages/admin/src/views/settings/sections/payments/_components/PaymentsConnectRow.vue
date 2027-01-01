<template>
  <!-- Connect -->
  <div class="amst-payments-connect am-flex am-flex-direction-column am-gap-16">
    <p class="amst-payments-connect__info am-m-0 regular-14">{{ props.info }}</p>
    <slot />
    <div
      class="amst-payments-connect__row am-flex"
      :class="{ 'amst-payments-connect__row--button-only': props.hideTestMode }"
    >
      <!-- Test Mode -->
      <AmSwitch
        v-if="!props.hideTestMode"
        :model-value="props.testMode"
        :title="props.testModeLabel"
        :aria-label="props.testModeLabel"
        :disabled="props.loading"
        @update:model-value="emit('update:testMode', Boolean($event))"
      />
      <!-- /Test Mode -->
      <AmButtonAction
        class="amst-payments-connect__button"
        native-type="button"
        priority="primary"
        :loading="props.loading"
        @click="emit('connect')"
      >
        {{ props.connectLabel }}
      </AmButtonAction>
    </div>
  </div>
  <!-- /Connect -->
</template>
<script setup lang="ts">
const props = withDefaults(
  defineProps<{
    info: string
    testMode: boolean
    testModeLabel: string
    connectLabel: string
    loading: boolean
    /** Only one mode can be connected (Square without a live middleware): no switch to offer. */
    hideTestMode?: boolean
  }>(),
  { hideTestMode: false },
)
const emit = defineEmits<{ 'update:testMode': [value: boolean]; connect: [] }>()
</script>
<style scoped lang="scss">
.amst-payments-connect {
  container-type: inline-size;
  // Info
  &__info {
    color: var(--theme-main-text--1);
  }
  // Mobile
  &__row {
    flex-direction: column;
    align-items: flex-start;
    gap: 16px;
  }
  &__button {
    width: 100%;
  }
  // Wide Content
  @container (min-width: 440px) {
    &__row {
      flex-direction: row;
      align-items: center;
      justify-content: space-between;
      // Button Only
      &--button-only {
        justify-content: flex-end;
      }
    }
    &__button {
      width: auto;
    }
  }
}
</style>
