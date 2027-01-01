<template>
  <div
    v-if="session"
    class="amst-welcome-ai-card"
    :class="{ 'amst-welcome-ai-card--suggested': isSuggested }"
    @focusin="onFocusIn"
    @focusout="onFocusOut"
    @input="onInput"
  >
    <!-- Fields -->
    <component
      :is="cardComponent"
      v-if="cardComponent"
      :draft="session.draft"
      :step-id="step.id"
      :suggested="isSuggested"
      :review="review"
      @change="onChange"
      @validity="isValid = $event"
    />
    <!-- /Fields -->

    <!-- Suggested Note -->
    <span v-if="isSuggested && showsStartingPoints" class="text-secondary regular-12">
      {{ t('welcome.ai.card.startingPoints') }}
    </span>
    <!-- /Suggested Note -->

    <!-- Warnings: right above the button they keep disabled, and said to do so -->
    <div
      v-if="warnings.length || isUnsaved || isPatchFailed"
      class="amst-welcome-ai-card__warnings"
      role="alert"
    >
      <span v-if="needsAccept && (!step.ready || isUnsaved)" class="medium-12">
        {{ t('welcome.ai.card.toContinue') }}
      </span>
      <ul class="amst-welcome-ai-card__warnings-list">
        <!-- Edits the platform does not have (a blank row): not in the step's summary -->
        <li v-if="isUnsaved">{{ t('welcome.ai.card.unsaved') }}</li>
        <!-- The last edit did not reach the platform: the fields show the saved values again -->
        <li v-if="isPatchFailed">{{ t('welcome.ai.card.notSaved') }}</li>
        <li v-for="warning in warnings" :key="warning">{{ warning }}</li>
      </ul>
    </div>
    <!-- /Warnings -->

    <!-- Footer: a confirmed step saves its edits as they are made, and only closes -->
    <div class="amst-welcome-ai-card__footer">
      <AmButtonAction
        v-if="needsAccept"
        full-width
        :disabled="!canAccept"
        :loading="isAccepting"
        @click="accept"
      >
        {{ t('welcome.ai.card.looksGood') }}
      </AmButtonAction>
      <AmButtonAction
        v-else
        full-width
        priority="secondary"
        :disabled="isUnsaved || !isValid"
        :loading="isClosing"
        @click="close"
      >
        {{ t('welcome.ai.card.doneEditing') }}
      </AmButtonAction>
    </div>
    <!-- /Footer -->
  </div>
</template>

<script setup lang="ts">
import type { AiSetupStep } from '@ameliastay/shared'
import type { WelcomeAiPatch } from '@admin/types/welcome'
import { useWelcomeAiStore } from '@admin/stores/pages/welcome/welcomeAiStore'
import { isTypingField } from '@admin/utils/pages/welcome/utilWelcomeAi'
import { WELCOME_AI_CARDS, WELCOME_AI_TEMPLATE_STEPS } from './cards/welcomeAiCardMap'

/** The form of one step, shown expanded in the setup panel. */
const props = defineProps<{ step: AiSetupStep }>()
const emit = defineEmits<{ closed: [] }>()

const { t } = useI18n()

const store = useWelcomeAiStore()

// What is typed into a text field is sent when the field is left, not after every pause.
const onFocusIn = (event: FocusEvent) => {
  if (isTypingField(event.target)) {
    store.holdPatches(props.step.id)
  }
}

const onFocusOut = (event: FocusEvent) => {
  if (isTypingField(event.target)) {
    store.releasePatches(props.step.id)
  }
}

// A number field hands its value over only when it is left: until then it is unsaved typing.
const onInput = (event: Event) => {
  if (isTypingField(event.target)) {
    store.markTyping(props.step.id)
  }
}
const { session, review, isBusy, stepBlockers } = storeToRefs(store)

const isValid = ref(true)
const isAccepting = ref(false)
const isClosing = ref(false)

const cardComponent = computed(() => WELCOME_AI_CARDS[props.step.id])

/** Values stay "suggested" until the user accepts the step. */
const isSuggested = computed(() => session.value?.draft.status[props.step.id] !== 'confirmed')

/** The current step and a skipped one are accepted with the button. */
const needsAccept = computed(() => props.step.status !== 'confirmed')

/** Rooms, prices, policies and taxes come from templates: say they are starting points. */
const showsStartingPoints = computed(() => WELCOME_AI_TEMPLATE_STEPS.includes(props.step.id))

const warnings = computed(() =>
  stepBlockers.value.length && session.value?.current_step === props.step.id
    ? stepBlockers.value
    : props.step.warnings,
)

const isPatchPending = computed(() => store.isStepPatching(props.step.id))

const isUnsaved = computed(() => store.isStepUnsaved(props.step.id))

const isPatchFailed = computed(() => store.isStepPatchFailed(props.step.id))

/**
 * Disabled while the step has blockers, so nothing is discovered only at Apply. An edit of this
 * card waiting to go or on its way does not disable it: accepting sends it first, with the
 * button's spinner on meanwhile.
 */
const canAccept = computed(
  () =>
    props.step.ready &&
    isValid.value &&
    !isUnsaved.value &&
    (!isBusy.value || isPatchPending.value) &&
    !isAccepting.value,
)

const onChange = (patch: WelcomeAiPatch) => {
  store.patchStep(props.step.id, patch)
}

const accept = async () => {
  if (!canAccept.value) {
    return
  }

  isAccepting.value = true

  await store.acceptStep(props.step.id)

  isAccepting.value = false
}

const close = async () => {
  isClosing.value = true

  await store.flushPatch()

  isClosing.value = false
  // Refused while the form holds an edit that cannot be sent: it stays open, focus stays in it.
  if (store.openStep(null)) {
    emit('closed')
  }
}
</script>

<style scoped lang="scss">
// Step Form (setup panel)
.amst-welcome-ai-card {
  display: flex;
  flex-direction: column;
  gap: 12px;

  // Suggested values are muted until accepted
  &--suggested :deep(input),
  &--suggested :deep(.el-select__selected-item) {
    color: var(--map-base-yankees-text--1);
  }

  // Warnings
  &__warnings {
    color: var(--map-status-warning-fill-3);
    font-size: 12px;
    line-height: 18px;
  }

  // Warnings List
  &__warnings-list {
    margin: 0;
    padding-inline-start: 18px;
  }

  // Footer: stays in view while a long form scrolls; bleeds over the form's padding. Above the
  // field labels, which float over their fields' borders (z-index 5).
  &__footer {
    position: sticky;
    bottom: 0;
    z-index: 6;
    display: flex;
    margin: 0 -16px -16px;
    padding: 12px 16px 16px;
    border-top: 1px solid var(--theme-divider);
    background: var(--theme-main-danube-o5-solid);
  }
}
</style>
