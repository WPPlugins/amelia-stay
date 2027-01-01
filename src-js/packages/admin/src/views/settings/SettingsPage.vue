<template>
  <!-- Settings -->
  <ManagePageLayout
    :parent-title="t('settings.title')"
    :page-title="t(activeSection.labelKey)"
    hide-close
  >
    <!-- Navigation -->
    <template v-if="canManageSettings && isMobile" #tabs><SettingsMenu /></template>
    <template v-if="canManageSettings && !isMobile" #menu><SettingsMenu /></template>
    <!-- /Navigation -->
    <!-- Content -->
    <PageEmptyState v-if="!canManageSettings" :title="t('settings.forbidden')" />
    <div v-else-if="isLoading" aria-busy="true">
      <SettingsSkeleton :section="activeSection.key" />
    </div>
    <div v-else-if="loadError" class="am-flex am-flex-direction-column am-gap-16" role="alert">
      <AmAlert type="error" :title="loadError" full-width />
      <AmButtonAction @click="load">{{ t('settings.retry') }}</AmButtonAction>
    </div>
    <RouterView v-else />
    <!-- /Content -->
    <!-- Save -->
    <template v-if="canManageSettings && showFooter" #footer>
      <AmButtonAction :loading="isSaving" :disabled="saveDisabled" @click="save">{{
        t('common.save')
      }}</AmButtonAction>
    </template>
    <!-- /Save -->
  </ManagePageLayout>
  <!-- /Settings -->
</template>
<script setup lang="ts">
import { AmMessage } from 'amelia-booking-ui'
import { settingsSections } from './settingsSections'
import { useSettingsSectionState } from './useSettingsSectionState'
import SettingsMenu from './_components/SettingsMenu.vue'
import SettingsSkeleton from './_components/SettingsSkeleton.vue'

const { t } = useI18n()
const route = useRoute()
const { isMobile } = utilResponsive()
const { canManageSettings } = useSettingsAccess()
provide(
  'pageTitle',
  computed(() => t('settings.title')),
)
const activeSection = computed(
  () => settingsSections.find((section) => section.routeName === route.name) ?? settingsSections[0],
)
const sectionState = useSettingsSectionState(computed(() => activeSection.value.key))
const { isLoading, loadError, isSaving, saveDisabled, showFooter, load } = sectionState
watch(
  () => activeSection.value.key,
  () => {
    if (canManageSettings.value && !sectionState.isLoaded.value && !loadError.value) void load()
  },
  { immediate: true },
)
const save = async () => {
  const message = await sectionState.save()
  if (message) AmMessage(message)
}
</script>
