<template>
  <div class="amst-welcome-choice">
    <!-- Header -->
    <div class="am-flex am-flex-direction-column am-gap-8">
      <span class="medium-24">{{ t('welcome.choice.title') }}</span>
      <span class="regular-16 text-secondary">{{ t('welcome.choice.subtitle') }}</span>
    </div>
    <!-- /Header -->

    <!-- Choices: the AI setup is the recommended one, the manual form stays in plain sight -->
    <div class="amst-welcome-choice__options">
      <!-- AI Loading -->
      <AmSkeleton
        v-if="!isStatusLoaded"
        animated
        class="amst-welcome-choice__option"
        role="status"
        :aria-label="t('welcome.choice.loading')"
      >
        <template #template>
          <div class="am-flex am-flex-direction-column am-gap-12">
            <AmSkeletonItem class="amst-welcome-choice__skeleton-title" />
            <AmSkeletonItem class="amst-welcome-choice__skeleton-line" />
            <AmSkeletonItem class="amst-welcome-choice__skeleton-line" />
            <AmSkeletonItem class="amst-welcome-choice__skeleton-button" />
          </div>
        </template>
      </AmSkeleton>
      <!-- /AI Loading -->

      <!-- AI -->
      <div
        v-else-if="showsAiChoice"
        class="amst-welcome-choice__option amst-welcome-choice__option--recommended"
      >
        <div
          class="amst-welcome-choice__top am-flex am-align-items-center am-justify-content-between"
        >
          <AmIcon name="chat-round-dots" size="l" color="var(--map-brand-primary-symbol-0)" />
          <AmBadge color="primary" size="s">{{ t('welcome.choice.aiRecommended') }}</AmBadge>
        </div>
        <span class="medium-18">{{ t('welcome.choice.aiTitle') }}</span>
        <span class="regular-14 text-secondary">
          {{ t('welcome.choice.aiDescription') }}
        </span>

        <!-- AI Benefits -->
        <ul class="amst-welcome-choice__benefits">
          <li
            v-for="benefit in AI_BENEFITS"
            :key="benefit"
            class="am-flex am-align-items-center am-gap-8 regular-14"
          >
            <AmIcon name="check" size="s" color="var(--map-brand-primary-symbol-0)" />
            <span>{{ t(`welcome.choice.${benefit}`) }}</span>
          </li>
        </ul>
        <!-- /AI Benefits -->

        <AmButtonAction @click="openAi">
          {{ t('welcome.choice.aiAction') }}
        </AmButtonAction>
      </div>
      <!-- /AI -->

      <!-- Manual -->
      <div class="amst-welcome-choice__option">
        <AmIcon name="notes-tips" size="l" color="var(--map-brand-primary-symbol-0)" />
        <span class="medium-18">{{ t('welcome.choice.manualTitle') }}</span>
        <span class="regular-14 text-secondary amst-welcome-choice__description">
          {{ t('welcome.choice.manualDescription') }}
        </span>
        <AmButtonAction priority="secondary" type="border" @click="openManual">
          {{ t('welcome.choice.manualAction') }}
        </AmButtonAction>
      </div>
      <!-- /Manual -->
    </div>
    <!-- /Choices -->

    <!-- Service Busy: why the manual form stands alone -->
    <p
      v-if="isStatusLoaded && showsAiUsedUp"
      class="amst-welcome-choice__note regular-14 text-secondary"
      role="status"
    >
      {{ t('welcome.choice.aiUsedUp') }}
    </p>
    <!-- /Service Busy -->
  </div>
</template>

<script setup lang="ts">
import { VIEW_WELCOME_AI_PAGE, VIEW_WELCOME_MANUAL_WELCOME_PAGE } from '@admin/constants/pages'
import { useWelcomeAiStore } from '@admin/stores/pages/welcome/welcomeAiStore'

/** What the assistant sets up beyond the manual form, as label keys. */
const AI_BENEFITS = ['aiBenefitRooms', 'aiBenefitPolicies', 'aiBenefitTaxes'] as const

const { t } = useI18n()
const router = useRouter()

const store = useWelcomeAiStore()
const { isStatusLoaded, showsAiChoice, showsAiUsedUp } = storeToRefs(store)

const openAi = () => {
  void router.push({ name: VIEW_WELCOME_AI_PAGE })
}

const openManual = () => {
  void router.push({ name: VIEW_WELCOME_MANUAL_WELCOME_PAGE })
}

// The manual form never waits for the AI service: only the AI choice shows a placeholder.
if (!isStatusLoaded.value) {
  void store.loadStatus()
}
</script>

<style scoped lang="scss">
// Welcome Choice
.amst-welcome-choice {
  display: flex;
  flex-direction: column;
  gap: 24px;
  width: 100%;
  max-width: 880px;
  margin: 0 auto;
  padding: 24px 0;

  // Options
  &__options {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;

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

  // Top
  &__top {
    align-self: stretch;
  }

  // Description
  &__description {
    flex: 1;
  }

  // Benefits
  &__benefits {
    display: flex;
    flex: 1;
    flex-direction: column;
    gap: 8px;
    margin: 0;
    padding: 0;
    list-style: none;
  }

  // Note
  &__note {
    margin: 0;
  }

  // Skeleton
  &__skeleton-title {
    width: 50%;
    height: 24px;
  }

  &__skeleton-line {
    height: 16px;
  }

  &__skeleton-button {
    width: 140px;
    height: 40px;
  }
}
</style>
