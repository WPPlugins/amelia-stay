<template>
  <!-- Usage Tracking: the switch and note of Settings › General -->
  <WelcomeCard class="amst-welcome-usage-tracking am-flex am-flex-direction-column am-gap-16">
    <AmSwitch
      :model-value="model"
      :title="t('settings.general.usageTrackingToggle')"
      :description="t('settings.general.usageTrackingToggleHint')"
      @update:model-value="model = $event"
    />
    <AmAlert type="info" full-width>
      <template #description>
        <div class="am-flex am-align-items-center am-gap-12">
          <AmIcon
            name="info"
            size="l"
            outer-size="16px"
            color="var(--map-base-danube-symbol-2)"
            class="am-flex-shrink-0"
          />
          <p class="am-m-0 regular-12">
            {{ t('settings.general.usageTrackingNote') }}
            {{ ' ' }}
            <a
              :href="USAGE_TRACKING_PRIVACY_POLICY_URL"
              target="_blank"
              rel="noopener noreferrer"
              class="amst-welcome-usage-tracking__privacy-link"
            >
              {{ t('settings.general.usageTrackingPrivacy') }}
            </a>
          </p>
        </div>
      </template>
    </AmAlert>
  </WelcomeCard>
  <!-- /Usage Tracking -->
</template>

<script setup lang="ts">
import { USAGE_TRACKING_PRIVACY_POLICY_URL } from '@admin/constants/links'
import WelcomeCard from './WelcomeCard.vue'

const model = defineModel<boolean>({ required: true })
const { t } = useI18n()
</script>

<style scoped lang="scss">
.amst-welcome-usage-tracking {
  // Link: the brand link colour of the admin's other text links
  &__privacy-link {
    color: var(--map-brand-primary-symbol-0);
    text-decoration: underline;
  }
}
</style>
