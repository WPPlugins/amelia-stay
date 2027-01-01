<template>
  <!-- Guest Manage Menu -->
  <AmMenu
    :default-active="route.path"
    :mode="isMobile ? 'horizontal' : 'vertical'"
    :ellipsis="false"
    router
  >
    <!-- Details -->
    <AmMenuItem
      icon-name="details"
      :route="{
        name: MANAGE_GUEST_DETAILS_PAGE,
        params: route.params,
        query: route.query,
      }"
      :is-active="isActive(MANAGE_GUEST_DETAILS_PAGE)"
      index="details"
      :class="{ 'is-active': isActive(MANAGE_GUEST_DETAILS_PAGE) }"
    >
      <div class="am-flex am-align-items-center am-gap-8 am-justify-content-between">
        <span>{{ t('guests.manage.menu.details') }}</span>
      </div>
    </AmMenuItem>
    <!-- /Details -->
  </AmMenu>
  <!-- /Guest Manage Menu -->
</template>

<script setup lang="ts">
const { isMobile } = utilResponsive()
const route = useRoute()
const { t } = useI18n()

const isActive = (routeName: string) => {
  return route.matched.some(({ name }) => name === routeName)
}
</script>
