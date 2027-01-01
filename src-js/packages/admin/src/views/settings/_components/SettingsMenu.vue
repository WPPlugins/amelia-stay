<template>
  <!-- Sections -->
  <AmMenu
    :class="{ 'am-force-desktop': !isMobile }"
    :default-active="route.path"
    :mode="isMobile ? 'horizontal' : 'vertical'"
    :ellipsis="false"
    router
  >
    <AmMenuItem
      v-for="section in settingsSections"
      :key="section.key"
      :index="`/${section.path}`"
      :icon-name="section.iconName"
      :route="{ name: section.routeName }"
      :is-active="route.name === section.routeName"
      :class="{ 'is-active': route.name === section.routeName }"
    >
      <div class="am-flex am-align-items-center am-gap-8 am-justify-content-between">
        <span>{{ t(section.labelKey) }}</span>
      </div>
    </AmMenuItem>
  </AmMenu>
  <!-- /Sections -->
</template>
<script setup lang="ts">
import { settingsSections } from '../settingsSections'
const { isMobile } = utilResponsive()
const route = useRoute()
const { t } = useI18n()
</script>
