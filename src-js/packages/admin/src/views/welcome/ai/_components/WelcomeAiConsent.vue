<template>
  <div class="amst-welcome-ai-consent">
    <!-- Header -->
    <div class="am-flex am-flex-direction-column am-gap-8">
      <span class="medium-24">{{ t('welcome.ai.consent.title') }}</span>
      <span class="regular-16 text-secondary">{{ t('welcome.ai.consent.description') }}</span>
    </div>
    <!-- /Header -->

    <!-- What Is Sent / Not Sent / Where -->
    <div class="amst-welcome-ai-consent__facts">
      <div class="amst-welcome-ai-consent__fact">
        <AmIcon name="check-circle" color="var(--map-status-success-symbol-0)" />
        <div class="am-flex am-flex-direction-column am-gap-4">
          <span class="medium-16">{{ t('welcome.ai.consent.sentTitle') }}</span>
          <ul class="amst-welcome-ai-consent__list regular-14 text-secondary">
            <li v-for="item in SENT_ITEMS" :key="item">{{ t(`welcome.ai.consent.${item}`) }}</li>
          </ul>
        </div>
      </div>

      <div class="amst-welcome-ai-consent__fact">
        <AmIcon name="close" color="var(--map-status-error-symbol-0)" />
        <div class="am-flex am-flex-direction-column am-gap-4">
          <span class="medium-16">{{ t('welcome.ai.consent.notSentTitle') }}</span>
          <span class="regular-14 text-secondary">{{ t('welcome.ai.consent.notSent') }}</span>
        </div>
      </div>

      <div class="amst-welcome-ai-consent__fact">
        <AmIcon name="info" color="var(--map-base-danube-symbol-2)" />
        <div class="am-flex am-flex-direction-column am-gap-4">
          <span class="medium-16">{{ t('welcome.ai.consent.whereTitle') }}</span>
          <span class="regular-14 text-secondary">
            {{ t('welcome.ai.consent.where') }}
            <a :href="AI_SETUP_PRIVACY_POLICY_URL" target="_blank" rel="noopener noreferrer">
              {{ t('welcome.ai.consent.privacyPolicy') }}
            </a>
            ·
            <a :href="AI_SETUP_TERMS_URL" target="_blank" rel="noopener noreferrer">
              {{ t('welcome.ai.consent.terms') }}
            </a>
          </span>
        </div>
      </div>
    </div>
    <!-- /What Is Sent / Not Sent / Where -->

    <!-- Error -->
    <AmAlert v-if="registerError" type="error" :description="registerErrorLabel" full-width />
    <!-- /Error -->

    <!-- Actions -->
    <div class="am-flex am-gap-16 am-flex-wrap">
      <AmButtonAction priority="secondary" :disabled="isRegistering" @click="emit('manual')">
        {{ t('welcome.ai.consent.decline') }}
      </AmButtonAction>
      <AmButtonAction :loading="isRegistering" @click="registerAndStart">
        {{ t('welcome.ai.consent.agree') }}
      </AmButtonAction>
    </div>
    <!-- /Actions -->
  </div>
</template>

<script setup lang="ts">
import { AI_SETUP_PRIVACY_POLICY_URL, AI_SETUP_TERMS_URL } from '@admin/constants/links'
import { useWelcomeAiStore } from '@admin/stores/pages/welcome/welcomeAiStore'

/** Everything the site sends once the user agrees; the readme's External services lists the same. */
const SENT_ITEMS = ['sentSite', 'sentPlugin', 'sentSetup', 'sentResult'] as const

const emit = defineEmits<{ manual: [] }>()

const { t } = useI18n()

const store = useWelcomeAiStore()
const { isRegistering, registerError } = storeToRefs(store)
const { registerAndStart } = store

/** The site cannot be verified from the AI service (local, private or subdirectory install). */
const registerErrorLabel = computed(() =>
  registerError.value?.code === 'NOT_ELIGIBLE'
    ? t('welcome.ai.consent.notEligible')
    : t('welcome.ai.connectFailed'),
)
</script>

<style scoped lang="scss">
// Consent
.amst-welcome-ai-consent {
  display: flex;
  flex-direction: column;
  gap: 24px;
  max-width: 640px;
  margin: 0 auto;
  padding: 24px 0;

  // Facts
  &__facts {
    display: flex;
    flex-direction: column;
    gap: 16px;
    padding: 20px;
    border: 1px solid var(--theme-divider);
    border-radius: 12px;
  }

  // Fact
  &__fact {
    display: flex;
    gap: 12px;
    align-items: flex-start;
  }

  // List
  &__list {
    display: flex;
    flex-direction: column;
    gap: 4px;
    margin: 0;
    padding-inline-start: 16px;
    list-style: disc;
  }
}
</style>
