<template>
  <!-- Welcome Page -->
  <ViewPageLayout class="amst-welcome">
    <RouterView />
  </ViewPageLayout>
  <!-- /Welcome Page -->
</template>

<script setup lang="ts">
const { t } = useI18n()

provide('pageTitle', t('welcome.title'))
</script>

<style scoped lang="scss">
// Welcome
.amst-welcome {
  // The content width, not the viewport, decides: the WP admin menu takes 0–160px of it.
  container-type: inline-size;

  :deep(.amst-vp-layout__main) {
    gap: 24px;
    // A focused task, not a dashboard: the sheet takes the content's width and is centred, so a
    // wide screen shows the page background around it instead of an empty white band.
    width: 100%;
    max-width: min(1288px, calc(100% - 48px));
    margin-inline: auto;
    box-sizing: border-box;
  }
}
</style>
