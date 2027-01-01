<template>
  <ContextMenu />
  <!-- Page notices: pages teleport their own alerts here -->
  <div id="amst-page-notices" class="amst-page-notices"></div>
  <!-- /Page notices -->
  <RouterView />
  <ActionEntityDialog />
</template>
<style lang="scss">
// Page notices
.amst-page-notices {
  display: flex;
  flex-direction: column;
  gap: 8px;

  &:empty {
    display: none;
  }

  // Tablet & Up
  @include tablet-and-up {
    padding: 24px 24px 0;
  }
}
</style>
