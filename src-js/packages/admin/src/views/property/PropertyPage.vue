<template>
  <!-- Property Page -->
  <ViewPageLayout class="amst-property" :active-tab="activeTab" @tab-change="handleTabChange">
    <!-- General -->
    <AmTabPane :name="VIEW_PROPERTY_GENERAL_PAGE" :label="t('property.tabs.general')" lazy>
      <PropertyGeneralTab :state="general" />
    </AmTabPane>
    <!-- /General -->
    <AmTabPane
      :name="VIEW_PROPERTY_ACCOMMODATION_TYPES_PAGE"
      :label="t('property.tabs.accommodationTypes')"
      lazy
    >
      <!-- Accommodation Types -->
      <AccommodationTypesTab v-if="visitedTabs.has(VIEW_PROPERTY_ACCOMMODATION_TYPES_PAGE)" />
      <!-- /Accommodation Types -->
    </AmTabPane>
    <AmTabPane
      :name="VIEW_PROPERTY_ACCOMMODATIONS_PAGE"
      :label="t('property.tabs.accommodations')"
      lazy
    >
      <!-- Accommodations -->
      <AccommodationsTab v-if="visitedTabs.has(VIEW_PROPERTY_ACCOMMODATIONS_PAGE)" />
      <!-- /Accommodations -->
    </AmTabPane>
    <AmTabPane :name="VIEW_PROPERTY_AMENITIES_PAGE" :label="t('property.tabs.amenities')" lazy>
      <!-- Amenities -->
      <AmenitiesTab v-if="visitedTabs.has(VIEW_PROPERTY_AMENITIES_PAGE)" />
      <!-- /Amenities -->
    </AmTabPane>
    <!-- Save -->
    <template
      v-if="
        activeTab === VIEW_PROPERTY_GENERAL_PAGE && general.saved.value && !general.loading.value
      "
      #footer
    >
      <div class="amst-property__save am-flex am-justify-content-end">
        <AmButtonAction
          :loading="general.saving.value"
          :disabled="general.saving.value"
          @click="general.save"
        >
          {{ t('common.save') }}
        </AmButtonAction>
      </div>
    </template>
    <!-- /Save -->
  </ViewPageLayout>
  <!-- Unsaved Changes -->
  <AmDialog
    v-if="navigation.pending.value"
    :model-value="true"
    :title="t('property.general.discardTitle')"
    width="475"
    @update:model-value="navigation.keepEditing"
  >
    <div class="regular-14">{{ t('property.general.discardBody') }}</div>
    <template #footer>
      <AmButtonAction priority="secondary" type="border" @click="navigation.keepEditing">{{
        t('property.general.keepEditing')
      }}</AmButtonAction>
      <AmButtonAction @click="navigation.discard">{{
        t('property.general.discard')
      }}</AmButtonAction>
    </template>
  </AmDialog>
  <!-- /Unsaved Changes -->
  <!-- /Property Page -->
</template>

<script setup lang="ts">
import {
  VIEW_PROPERTY_ACCOMMODATIONS_PAGE,
  VIEW_PROPERTY_ACCOMMODATION_TYPES_PAGE,
  VIEW_PROPERTY_AMENITIES_PAGE,
  VIEW_PROPERTY_GENERAL_PAGE,
} from '@admin/constants/pages'
import AccommodationTypesTab from './accommodation-types/AccommodationTypesTab.vue'
import AccommodationsTab from './accommodations/AccommodationsTab.vue'
import AmenitiesTab from './amenities/AmenitiesTab.vue'
import PropertyGeneralTab from './general/PropertyGeneralTab.vue'
import { usePropertyGeneral } from './general/usePropertyGeneral'
import { usePropertyGeneralNavigation } from './general/usePropertyGeneralNavigation'

const { t } = useI18n()
const route = useRoute()
const router = useRouter()

provide('pageTitle', t('property.title'))

const routeByTab = {
  [VIEW_PROPERTY_GENERAL_PAGE]: { name: VIEW_PROPERTY_GENERAL_PAGE },
  [VIEW_PROPERTY_ACCOMMODATION_TYPES_PAGE]: { name: VIEW_PROPERTY_ACCOMMODATION_TYPES_PAGE },
  [VIEW_PROPERTY_ACCOMMODATIONS_PAGE]: { name: VIEW_PROPERTY_ACCOMMODATIONS_PAGE },
  [VIEW_PROPERTY_AMENITIES_PAGE]: { name: VIEW_PROPERTY_AMENITIES_PAGE },
}

const tabNames = Object.keys(routeByTab)
const visitedTabs = ref(new Set<string>())

const activeTab = computed(() => {
  const routeName = String(route.name ?? '')

  return tabNames.includes(routeName) ? routeName : VIEW_PROPERTY_GENERAL_PAGE
})

watch(activeTab, (tab) => visitedTabs.value.add(tab), { immediate: true })

const general = usePropertyGeneral(() => activeTab.value === VIEW_PROPERTY_GENERAL_PAGE)
const navigation = usePropertyGeneralNavigation(general)

const handleTabChange = (tab: string) => {
  const tabRoute = routeByTab[tab as keyof typeof routeByTab]

  if (!tabRoute || route.name === tabRoute.name) {
    return
  }

  void router.push(tabRoute)
}
</script>

<style scoped lang="scss">
.amst-property {
  // Mobile footer
  &__save :deep(.am-button-action) {
    width: 100%;
  }
  // Tablet & Up
  @include tablet-and-up {
    &__save :deep(.am-button-action) {
      width: auto;
    }
  }
}
</style>
