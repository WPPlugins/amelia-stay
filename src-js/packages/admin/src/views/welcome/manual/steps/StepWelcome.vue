<template>
  <div class="amst-welcome-start am-flex am-flex-direction-column am-gap-16">
    <!-- Demo Failed -->
    <AmAlert v-if="demoError" type="error" :description="demoError" role="status" full-width />
    <!-- /Demo Failed -->

    <!-- Choices -->
    <div class="amst-welcome-start__options">
      <!-- Set Up -->
      <div class="amst-welcome-start__option amst-welcome-start__option--recommended">
        <AmIcon name="notes-tips" size="l" color="var(--map-brand-primary-symbol-0)" />
        <span class="medium-18">{{ t('welcome.manual.setUp.title') }}</span>
        <span class="regular-14 text-secondary amst-welcome-start__description">
          {{ t('welcome.manual.setUp.description') }}
        </span>
        <AmButtonAction :disabled="isInstallingDemo" @click="startSetup">
          {{ t('welcome.manual.setUp.action') }}
        </AmButtonAction>
      </div>
      <!-- /Set Up -->

      <!-- Demo -->
      <div class="amst-welcome-start__option">
        <AmIcon name="eye-opened" size="l" color="var(--map-brand-primary-symbol-0)" />
        <span class="medium-18">{{ t('welcome.manual.demo.title') }}</span>
        <span class="regular-14 text-secondary amst-welcome-start__description">
          {{ t('welcome.manual.demo.description') }}
        </span>
        <AmButtonAction
          priority="secondary"
          type="border"
          :loading="isInstallingDemo"
          @click="exploreDemo"
        >
          {{ t('welcome.manual.demo.action') }}
        </AmButtonAction>
      </div>
      <!-- /Demo -->
    </div>
    <!-- /Choices -->
  </div>
</template>

<script setup lang="ts">
import { apiErrorMessage, createApiClient, installDemoData } from '@ameliastay/shared'
import {
  VIEW_WELCOME_MANUAL_PROPERTY_PAGE,
  WP_AMELIA_STAY_DASHBOARD_PAGE,
} from '@admin/constants/pages'

const { t } = useI18n()
const router = useRouter()
const { redirectToWordPressAdminPage } = utilRedirect()

const isInstallingDemo = ref(false)
const demoError = ref('')

const startSetup = () => {
  void router.push({ name: VIEW_WELCOME_MANUAL_PROPERTY_PAGE })
}

/** A sample property to look around; the dashboard opens with it (a full page load). */
const exploreDemo = async () => {
  if (isInstallingDemo.value) {
    return
  }

  isInstallingDemo.value = true
  demoError.value = ''

  try {
    const result = await installDemoData(createApiClient())

    // A failed run created nothing: say so and let it be tried again.
    if (result.outcome === 'failed') {
      demoError.value = t('welcome.manual.demo.failed')
      isInstallingDemo.value = false

      return
    }

    redirectToWordPressAdminPage(WP_AMELIA_STAY_DASHBOARD_PAGE)
  } catch (caught) {
    demoError.value = apiErrorMessage(caught) ?? t('welcome.manual.demo.failed')
    isInstallingDemo.value = false
  }
}
</script>

<style scoped lang="scss">
// Welcome Start
.amst-welcome-start {
  // Options
  &__options {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;

    // Mobile
    @container (max-width: 640px) {
      grid-template-columns: minmax(0, 1fr);
    }
  }

  // Option
  &__option {
    display: flex;
    flex-direction: column;
    align-items: flex-start;
    gap: 12px;
    padding: 24px;
    border: 1px solid var(--theme-divider);
    border-radius: 12px;
    background: var(--theme-ground-level-1-foreground);
  }

  // Recommended
  &__option--recommended {
    border-color: var(--map-brand-primary-stroke-0);
  }

  // Description
  &__description {
    flex: 1;
  }
}
</style>
