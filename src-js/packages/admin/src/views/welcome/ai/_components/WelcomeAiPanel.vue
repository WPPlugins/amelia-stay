<template>
  <aside ref="panelRef" class="amst-welcome-ai-panel" :aria-label="t('welcome.ai.panel.title')">
    <!-- Header -->
    <div class="amst-welcome-ai-panel__header">
      <div class="amst-welcome-ai-panel__title">
        <h2 ref="titleRef" class="medium-18 am-m-0" tabindex="-1">
          {{ t('welcome.ai.panel.title') }}
        </h2>
        <AmBadge :color="confirmation ? 'leaf' : 'orange'" size="s">
          {{ confirmation ? t('welcome.ai.panel.confirmedBadge') : t('welcome.ai.panel.draft') }}
        </AmBadge>
      </div>
      <!-- Counts every step listed below; the review counts once the setup is confirmed -->
      <span class="text-secondary regular-12">
        {{ t('welcome.ai.panel.partsConfirmed', { confirmed: confirmedCount, total: totalCount }) }}
        <template v-if="skippedCount">
          · {{ t('welcome.ai.panel.partsSkipped', { count: skippedCount }) }}
        </template>
        <template v-if="canEditParts"> · {{ t('welcome.ai.panel.partsEditable') }}</template>
      </span>
    </div>
    <!-- /Header -->

    <!-- Steps: exactly the ones the platform returns, in its order -->
    <ol ref="stepsRef" class="amst-welcome-ai-panel__steps">
      <li
        v-for="(step, index) in steps"
        :key="step.id"
        :data-step="step.id"
        class="amst-welcome-ai-panel__step"
        :class="{ 'amst-welcome-ai-panel__step--open': isOpen(step) }"
      >
        <button
          type="button"
          class="amst-welcome-ai-panel__row"
          :disabled="!canToggle(step)"
          :aria-expanded="canToggle(step) ? isOpen(step) : undefined"
          :aria-controls="canToggle(step) ? `amst-welcome-ai-step-${step.id}` : undefined"
          :aria-describedby="step.status === 'waiting' ? waitingHintId : undefined"
          @click="toggleStep(step)"
        >
          <!-- Marker -->
          <span
            class="amst-welcome-ai-panel__marker"
            :class="`amst-welcome-ai-panel__marker--${markerFor(step)}`"
            aria-hidden="true"
          >
            <AmIcon
              v-if="markerFor(step) === 'done'"
              name="check"
              size="xs"
              color="var(--theme-ground-level-1-foreground)"
            />
            <template v-else>{{ index + 1 }}</template>
          </span>
          <!-- /Marker -->

          <!-- Body -->
          <span class="amst-welcome-ai-panel__body">
            <span class="amst-welcome-ai-panel__label medium-14">
              {{ step.label }}
              <span v-if="isOpen(step) && isSuggested(step)" class="amst-welcome-ai-panel__tag">
                {{ t('welcome.ai.panel.suggested') }}
              </span>
            </span>
            <!-- The summary is what the platform has: not while the open form holds more -->
            <span v-if="isStepUnsaved(step.id)" class="amst-welcome-ai-panel__warning regular-12">
              {{ t('welcome.ai.card.unsaved') }}
            </span>
            <span
              v-else-if="summaryFor(step) && !showsDetail(step)"
              class="amst-welcome-ai-panel__summary text-secondary regular-12"
              :title="summaryFor(step)"
            >
              {{ summaryFor(step) }}
            </span>
            <!-- An open step, and the current one, list their warnings in full below -->
            <template v-if="!isOpen(step) && !showsDetail(step) && step.status !== 'waiting'">
              <span
                v-for="warning in step.warnings"
                :key="warning"
                class="amst-welcome-ai-panel__warning regular-12"
              >
                {{ warning }}
              </span>
            </template>
          </span>
          <!-- /Body -->

          <AmIcon
            v-if="isOpen(step)"
            name="arrow-down"
            category="arrows"
            size="s"
            color="var(--map-base-yankees-text--1)"
            class="amst-welcome-ai-panel__chevron"
          />
          <span v-else-if="canToggle(step)" class="amst-welcome-ai-panel__edit medium-12">
            {{ t('welcome.ai.review.edit') }}
          </span>
        </button>

        <!-- Summary: the current step, read only until "Edit" -->
        <div v-if="showsDetail(step)" class="amst-welcome-ai-panel__detail">
          <ul v-if="detailLines(step).length" class="amst-welcome-ai-panel__lines">
            <li
              v-for="(line, lineIndex) in detailLines(step)"
              :key="line"
              :class="lineIndex ? 'text-secondary regular-12' : 'regular-14'"
            >
              {{ line }}
            </li>
          </ul>

          <!-- Still Needed -->
          <div v-if="step.warnings.length" class="amst-welcome-ai-panel__needed regular-12">
            <span class="medium-12">{{ t('welcome.ai.card.toContinue') }}</span>
            <ul>
              <li v-for="warning in step.warnings" :key="warning">{{ warning }}</li>
            </ul>
          </div>
          <!-- /Still Needed -->
          <AmButtonAction
            v-if="needsOwnContinue(step)"
            full-width
            :disabled="isBusy"
            :loading="isAccepting"
            @click="accept(step.id)"
          >
            {{ t('welcome.ai.card.looksGood') }}
          </AmButtonAction>
        </div>
        <!-- /Summary -->

        <!-- Form -->
        <Transition
          name="amst-welcome-ai-step"
          @before-enter="collapseHeight"
          @enter="expandHeight"
          @after-enter="clearHeight"
          @before-leave="expandHeight"
          @leave="collapseHeight"
          @after-leave="clearHeight"
        >
          <div
            v-if="isOpen(step)"
            :id="`amst-welcome-ai-step-${step.id}`"
            ref="openFormRef"
            class="amst-welcome-ai-panel__collapse"
            role="region"
            :aria-label="step.label"
            tabindex="-1"
          >
            <div class="amst-welcome-ai-panel__form">
              <WelcomeAiStepCard :step="step" @closed="onCardClosed(step.id)" />
            </div>
          </div>
        </Transition>
        <!-- /Form -->
      </li>
    </ol>
    <!-- /Steps -->

    <!-- Waiting Hint: why a later step cannot be opened yet, read with its row -->
    <span :id="waitingHintId" hidden>{{ t('welcome.ai.panel.waitingHint') }}</span>
    <!-- /Waiting Hint -->

    <!-- Footer -->
    <div class="amst-welcome-ai-panel__footer">
      <!-- Steps Left: Confirm itself is in the chat's review -->
      <span v-if="confirmHint" class="amst-welcome-ai-panel__hint text-secondary regular-12">
        {{ confirmHint }}
      </span>
      <!-- /Steps Left -->

      <!-- Start Over: the confirmation floats above the button, the panel keeps its height -->
      <div v-if="!isApplied" class="amst-welcome-ai-panel__restart">
        <AmPopover
          v-model:visible="isConfirmingRestart"
          trigger="click"
          placement="top"
          :width="280"
          :is-with-scrollbar="false"
          :disabled="isRestartBlocked && !isConfirmingRestart"
        >
          <template #reference>
            <AmButtonAction type="ghost" size="s" :disabled="isRestartBlocked">
              {{ t('welcome.ai.panel.startOver') }}
            </AmButtonAction>
          </template>
          <div
            class="am-flex am-flex-direction-column am-gap-12"
            role="alertdialog"
            :aria-label="t('welcome.ai.panel.startOver')"
            @keydown.esc.stop="isConfirmingRestart = false"
          >
            <span class="regular-14">{{ t('welcome.ai.panel.startOverConfirm') }}</span>
            <div class="am-flex am-gap-8 am-justify-content-end">
              <AmButtonAction size="s" priority="secondary" @click="isConfirmingRestart = false">
                {{ t('welcome.ai.cancel') }}
              </AmButtonAction>
              <AmButtonAction
                size="s"
                priority="danger"
                :loading="isStarting || isRestarting"
                @click="onStartOver"
              >
                {{ t('welcome.ai.panel.startOver') }}
              </AmButtonAction>
            </div>
          </div>
        </AmPopover>
      </div>
      <!-- /Start Over -->
    </div>
    <!-- /Footer -->
  </aside>
</template>

<script setup lang="ts">
import type { AiSetupStep } from '@ameliastay/shared'
import { useWelcomeAiStore } from '@admin/stores/pages/welcome/welcomeAiStore'
import WelcomeAiStepCard from './WelcomeAiStepCard.vue'
import { WELCOME_AI_CARD_STEPS } from './cards/welcomeAiCardMap'
import { isFocusLost, welcomeAiFocusTarget, welcomeAiStepFormId } from './welcomeAiFocus'
import { nearestScrollTop } from './welcomeAiPanelScroll'

const { t } = useI18n()

const store = useWelcomeAiStore()
const {
  session,
  confirmedCount,
  skippedCount,
  totalCount,
  leftCount,
  isBusy,
  isStarting,
  isApplying,
  isApplied,
  review,
  confirmation,
  openStepId,
} = storeToRefs(store)
const { startOver, openStep, acceptStep, isStepUnsaved } = store

/** Names the reason a waiting step's row cannot be opened (its `aria-describedby`). */
const waitingHintId = useId()

const isConfirmingRestart = ref(false)

/** "Start over" is on its way: it first waits for the edits and requests still going. */
const isRestarting = ref(false)
const isAccepting = ref(false)
const panelRef = ref<HTMLElement | null>(null)
const titleRef = ref<HTMLElement | null>(null)
const stepsRef = ref<HTMLElement | null>(null)
const openFormRef = ref<HTMLElement[]>([])

/** Exactly the steps the platform returns, in its (plan-aware) order. */
const steps = computed(() => session.value?.steps ?? [])

const isClassified = computed(() => !!session.value?.draft.property.type)

/** The header says completed parts can be edited only while one of them can be opened. */
const canEditParts = computed(() =>
  steps.value.some(
    (step) => canToggle(step) && (step.status === 'confirmed' || step.status === 'skipped'),
  ),
)

/**
 * Not while a session opens or a plan is applied. A request on its way does not block it: leaving
 * a card field to click "Start over" sends that field (the click must still open the question),
 * and starting over waits for what is on its way.
 */
const isRestartBlocked = computed(() => isStarting.value || isApplying.value)

/** How far Confirm (in the chat's review) still is; nothing once the review is reached. */
const confirmHint = computed(() =>
  !confirmation.value && session.value?.current_step !== 'review' && leftCount.value
    ? t('welcome.ai.panel.confirmHintParts', { count: leftCount.value })
    : '',
)

// Once expanded, a step opened with "Edit" (here or in the review) scrolls into view, and focus
// follows it unless it was opened from its own row.
watch(openStepId, (stepId) => {
  void nextTick(() => {
    const form = openFormRef.value[0]

    form?.parentElement?.scrollIntoView({ block: 'nearest', behavior: 'smooth' })

    if (!form || !stepId) {
      return
    }

    const target = welcomeAiFocusTarget('opened', {
      lost: isFocusLost(document.activeElement, document.body),
      onOwnRow: document.activeElement === rowOf(stepId),
    })

    if (target === 'card') {
      form.focus({ preventScroll: true })
    }
  })
})

// The panel follows the chat: the step it moved to scrolls into view inside the list only, so the
// page does not move away from the chat (the panel is under it on narrow screens).
watch(
  () => session.value?.current_step,
  (stepId) => {
    void nextTick(() => {
      const list = stepsRef.value
      const item = list?.querySelector<HTMLElement>(`[data-step="${stepId}"]`)

      if (list && item) {
        const itemTop =
          item.getBoundingClientRect().top - list.getBoundingClientRect().top + list.scrollTop

        list.scrollTop = nearestScrollTop(list, itemTop, item.offsetHeight)
      }
    })
  },
)

/**
 * Every reached step with a form expands into it; the property form only once the chat has
 * classified the property. Nothing is edited after the setup is confirmed.
 */
/*
 * Opening and closing a step animates its height: from 0 to the form's height and back. The
 * height is set only while the transition runs, so an open form still grows with its content.
 */
const expandHeight = (el: Element) => {
  const form = el as HTMLElement
  form.style.height = `${form.scrollHeight}px`
}

const collapseHeight = (el: Element) => {
  const form = el as HTMLElement
  // Read the layout first, so the browser starts from the current height.
  void form.offsetHeight
  form.style.height = '0'
}

const clearHeight = (el: Element) => {
  ;(el as HTMLElement).style.height = ''
}

const canToggle = (step: AiSetupStep) =>
  !confirmation.value &&
  step.status !== 'waiting' &&
  WELCOME_AI_CARD_STEPS.includes(step.id) &&
  (step.id !== 'property' || isClassified.value)

const isOpen = (step: AiSetupStep) => openStepId.value === step.id && canToggle(step)

/** The current step lists what the chat has gathered, read only; its form opens on "Edit". */
const showsDetail = (step: AiSetupStep) =>
  !isOpen(step) &&
  !confirmation.value &&
  session.value?.current_step === step.id &&
  (step.id !== 'property' || isClassified.value)

/** The platform's one-line summary, one part per line. */
const detailLines = (step: AiSetupStep) =>
  (step.summary ?? '')
    .split(' · ')
    .map((line) => line.trim())
    .filter(Boolean)

/**
 * "Looks good" here only while the chat does not offer it as a chip. Never on the review: that
 * one is finished with "Confirm setup", right below.
 */
const needsOwnContinue = (step: AiSetupStep) =>
  step.id !== 'review' &&
  step.status !== 'confirmed' &&
  step.ready &&
  !session.value?.suggestions.some((suggestion) => suggestion.action?.type === 'accept_step')

/** Values stay "suggested" until the user accepts the step. */
const isSuggested = (step: AiSetupStep) => session.value?.draft.status[step.id] !== 'confirmed'

/**
 * A confirmed part is done while it holds: one the chat changed since needs attention, and shows
 * its warnings, not a check.
 */
const markerFor = (step: AiSetupStep) => {
  if (step.id === 'review' && confirmation.value) {
    return 'done'
  }

  if (step.status === 'confirmed') {
    return step.ready ? 'done' : 'attention'
  }

  return step.status === 'active' || step.status === 'editing' ? 'current' : 'pending'
}

// A later step the user already answered in the chat shows their answer, not "not yet".
const summaryFor = (step: AiSetupStep) =>
  step.status === 'waiting' && !step.stated ? t('welcome.ai.panel.notYet') : (step.summary ?? '')

/**
 * Opens or closes a step's form. The open form keeps an edit that cannot be sent from being
 * dropped: it stays open and comes into view, with its warning saying what to fix.
 */
const toggleStep = (step: AiSetupStep) => {
  if (!openStep(isOpen(step) ? null : step.id)) {
    openFormRef.value[0]?.scrollIntoView({ block: 'nearest', behavior: 'smooth' })
  }
}

const accept = async (stepId: string) => {
  isAccepting.value = true

  await acceptStep(stepId)

  isAccepting.value = false
}

const rowOf = (stepId: string) =>
  panelRef.value?.querySelector<HTMLElement>(`[data-step="${stepId}"] > button`) ?? null

/** "Done editing" removed the button that had focus: back to the row that opens the form. */
const onCardClosed = (stepId: string) => {
  void nextTick(() => {
    // Focus still in the closed form (it animates out) is as good as lost.
    const active = document.activeElement
    const target = welcomeAiFocusTarget('closed', {
      lost:
        isFocusLost(active, document.body) || !!active?.closest(`#${welcomeAiStepFormId(stepId)}`),
    })

    if (target === 'row') {
      rowOf(stepId)?.focus()
    }
  })
}

/** The chat's "Your setup" link on narrow screens: the panel's heading, scrolled into view. */
const focusTitle = () => {
  titleRef.value?.focus()
}

const onStartOver = async () => {
  isRestarting.value = true

  await startOver()

  isRestarting.value = false

  isConfirmingRestart.value = false
}

defineExpose({ focusTitle })
</script>

<style scoped lang="scss">
// Setup Panel
.amst-welcome-ai-panel {
  display: flex;
  flex-direction: column;
  max-height: calc(100vh - 96px);
  border: 1px solid var(--theme-divider);
  border-radius: 12px;
  background: var(--theme-ground-level-1-foreground);
  overflow: hidden;

  // Stacked under the chat: no inner scroll
  @container (max-width: 880px) {
    max-height: none;
  }

  // Short window: the panel grows with the page instead of leaving an open form one field high
  // between its header and its sticky footer
  @media (max-height: 720px) {
    max-height: none;
  }

  // Header
  &__header {
    display: flex;
    flex-direction: column;
    gap: 4px;
    padding: 18px 16px 14px;
    border-bottom: 1px solid var(--theme-divider);
  }

  // Title
  &__title {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
  }

  // Steps
  &__steps {
    flex: 1 1 auto;
    min-height: 0;
    margin: 0;
    padding: 0;
    overflow-y: auto;
    list-style: none;
  }

  // Step
  &__step {
    margin: 0;
    border-bottom: 1px solid var(--theme-divider);

    &:last-child {
      border-bottom: none;
    }
  }

  // Row
  &__row {
    display: flex;
    align-items: center;
    gap: 10px;
    width: 100%;
    min-height: 56px;
    padding: 12px 16px;
    border: none;
    background: transparent;
    color: inherit;
    font: inherit;
    text-align: start;
    cursor: pointer;

    &:hover:not(:disabled) {
      background: var(--theme-main-brand-o5);
    }

    &:focus-visible {
      outline: 2px solid var(--map-brand-primary-stroke-0);
      outline-offset: -2px;
    }

    &:disabled {
      cursor: default;
    }
  }

  // Marker
  &__marker {
    display: inline-flex;
    flex-shrink: 0;
    align-items: center;
    justify-content: center;
    width: 22px;
    height: 22px;
    border-radius: 50%;
    box-sizing: border-box;
    font-size: 11px;
    font-weight: 700;
    line-height: 1;

    // Done
    &--done {
      background: var(--map-brand-primary-fill-0);
    }

    // Current: its number is text, so the darker symbol (4.5:1 in both themes)
    &--current {
      border: 2px solid var(--map-brand-primary-stroke-0);
      color: var(--map-brand-primary-symbol-1);
    }

    // Attention: confirmed once, something to fix since
    &--attention {
      border: 2px solid var(--map-status-warning-fill-3);
      color: var(--map-status-warning-fill-3);
    }

    // Pending
    &--pending {
      border: 1.5px solid var(--theme-divider);
      color: var(--map-base-yankees-text--1);
    }
  }

  // Body
  &__body {
    display: flex;
    flex: 1;
    flex-direction: column;
    gap: 2px;
    min-width: 0;
  }

  // Label
  &__label {
    display: flex;
    align-items: center;
    gap: 6px;
  }

  // Suggested Tag
  &__tag {
    padding: 1px 8px;
    border-radius: 999px;
    background: var(--theme-main-brand-o10);
    color: var(--map-brand-primary-symbol-1);
    font-size: 11px;
    font-weight: 500;
    line-height: 18px;
  }

  // Summary: one line, the full text in the tooltip
  &__summary {
    overflow: hidden;
    white-space: nowrap;
    text-overflow: ellipsis;
  }

  // Warning: says what to do, so it wraps rather than ending in an ellipsis. Small text: the
  // darkest warning tone in the light theme, the lightest in the dark one (4.5:1 in both).
  &__warning {
    color: var(--map-status-warning-fill-3);
    overflow-wrap: anywhere;
  }

  // Step open / close
  .amst-welcome-ai-step-enter-active,
  .amst-welcome-ai-step-leave-active {
    overflow: hidden;
    transition:
      height 0.22s ease,
      opacity 0.22s ease;

    @media (prefers-reduced-motion: reduce) {
      transition-duration: 1ms;
    }
  }

  .amst-welcome-ai-step-enter-from,
  .amst-welcome-ai-step-leave-to {
    opacity: 0;
  }

  // Chevron
  &__chevron {
    flex-shrink: 0;
    transition: transform 0.22s ease;

    .amst-welcome-ai-panel__step--open & {
      transform: rotate(180deg);
    }

    @media (prefers-reduced-motion: reduce) {
      transition: none;
    }
  }

  // Edit
  &__edit {
    flex-shrink: 0;
    color: var(--map-brand-primary-symbol-1);
  }

  // Detail: under the marker's column
  &__detail {
    display: flex;
    flex-direction: column;
    gap: 10px;
    padding: 6px 16px 14px 48px;

    li {
      margin: 0;
    }
  }

  // Lines
  &__lines {
    display: flex;
    flex-direction: column;
    gap: 2px;
    margin: 0;
    padding: 0;
    list-style: none;
    overflow-wrap: anywhere;
  }

  // Still Needed
  &__needed {
    display: flex;
    flex-direction: column;
    gap: 2px;
    padding: 8px 12px;
    border-radius: 8px;
    background: var(--theme-main-danube-o5);
    color: var(--map-status-warning-fill-3);

    ul {
      margin: 0;
      padding-inline-start: 16px;
      list-style: disc;
    }
  }

  // Collapse: takes focus when opened from elsewhere (the review's "Edit")
  &__collapse:focus-visible {
    outline: 2px solid var(--map-brand-primary-stroke-0);
    outline-offset: -2px;
  }

  &__collapse:focus:not(:focus-visible) {
    outline: none;
  }

  // Form: the cards lay out by this width, not the viewport's
  &__form {
    container: ai-step / inline-size;
    padding: 12px 16px 16px;
    border-top: 1px solid var(--theme-divider);
    background: var(--theme-main-danube-o5-solid);
  }

  // Footer
  &__footer {
    display: flex;
    flex-direction: column;
    align-items: stretch;
    gap: 8px;
    padding: 14px 16px;
    border-top: 1px solid var(--theme-divider);
  }

  // Confirm Hint
  &__hint {
    text-align: center;
  }

  // Start Over
  &__restart {
    align-self: center;
  }
}
</style>
