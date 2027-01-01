<template>
  <!-- Tax Manage Menu -->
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
  <!-- /Tax Manage Menu -->
</template>

<script setup lang="ts">
import {
  MANAGE_TAX_APPLICABILITY_PAGE,
  MANAGE_TAX_CALCULATION_PAGE,
  MANAGE_TAX_DETAILS_PAGE,
} from '@admin/constants/pages'
import { useChargeManageStore } from '@admin/stores/pages/pricing/chargeManageStore'

const { isMobile } = utilResponsive()
const route = useRoute()
const { t } = useI18n()
const { invalidTabs } = storeToRefs(useChargeManageStore())

const menuItems = computed(() => [
  {
    label: t('pricing.tax.form.menu.details'),
    iconName: 'details',
    routeName: MANAGE_TAX_DETAILS_PAGE,
    index: 'details',
  },
  {
    label: t('pricing.tax.form.menu.calculation'),
    iconName: 'pie-chart',
    routeName: MANAGE_TAX_CALCULATION_PAGE,
    index: 'calculation',
  },

  {
    label: t('pricing.tax.form.menu.applicability'),
    iconName: 'filter',
    routeName: MANAGE_TAX_APPLICABILITY_PAGE,
    index: 'applicability',
  },
])

const isActive = (routeName: string) => {
  return route.matched.some(({ name }) => name === routeName)
}
</script>
