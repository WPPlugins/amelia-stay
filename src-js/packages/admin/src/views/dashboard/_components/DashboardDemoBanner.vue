<template>
  <!-- Demo Banner -->
  <AmAlert
    type="warning"
    :title="t('dashboard.setup.demo.title')"
    :description="error || t('dashboard.setup.demo.description')"
    :action-text="t('dashboard.setup.demo.remove')"
    :action="remove"
    full-width
  />
  <!-- /Demo Banner -->
</template>

<script setup lang="ts">
import { apiErrorMessage, createApiClient, removeDemoData } from '@ameliastay/shared'
import { WP_AMELIA_STAY_DASHBOARD_PAGE } from '@admin/constants/pages'

const { t } = useI18n()
const { redirectToWordPressAdminPage } = utilRedirect()

const isRemoving = ref(false)
const error = ref('')

/**
 * Everything the demo made goes; a full page load then lands on the welcome setup, since the
 * site has no property any more.
 */
const remove = async () => {
  if (isRemoving.value || !window.confirm(t('dashboard.setup.demo.confirm'))) {
    return
  }

  isRemoving.value = true
  error.value = ''

  try {
    await removeDemoData(createApiClient())
    redirectToWordPressAdminPage(WP_AMELIA_STAY_DASHBOARD_PAGE)
  } catch (caught) {
    error.value = apiErrorMessage(caught) ?? t('dashboard.setup.demo.failed')
    isRemoving.value = false
  }
}
</script>
