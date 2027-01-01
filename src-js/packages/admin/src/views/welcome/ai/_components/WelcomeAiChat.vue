<template>
  <div class="amst-welcome-ai-chat">
    <!-- Header: the chat's counterpart of the setup panel's header -->
    <div class="amst-welcome-ai-chat__header">
      <div class="amst-welcome-ai-chat__heading am-flex am-align-items-center am-gap-12">
        <AmIcon name="chat-round-dots" size="l" color="var(--map-brand-primary-symbol-0)" />
        <div class="am-flex am-flex-direction-column am-gap-2">
          <h2 class="medium-18 am-m-0">{{ t('welcome.ai.chat.title') }}</h2>
          <span class="text-secondary regular-12">{{ t('welcome.ai.chat.subtitle') }}</span>
        </div>
      </div>
      <div class="am-flex am-flex-wrap-wrap am-gap-4">
        <!-- To Setup: the panel is under the chat on narrow screens -->
        <AmButtonAction
          class="amst-welcome-ai-chat__to-setup"
          type="ghost"
          size="xs"
          @click="emit('setup')"
        >
          {{ t('welcome.ai.chat.toSetup') }}
        </AmButtonAction>
        <!-- /To Setup -->
        <AmButtonAction v-if="!confirmation" type="ghost" size="xs" @click="emit('manual')">
          {{ t('welcome.ai.continueManually') }}
        </AmButtonAction>
      </div>
    </div>
    <!-- /Header -->

    <!-- Transcript -->
    <div
      ref="transcriptRef"
      class="amst-welcome-ai-chat__transcript"
      role="log"
      aria-live="polite"
      tabindex="-1"
      @scroll="onTranscriptScroll"
    >
      <!-- How It Works: at the top of the conversation, scrolls away as it grows -->
      <div class="amst-welcome-ai-chat__intro">
        <span class="medium-14">{{ t('welcome.ai.chat.introTitle') }}</span>
        <ol class="amst-welcome-ai-chat__intro-steps">
          <li v-for="item in INTRO_STEPS" :key="item.key" class="amst-welcome-ai-chat__intro-step">
            <AmIcon :name="item.icon" size="s" color="var(--map-brand-primary-symbol-0)" />
            <div class="am-flex am-flex-direction-column am-gap-2">
              <span class="medium-14">{{ t(`welcome.ai.chat.${item.key}`) }}</span>
              <span class="text-secondary regular-12">
                {{ t(`welcome.ai.chat.${item.key}Text`) }}
              </span>
            </div>
          </li>
        </ol>
        <span class="amst-welcome-ai-chat__privacy text-secondary regular-12">
          <AmIcon name="lock-closed" size="s" color="var(--map-base-yankees-text--1)" />
          {{ t('welcome.ai.chat.privacy') }}
        </span>
      </div>
      <!-- /How It Works -->

      <!-- Content: observed for size, so what fills in later stays in view -->
      <div ref="contentRef" class="amst-welcome-ai-chat__content">
        <div
          v-for="line in lines"
          :key="line.id"
          class="amst-welcome-ai-chat__line"
          :class="`amst-welcome-ai-chat__line--${line.role}`"
        >
          {{ line.labelKey ? t(line.labelKey, line.params ?? {}) : line.text }}
        </div>

        <!-- Thinking -->
        <div
          v-if="isThinking"
          class="amst-welcome-ai-chat__line amst-welcome-ai-chat__line--assistant amst-welcome-ai-chat__line--thinking"
        >
          {{ isSlow ? t('welcome.ai.chat.stillWorking') : t('welcome.ai.chat.thinking') }}
          <span class="amst-welcome-ai-chat__dots" aria-hidden="true"><i /><i /><i /></span>
        </div>
        <!-- /Thinking -->

        <!-- Review (the steps themselves are edited in the setup panel) -->
        <WelcomeAiReview v-if="session?.current_step === 'review' && !confirmation" />
        <!-- /Review -->

        <!-- Confirmed -->
        <WelcomeAiDone v-if="confirmation" @manual="emit('manual')" />
        <!-- /Confirmed -->

        <!-- Session Expired -->
        <div v-if="sessionExpired" class="amst-welcome-ai-chat__expired">
          <span class="medium-16">{{ t('welcome.ai.chat.sessionExpired') }}</span>
          <div class="am-flex am-gap-12 am-flex-wrap">
            <AmButtonAction priority="secondary" size="s" @click="emit('manual')">
              {{ t('welcome.ai.continueManually') }}
            </AmButtonAction>
            <AmButtonAction size="s" @click="startSession(false)">
              {{ t('welcome.ai.startAgain') }}
            </AmButtonAction>
          </div>
        </div>
        <!-- /Session Expired -->
      </div>
      <!-- /Content -->
    </div>
    <!-- /Transcript -->

    <!-- Unavailable -->
    <div
      v-if="isUnavailable"
      class="amst-welcome-ai-chat__notice amst-welcome-ai-chat__notice--warning"
    >
      <AmIcon name="warning" size="s" color="var(--map-status-warning-symbol-0)" />
      <span>{{ unavailableLabel }}</span>
      <!-- A hiccup: the message that failed is back in the input, or the chip can go again -->
      <AmButtonAction v-if="canRetry" type="ghost" size="xs" @click="retry">
        {{ t('welcome.ai.chat.tryAgain') }}
      </AmButtonAction>
      <AmButtonAction type="ghost" size="xs" @click="emit('manual')">
        {{ t('welcome.ai.continueManually') }}
      </AmButtonAction>
    </div>
    <!-- /Unavailable -->

    <!-- Error -->
    <div
      v-else-if="lastError"
      class="amst-welcome-ai-chat__notice amst-welcome-ai-chat__notice--error"
    >
      <AmIcon name="warning" size="s" color="var(--map-status-error-symbol-0)" />
      <span>{{ t(welcomeAiErrorLabelKey(lastError)) }}</span>
      <!-- Logged out, or finished elsewhere: only a reload helps -->
      <AmButtonAction v-if="needsReload" type="ghost" size="xs" @click="reloadPage">
        {{ t('welcome.ai.chat.reload') }}
      </AmButtonAction>
    </div>
    <!-- /Error -->

    <!-- Chips: above the input; an action chip sends that action, any other its label -->
    <div v-if="suggestions.length && !confirmation" class="amst-welcome-ai-chat__chips">
      <AmButtonAction
        v-for="suggestion in suggestions"
        :key="suggestion.label"
        size="xs"
        type="border"
        :priority="suggestion.action ? 'primary' : 'secondary'"
        :disabled="
          isBusy || (!suggestion.action && isTextBlocked) || isSuggestionBlocked(suggestion)
        "
        @click="sendSuggestion(suggestion)"
      >
        {{ suggestion.label }}
      </AmButtonAction>

      <!-- Saving: the chips wait for a card edit on its way -->
      <span
        v-if="isSavingShown"
        class="amst-welcome-ai-chat__chips-note regular-12 text-secondary"
        role="status"
      >
        {{ t('welcome.ai.chat.savingEdits') }}
      </span>
      <!-- /Saving -->
    </div>
    <!-- /Chips -->

    <!-- Input -->
    <form v-if="!confirmation" class="amst-welcome-ai-chat__input" @submit.prevent="submit">
      <AmInput
        ref="inputRef"
        v-model="text"
        class="amst-welcome-ai-chat__field"
        :placeholder="placeholder"
        :aria-label="placeholder"
        :maxlength="WELCOME_AI_MESSAGE_MAX"
        :disabled="isInputOff && !text"
        :readonly="isInputOff"
        @keyup.enter="submit"
      />
      <AmButtonAction :disabled="!canSend" @click="submit">
        {{ t('welcome.ai.chat.send') }}
      </AmButtonAction>
    </form>
    <!-- /Input -->

    <!-- Input Note: why Send stays off, or how close the text is to the limit -->
    <span
      v-if="!confirmation && inputNote"
      class="amst-welcome-ai-chat__input-note regular-12"
      :class="{ 'amst-welcome-ai-chat__input-note--warning': inputNote.isWarning }"
      aria-live="polite"
    >
      {{ inputNote.text }}
    </span>
    <!-- /Input Note -->
  </div>
</template>

<script setup lang="ts">
import { useResizeObserver } from '@vueuse/core'
import {
  WELCOME_AI_MESSAGE_MAX,
  useWelcomeAiStore,
} from '@admin/stores/pages/welcome/welcomeAiStore'
import {
  hasWelcomeAiMessageContent,
  isWelcomeAiLoggedOut,
  welcomeAiErrorLabelKey,
  welcomeAiMessageLength,
} from '@admin/utils/pages/welcome/utilWelcomeAi'
import WelcomeAiReview from './WelcomeAiReview.vue'
import WelcomeAiDone from './WelcomeAiDone.vue'
import { isTranscriptAtEnd, isUserScroll, transcriptFollowTop } from './welcomeAiTranscript'

/** The three steps of the setup, shown at the top of the conversation. */
const INTRO_STEPS = [
  { key: 'introDescribe', icon: 'chat-round-dots' },
  { key: 'introCheck', icon: 'check-circle' },
  { key: 'introCreate', icon: 'notes-tips' },
] as const

const emit = defineEmits<{ manual: []; setup: [] }>()

/** After this long the thinking line says the reply is still on its way. */
const SLOW_REPLY_MS = 4000

/** A card edit that takes longer than this says the chips are waiting for it; a quick one does not flicker. */
const SAVING_NOTE_MS = 300

const { t } = useI18n()

const store = useWelcomeAiStore()
const {
  session,
  lines,
  isBusy,
  isThinking,
  isSavingEdits,
  isUnavailable,
  isTextBlocked,
  unavailableKind,
  sessionExpired,
  lastError,
  confirmation,
  failedSuggestion,
} = storeToRefs(store)
const { sendText, sendSuggestion, retrySuggestion, isSuggestionBlocked, startSession } = store

const text = ref('')

/** The message the platform did not take, put back in the input: "Try again" sends it again. */
const failedText = ref('')

/** The reply is taking a while: the thinking line says so instead of looking stuck. */
const isSlow = ref(false)

/** The chips are off because a card edit is on its way, and have been for a moment. */
const isSavingShown = ref(false)
const transcriptRef = ref<HTMLElement | null>(null)
const inputRef = ref<{ focus: () => void } | null>(null)
const contentRef = ref<HTMLElement | null>(null)

const suggestions = computed(() => session.value?.suggestions ?? [])

/**
 * Before the property is classified, the input asks for a description in the user's words. After
 * that it says what can be answered on the step the chat is at; a step without a line of its own
 * gets the plain one.
 */
const placeholder = computed(() => {
  const step = session.value?.current_step ?? ''

  if (step === 'property' && !session.value?.draft.property.type) {
    return t('welcome.ai.chat.describePlaceholder')
  }

  const key = `welcome.ai.chat.placeholders.${step}`
  const label = t(key)

  return label === key ? t('welcome.ai.chat.messagePlaceholder') : label
})

/** No new messages; unsent text stays readable and copyable (a disabled input is neither). */
const isInputOff = computed(() => isTextBlocked.value || sessionExpired.value)

/** The platform takes no message without a letter or digit (only emoji or punctuation). */
const hasContent = computed(() => hasWelcomeAiMessageContent(text.value))

const canSend = computed(
  () => !!text.value.trim() && hasContent.value && !isBusy.value && !isInputOff.value,
)

/** After a hiccup: the failed chip, or the failed message while it is still in the input. */
const canRetry = computed(
  () =>
    unavailableKind.value === 'retry' &&
    !isBusy.value &&
    (!!failedSuggestion.value || (canSend.value && text.value === failedText.value)),
)

/** Only a reload helps: the login is gone, or the setup was finished in another tab. */
const needsReload = computed(
  () =>
    !!lastError.value &&
    (isWelcomeAiLoggedOut(lastError.value) || lastError.value.code === 'SESSION_STATE_CONFLICT'),
)

/** Text that cannot be sent says why; a long one shows how close it is to the limit. */
const inputNote = computed(() => {
  if (text.value.trim() && !hasContent.value) {
    return { text: t('welcome.ai.chat.needsWords'), isWarning: true }
  }

  const params = { count: text.value.length, max: WELCOME_AI_MESSAGE_MAX }

  switch (welcomeAiMessageLength(text.value.length, WELCOME_AI_MESSAGE_MAX)) {
    case 'full':
      return { text: t('welcome.ai.chat.characterLimit', params), isWarning: true }
    case 'near':
      return { text: t('welcome.ai.chat.characterCount', params), isWarning: false }
    default:
      return null
  }
})

/** "Right now" only while it can come back: a hiccup, or a limit that resets. */
const unavailableLabel = computed(() => {
  switch (unavailableKind.value) {
    case 'wait':
      return t('welcome.ai.chat.unavailableLater')
    case 'closed':
      return t('welcome.ai.chat.unavailableClosed')
    default:
      return t('welcome.ai.chat.unavailable')
  }
})

/** Declared before the immediate watcher below, which uses it during setup. */
let slowTimer: ReturnType<typeof setTimeout> | null = null

/**
 * Immediate: `isThinking` lives in the store, so a chat that mounts while a request is running
 * (the user went on manually and came back) starts the timer too.
 */
watch(
  isThinking,
  (thinking) => {
    if (slowTimer) {
      clearTimeout(slowTimer)
      slowTimer = null
    }

    isSlow.value = false

    if (thinking) {
      slowTimer = setTimeout(() => {
        isSlow.value = true
      }, SLOW_REPLY_MS)
    }
  },
  { immediate: true },
)

/** Declared before the immediate watcher below, which uses it during setup. */
let savingTimer: ReturnType<typeof setTimeout> | null = null

/**
 * Only a card edit: a chat turn has its own "Thinking" line. Immediate for the same reason as
 * above — the edit may be on its way when the chat mounts.
 */
watch(
  () => isBusy.value && isSavingEdits.value && !isThinking.value,
  (saving) => {
    if (savingTimer) {
      clearTimeout(savingTimer)
      savingTimer = null
    }

    isSavingShown.value = false

    if (saving) {
      savingTimer = setTimeout(() => {
        isSavingShown.value = true
      }, SAVING_NOTE_MS)
    }
  },
  { immediate: true },
)

// A new line, the thinking line or the review: the first element that was not there before is
// what to show from its start. The user's own message always brings the conversation back.
watch(
  () => [lines.value.length, isThinking.value, session.value?.current_step] as const,
  (_, [previousLength]) => {
    const known = new Set(contentRef.value?.children ?? [])
    const isOwnLine = lines.value.length > previousLength && lines.value.at(-1)?.role === 'user'

    void nextTick(() => {
      anchor = [...(contentRef.value?.children ?? [])].find((item) => !known.has(item)) ?? anchor

      if (isOwnLine) {
        isFollowing = true
      }

      follow()
    })
  },
)

onMounted(() => follow())

onBeforeUnmount(() => {
  if (slowTimer) {
    clearTimeout(slowTimer)
  }

  if (savingTimer) {
    clearTimeout(savingTimer)
  }
})

/**
 * Whether the transcript follows the conversation: it does at the end, and where it was put to
 * show a new reply from its start; someone who scrolled away to read stays where they are.
 */
let isFollowing = true

/** The start of the newest content: brought into view, never scrolled past while following. */
let anchor: Element | null = null

/** Where the transcript was last put, to tell its own scroll events from the user's. */
let ownTop: number | null = null

const anchorTopIn = (element: HTMLElement) =>
  anchor?.isConnected
    ? anchor.getBoundingClientRect().top - element.getBoundingClientRect().top + element.scrollTop
    : null

const follow = () => {
  const element = transcriptRef.value

  if (!element || !isFollowing) {
    return
  }

  element.scrollTop = transcriptFollowTop(element, anchorTopIn(element))
  ownTop = element.scrollTop
}

const onTranscriptScroll = () => {
  const element = transcriptRef.value

  if (!element || !isUserScroll(element.scrollTop, ownTop)) {
    return
  }

  ownTop = null
  isFollowing = isTranscriptAtEnd(element)
}

const submit = async () => {
  if (!canSend.value) {
    return
  }

  const message = text.value

  text.value = ''

  // Not sent: the text comes back to resend or copy, unless something new was typed meanwhile.
  if (!(await sendText(message)) && !text.value.trim()) {
    text.value = message
    failedText.value = message
  }
}

const retry = () => {
  if (failedSuggestion.value) {
    void retrySuggestion()

    return
  }

  void submit()
}

/** A full page load: WordPress asks for the login again, the page then has a fresh nonce. */
const reloadPage = () => {
  window.location.reload()
}

/** Where focus goes when what had it is gone; the transcript when no message can be typed. */
const focusInput = () => {
  if (inputRef.value && !(isInputOff.value && !text.value)) {
    inputRef.value.focus()

    return
  }

  transcriptRef.value?.focus({ preventScroll: true })
}

defineExpose({ focusInput })

// What fills in later (the review after its skeleton), and a window made smaller or larger.
useResizeObserver(contentRef, follow)
useResizeObserver(transcriptRef, follow)
</script>

<style scoped lang="scss">
// Chat
.amst-welcome-ai-chat {
  display: flex;
  flex-direction: column;
  gap: 12px;
  min-width: 0;
  // A chat window, framed like the setup panel next to it: the conversation scrolls, the chips
  // and the input stay at the bottom.
  height: clamp(480px, calc(100vh - 240px), 760px);
  padding: 16px;
  border: 1px solid var(--theme-divider);
  border-radius: 12px;
  background: var(--theme-ground-level-1-foreground);
  box-sizing: border-box;

  // Transcript: the scroll area
  &__transcript {
    display: flex;
    flex-direction: column;
    flex: 1 1 auto;
    min-height: 0;
    // Never sideways: a bubble wraps a long word (a URL, an email address) instead
    overflow-x: hidden;
    overflow-y: auto;
    padding: 4px 4px 8px;
  }

  // Header: the actions go under the title when the chat is narrow
  &__header {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: space-between;
    gap: 8px 12px;
    margin: -16px -16px 0;
    padding: 16px;
    border-bottom: 1px solid var(--theme-divider);
  }

  // Heading: takes the room the actions leave, at least what keeps the subtitle readable
  &__heading {
    flex: 1 1 220px;
    min-width: 0;
  }

  // To Setup: only while the panel is under the chat (the layout's breakpoint)
  &__to-setup {
    @container (min-width: 881px) {
      display: none;
    }
  }

  // How It Works
  &__intro {
    display: flex;
    flex-direction: column;
    gap: 12px;
    padding: 16px;
    border-radius: 12px;
    background: var(--theme-main-danube-o5);
  }

  &__intro-steps {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(min(200px, 100%), 1fr));
    gap: 16px;
    margin: 0;
    padding: 0;
    list-style: none;
  }

  &__intro-step {
    display: flex;
    align-items: flex-start;
    gap: 8px;
  }

  &__privacy {
    display: flex;
    align-items: center;
    gap: 6px;
  }

  // Content: lines, review, confirmation; a short conversation sits right above the input
  &__content {
    display: flex;
    flex-direction: column;
    gap: 12px;
    min-width: 0;
    margin-top: auto;
  }

  // Line: breaks anywhere when a word is longer than the bubble
  &__line {
    max-width: 85%;
    padding: 10px 14px;
    border-radius: 14px;
    white-space: pre-line;
    overflow-wrap: anywhere;
    font-size: 14px;
    line-height: 20px;

    // Assistant
    &--assistant {
      align-self: flex-start;
      background: var(--theme-main-danube-o5);
      color: var(--theme-main-text-0);
      border-bottom-left-radius: 4px;
    }

    // User: the darker brand fill, so the text keeps 4.5:1 in the dark theme too
    &--user {
      align-self: flex-end;
      background: var(--map-brand-primary-fill-1);
      color: var(--theme-ground-level-1-foreground);
      border-bottom-right-radius: 4px;
    }

    // Notice
    &--notice {
      align-self: center;
      max-width: 100%;
      padding: 4px 12px;
      color: var(--map-base-yankees-text--1);
      font-size: 13px;
    }

    // Thinking
    &--thinking {
      color: var(--map-base-yankees-text--1);
      font-style: italic;
    }
  }

  // Dots: the wait is alive
  &__dots {
    display: inline-flex;
    gap: 3px;
    margin-inline-start: 4px;

    i {
      width: 4px;
      height: 4px;
      border-radius: 50%;
      background: currentColor;
      animation: amst-welcome-ai-dot 1.2s ease-in-out infinite;

      &:nth-child(2) {
        animation-delay: 0.2s;
      }

      &:nth-child(3) {
        animation-delay: 0.4s;
      }
    }

    // Reduced Motion
    @media (prefers-reduced-motion: reduce) {
      i {
        animation: none;
      }
    }
  }

  // Expired
  &__expired {
    display: flex;
    flex-direction: column;
    gap: 12px;
    padding: 16px;
    border: 1px dashed var(--theme-divider);
    border-radius: 12px;
  }

  // Notice
  &__notice {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
    padding: 10px 12px;
    border-radius: 8px;
    font-size: 14px;

    // Text: next to the icon, the actions wrap below it when the row is short
    > span {
      flex: 1 1 240px;
    }

    // Warning
    &--warning {
      background: color-mix(in srgb, var(--map-status-warning-symbol-0) 10%, transparent);
    }

    // Error
    &--error {
      background: color-mix(in srgb, var(--map-status-error-symbol-0) 10%, transparent);
    }
  }

  // Chips
  &__chips {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 8px;
  }

  // Input
  &__input {
    display: flex;
    gap: 8px;
    align-items: center;
  }

  // Field: a focus ring like the buttons' (the library only darkens the border)
  &__field {
    flex: 1;
    min-width: 0;
    border-radius: 8px;

    &:focus-within {
      outline: 2px solid var(--map-brand-primary-stroke-0);
      outline-offset: 2px;
    }
  }

  // Input Note
  &__input-note {
    margin-top: -4px;
    color: var(--map-base-yankees-text--1);

    // Warning
    &--warning {
      color: var(--map-status-warning-symbol-0);
    }
  }
}

// Dots Animation
@keyframes amst-welcome-ai-dot {
  0%,
  80%,
  100% {
    opacity: 0.25;
  }

  40% {
    opacity: 1;
  }
}
</style>
