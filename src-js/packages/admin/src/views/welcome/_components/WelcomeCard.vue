<template>
  <div class="amst-welcome-card">
    <slot />
  </div>
</template>

<style scoped lang="scss">
// Card: the bordered shell shared by the final step's cards
.amst-welcome-card {
  padding: 16px;
  border: 1px solid var(--theme-divider);
  border-radius: 12px;
  background: var(--theme-ground-level-1-foreground);
}
</style>
