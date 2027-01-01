<template>
  <!-- Accommodation Type Manage Menu -->
  <AmMenu
    :default-active="route.path"
    :mode="isMobile ? 'horizontal' : 'vertical'"
    :ellipsis="false"
    router
  >
    <AmMenuItem
      v-for="item in menuItems"
      :key="item.index"
      :icon-name="item.iconName"
      :route="{
        name: item.routeName,
        params: route.params,
        query: route.query,
      }"
      :is-active="isActive(item.routeName)"
      :is-invalid="invalidTabs.includes(item.routeName)"
      :index="item.index"
      :class="{ 'is-active': isActive(item.routeName) }"
    >
      <div class="am-flex am-align-items-center am-gap-8 am-justify-content-between">
        <span>{{ item.label }}</span>
      </div>
    </AmMenuItem>
  </AmMenu>
  <!-- /Accommodation Type Manage Menu -->
</template>

<script setup lang="ts">
import {
  MANAGE_PROPERTY_ACCOMMODATION_TYPE_AMENITIES_PAGE,
  MANAGE_PROPERTY_ACCOMMODATION_TYPE_CONFIGURATION_PAGE,
  MANAGE_PROPERTY_ACCOMMODATION_TYPE_DETAILS_PAGE,
  MANAGE_PROPERTY_ACCOMMODATION_TYPE_PHOTOS_PAGE,
} from '@admin/constants/pages'
import { useAccommodationTypeManageStore } from '@admin/stores/pages/property/accommodationTypeManageStore'

const { isMobile } = utilResponsive()
const route = useRoute()
const { t } = useI18n()
const { invalidTabs } = storeToRefs(useAccommodationTypeManageStore())

const menuItems = computed(() => [
  {
    label: t('property.accommodationTypes.manage.menu.details'),
    iconName: 'details',
    routeName: MANAGE_PROPERTY_ACCOMMODATION_TYPE_DETAILS_PAGE,
    index: 'details',
  },
  {
    label: t('property.accommodationTypes.manage.menu.configuration'),
    iconName: 'settings',
    routeName: MANAGE_PROPERTY_ACCOMMODATION_TYPE_CONFIGURATION_PAGE,
    index: 'configuration',
  },
  {
    label: t('property.accommodationTypes.manage.menu.amenities'),
    iconName: 'star',
    routeName: MANAGE_PROPERTY_ACCOMMODATION_TYPE_AMENITIES_PAGE,
    index: 'amenities',
  },
  {
    label: t('property.accommodationTypes.manage.menu.photos'),
    iconName: 'image-gallery',
    routeName: MANAGE_PROPERTY_ACCOMMODATION_TYPE_PHOTOS_PAGE,
    index: 'photos',
  },
])

const isActive = (routeName: string) => {
  return route.matched.some(({ name }) => name === routeName)
}
</script>
