<template>
  <div class="amst-welcome-ai-review">
    <!-- Header -->
    <span class="medium-16">{{ t('welcome.ai.review.title') }}</span>
    <!-- /Header -->

    <!-- Loading -->
    <AmSkeleton v-if="!review" animated role="status" :aria-label="t('welcome.ai.review.loading')">
      <template #template>
        <div class="am-flex am-flex-direction-column am-gap-12">
          <AmSkeletonItem
            v-for="index in 4"
            :key="index"
            class="amst-welcome-ai-review__skeleton"
          />
        </div>
      </template>
    </AmSkeleton>
    <!-- /Loading -->

    <template v-else>
      <!-- Rows: label · detail · Edit -->
      <div class="amst-welcome-ai-review__rows">
        <template v-for="row in review.rows" :key="row.step">
          <span class="medium-14">{{ row.label }}</span>
          <div class="amst-welcome-ai-review__detail">
            <span class="text-secondary regular-14">{{ row.detail }}</span>
            <span
              v-for="warning in row.warnings"
              :key="warning.code + warning.message"
              class="amst-welcome-ai-review__warning regular-12"
              :class="{ 'amst-welcome-ai-review__warning--blocking': warning.blocking }"
            >
              {{ warning.message }}
            </span>
          </div>
          <!-- Opens the step's form in the setup panel -->
          <AmButtonAction
            v-if="isEditable(row.step)"
            type="ghost"
            size="xs"
            :disabled="isBusy"
            :aria-label="t('welcome.ai.review.editStep', { step: row.label })"
            @click="editStep(row.step)"
          >
            {{ t('welcome.ai.review.edit') }}
          </AmButtonAction>
          <span v-else />
        </template>
      </div>
      <!-- /Rows -->

      <!-- Other Warnings -->
      <span
        v-for="warning in generalWarnings"
        :key="warning.code + warning.message"
        class="amst-welcome-ai-review__warning regular-12"
        :class="{ 'amst-welcome-ai-review__warning--blocking': warning.blocking }"
      >
        {{ warning.message }}
      </span>
      <!-- /Other Warnings -->

      <!-- Optional: says the fields below need not be filled in -->
      <div class="am-flex am-flex-wrap-wrap am-align-items-center am-gap-8 am-pt-8">
        <span class="medium-14">{{ t('welcome.ai.review.optionalTitle') }}</span>
        <span class="text-secondary regular-12">{{ t('welcome.ai.review.optionalHint') }}</span>
      </div>
      <!-- /Optional -->

      <!-- Extras: emails; blank means the default. Saved like a card's fields: a
           text field when it is left, never over what is still being typed in another one -->
      <div
        class="amst-welcome-ai-review__extras"
        @focusin="onFocusIn"
        @focusout="onFocusOut"
        @input="onInput"
      >
        <AmFormItem
          :label="t('welcome.fields.senderName')"
          :tooltip="t('welcome.ai.review.senderNameHint')"
        >
          <AmInput v-model="extras.sender_name" :maxlength="SENDER_NAME_MAX" />
        </AmFormItem>
        <AmFormItem
          :label="t('welcome.fields.notifyEmail')"
          :tooltip="t('welcome.ai.review.notifyEmailHint')"
          :show-info="!isEmailText(extras.admin_notify_email)"
          :info-text="t('welcome.validation.email')"
          info-type="error"
        >
          <AmInput v-model="extras.admin_notify_email" type="email" />
        </AmFormItem>
      </div>
      <!-- /Extras -->

      <!-- Unsaved Edits: a form in the setup panel holds what the review does not have -->
      <span v-if="hasUnsavedEdits" class="amst-welcome-ai-review__warning regular-12">
        {{ t('welcome.ai.card.unsaved') }}
      </span>
      <!-- /Unsaved Edits -->

      <!-- Confirm: what to do next, said where the button is -->
      <div
        class="amst-welcome-ai-review__footer"
        :class="{ 'amst-welcome-ai-review__footer--ready': isReady }"
      >
        <div class="amst-welcome-ai-review__next">
          <template v-if="isReady">
            <span class="medium-14">{{ t('welcome.ai.review.readyTitle') }}</span>
            <span class="text-secondary regular-12">{{ t('welcome.ai.review.readyText') }}</span>
          </template>
          <span v-else-if="!review.ready" class="text-secondary regular-12">
            {{ t('welcome.ai.panel.confirmHintReview') }}
          </span>
        </div>
        <AmButtonAction
          :disabled="!review.ready || hasUnsavedEdits || isBusy || isReviewing"
          :loading="isConfirming"
          @click="confirmSetup"
        >
          {{ t('welcome.ai.confirm') }}
        </AmButtonAction>
      </div>
      <!-- /Confirm -->
    </template>
  </div>
</template>

<script setup lang="ts">
import { useWelcomeAiCard } from '@admin/composables/useWelcomeAiCard'
import { useWelcomeAiStore } from '@admin/stores/pages/welcome/welcomeAiStore'
import { isTypingField } from '@admin/utils/pages/welcome/utilWelcomeAi'
import { WELCOME_AI_CARD_STEPS } from './cards/welcomeAiCardMap'
import { welcomeAiStepFormId } from './welcomeAiFocus'
import {
  SENDER_NAME_MAX,
  isEmailText,
  toExtrasForm,
  toExtrasStepPatch,
} from './welcomeAiReviewExtras'

/** The platform's defaults: the property name, the WordPress admin email. */
const DEFAULT_EXTRAS = {
  sender_name: null,
  admin_notify_email: null,
}

/** The extras are patches of the review step. */
const STEP_ID = 'review'

const { t } = useI18n()

const store = useWelcomeAiStore()
const { session, review, isBusy, isReviewing, isConfirming, hasUnsavedEdits, openStepId } =
  storeToRefs(store)
const { confirmSetup, openStep, patchStep, holdPatches, releasePatches, markTyping } = store

/**
 * What the fields show. Like a card: every change becomes the review's patch (sent when a text
 * field is left), a reply re-syncs the fields only once no edit of theirs is waiting or on its
 * way, and a value the platform would refuse stays here as unsaved, holding Confirm.
 */
const { local: extras } = useWelcomeAiCard({
  stepId: () => STEP_ID,
  source: () => toExtrasForm(session.value?.draft.extras ?? DEFAULT_EXTRAS),
  toPatch: (form) => toExtrasStepPatch(form),
  onChange: (patch) => patchStep(STEP_ID, patch),
  onValidity: () => undefined,
})

/** Nothing left to fix: the footer says to confirm. */
const isReady = computed(() => !!review.value?.ready && !hasUnsavedEdits.value)

/** Warnings not already shown under a row. */
const generalWarnings = computed(() => {
  if (!review.value) {
    return []
  }

  const shown = new Set(
    review.value.rows.flatMap((row) => row.warnings.map((item) => item.code + item.message)),
  )

  return review.value.warnings.filter((item) => !shown.has(item.code + item.message))
})

/** Rows of steps that have a form (not the review itself, not a step still to come). */
const isEditable = (step: string) =>
  WELCOME_AI_CARD_STEPS.includes(step) &&
  !!session.value?.steps.some((item) => item.id === step && item.status !== 'waiting')

/**
 * "Edit": opens the step's form in the panel. While the open form holds an edit that cannot be
 * sent it stays open: it is shown and takes focus, so the refusal is not silent.
 */
const editStep = (step: string) => {
  if (openStep(step) || !openStepId.value) {
    return
  }

  const form = document.getElementById(welcomeAiStepFormId(openStepId.value))

  form?.scrollIntoView({ block: 'nearest', behavior: 'smooth' })
  form?.focus({ preventScroll: true })
}

// What is typed into a text field is sent when the field is left, not after every pause.
const onFocusIn = (event: FocusEvent) => {
  if (isTypingField(event.target)) {
    holdPatches(STEP_ID)
  }
}

const onFocusOut = (event: FocusEvent) => {
  if (isTypingField(event.target)) {
    releasePatches(STEP_ID)
  }
}

/** A number field hands its value over only when it is left: until then it is unsaved typing. */
const onInput = (event: Event) => {
  if (isTypingField(event.target)) {
    markTyping(STEP_ID)
  }
}
</script>

<style scoped lang="scss">
// Review
.amst-welcome-ai-review {
  display: flex;
  flex-direction: column;
  gap: 12px;
  padding: 16px;
  border: 1px solid var(--theme-divider);
  border-radius: 12px;
  background: var(--theme-ground-level-1-foreground);

  // Rows: label · detail · Edit
  &__rows {
    display: grid;
    grid-template-columns: minmax(96px, max-content) minmax(0, 1fr) auto;
    align-items: baseline;
    column-gap: 16px;
    row-gap: 8px;
    padding-bottom: 12px;
    border-bottom: 1px solid var(--theme-divider);
  }

  // Detail: never cut; a long value breaks rather than widening the column
  &__detail {
    display: flex;
    flex-direction: column;
    gap: 2px;
    min-width: 0;
    overflow-wrap: anywhere;
  }

  // Warning (informational)
  &__warning {
    color: var(--map-status-warning-fill-3);

    // Blocking
    &--blocking {
      color: var(--map-status-error-fill-3);
    }
  }

  // Extras: as many per line as fit with their labels in full, one under another when narrow
  &__extras {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(280px, 100%), 1fr));
    gap: 18px 12px;
    padding-top: 4px;
  }

  // Skeleton
  &__skeleton {
    height: 40px;
  }

  // Footer: the next thing to do beside its button
  &__footer {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: flex-end;
    gap: 12px;

    // Ready
    &--ready {
      padding: 12px;
      border-radius: 8px;
      background: var(--theme-main-danube-o5);
    }
  }

  // Next
  &__next {
    display: flex;
    flex: 1 1 220px;
    flex-direction: column;
    gap: 2px;
    min-width: 0;
  }
}
</style>
