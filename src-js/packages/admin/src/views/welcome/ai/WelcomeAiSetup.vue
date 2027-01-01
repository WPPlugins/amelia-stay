<template>
  <div class="amst-welcome-ai">
    <!-- Loading: the first open, and "Start over" / "Start again" -->
    <AmSkeleton
      v-if="isLoading || isStarting"
      animated
      role="status"
      :aria-label="t('welcome.ai.loading')"
    >
      <template #template>
        <div class="amst-welcome-ai__layout">
          <div class="am-flex am-flex-direction-column am-gap-16">
            <AmSkeletonItem class="amst-welcome-ai__skeleton-line" />
            <AmSkeletonItem class="amst-welcome-ai__skeleton-chat" />
            <AmSkeletonItem class="amst-welcome-ai__skeleton-input" />
          </div>
          <AmSkeletonItem class="amst-welcome-ai__skeleton-panel" />
        </div>
      </template>
    </AmSkeleton>
    <!-- /Loading -->

    <!-- Consent -->
    <WelcomeAiConsent v-else-if="showsConsent" @manual="onDecline" />
    <!-- /Consent -->

    <!-- Could Not Start: only once the call to start it has failed -->
    <div v-else-if="!session" class="amst-welcome-ai__start-error">
      <span class="medium-18">{{ startErrorLabel }}</span>
      <div class="am-flex am-gap-16 am-flex-wrap">
        <AmButtonAction priority="secondary" @click="goManual">
          {{ t('welcome.ai.continueManually') }}
        </AmButtonAction>
        <AmButtonAction v-if="canStartAgain" @click="startSession(true)">
          {{ t('welcome.ai.startAgain') }}
        </AmButtonAction>
      </div>
    </div>
    <!-- /Could Not Start -->

    <!-- Chat + Setup Panel -->
    <div v-else class="amst-welcome-ai__layout" @focusin="onFocusIn">
      <WelcomeAiChat
        ref="chatRef"
        class="amst-welcome-ai__chat"
        @manual="goManual"
        @setup="panelRef?.focusTitle()"
      />
      <WelcomeAiPanel ref="panelRef" class="amst-welcome-ai__panel" />
    </div>
    <!-- /Chat + Setup Panel -->
  </div>
</template>

<script setup lang="ts">
import { VIEW_WELCOME_MANUAL_PROPERTY_PAGE } from '@admin/constants/pages'
import { useWelcomeAiStore } from '@admin/stores/pages/welcome/welcomeAiStore'
import WelcomeAiConsent from './_components/WelcomeAiConsent.vue'
import WelcomeAiChat from './_components/WelcomeAiChat.vue'
import WelcomeAiPanel from './_components/WelcomeAiPanel.vue'
import { isWelcomeAiLoggedOut } from '@admin/utils/pages/welcome/utilWelcomeAi'
import { useWelcomeAiLeaveGuard } from '@admin/composables/useWelcomeAiLeaveGuard'
import { isFocusLost, isInOpenForm, welcomeAiFocusTarget } from './_components/welcomeAiFocus'
import { handOverAiDraft } from '../manual/welcomeManualDraft'

const { t } = useI18n()
const router = useRouter()

const store = useWelcomeAiStore()
const {
  status,
  session,
  isBusy,
  isStarting,
  startError,
  unavailableKind,
  showsAiChoice,
  hasPendingChanges,
  openStepId,
} = storeToRefs(store)
const { loadStatus, startSession, declineConsent, drainPatches } = store

const isLoading = ref(true)
const chatRef = ref<InstanceType<typeof WelcomeAiChat> | null>(null)
const panelRef = ref<InstanceType<typeof WelcomeAiPanel> | null>(null)

/** Consent is asked once, before anything is sent; afterwards the chat opens (or resumes). */
const showsConsent = computed(() => !status.value?.consentGiven && !session.value)

/** A refusal nothing resets (the AI service is off for this site): only manual is left. */
const canStartAgain = computed(() => unavailableKind.value !== 'closed')

const startErrorLabel = computed(() => {
  if (isWelcomeAiLoggedOut(startError.value)) {
    return t('welcome.ai.chat.loggedOut')
  }

  switch (unavailableKind.value) {
    case 'closed':
      return t('welcome.ai.chat.unavailableClosed')
    case 'wait':
      return t('welcome.ai.chat.unavailableLater')
    default:
      return t('welcome.ai.connectFailed')
  }
})

// A reload or a closed tab now would lose an edit the platform does not have yet: ask first.
useWelcomeAiLeaveGuard(hasPendingChanges)

// The wait is over (a reply, an accepted step, a chip, "Start over"): when what had focus went away
// with it (a disabled chip, a replaced button, the whole layout), the chat input takes it. Not on
// the first open of the page, and never from a field someone is typing in.
watch(
  () => isBusy.value || isStarting.value,
  (waiting, wasWaiting) => {
    if (waiting || !wasWaiting || isLoading.value) {
      return
    }

    const target = welcomeAiFocusTarget('settled', {
      lost: isFocusLost(document.activeElement, document.body),
      inOpenForm: isInOpenForm(lastFocused, openStepId.value),
    })

    if (target === 'chat') {
      chatRef.value?.focusInput()
    }
  },
  { flush: 'post' },
)

onMounted(async () => {
  const current = status.value ?? (await loadStatus())

  // Not offered (or no answer from the site): the manual form is the way in.
  if (!current || (!session.value && !showsAiChoice.value)) {
    void goManual()

    return
  }

  if (current.consentGiven && !session.value) {
    await startSession(true)
  }

  isLoading.value = false
})

/** What last had focus in the chat or the panel (an element focus left without an event). */
let lastFocused: Element | null = null

const onFocusIn = (event: FocusEvent) => {
  lastFocused = event.target instanceof Element ? event.target : null
}

/** Set while "Continue manually" waits for a card's edit: a second click does not start again. */
let isLeaving = false

/**
 * "Continue manually": the manual form opens with what the assistant's draft holds. An edit of an
 * open card still waiting or on its way is sent first, so the draft handed over has it; when it
 * cannot be sent, the form opens with what the platform has.
 */
const goManual = async () => {
  if (isLeaving) {
    return
  }

  isLeaving = true

  try {
    if (session.value && hasPendingChanges.value) {
      await drainPatches().catch(() => false)
    }

    handOverAiDraft(session.value?.draft ?? null)
    await router.push({ name: VIEW_WELCOME_MANUAL_PROPERTY_PAGE })
  } finally {
    isLeaving = false
  }
}

/** "Set up manually instead": remembered, so the welcome page does not offer AI again. */
const onDecline = async () => {
  await declineConsent()

  await goManual()
}
</script>

<style scoped lang="scss">
// Welcome AI Setup
.amst-welcome-ai {
  width: 100%;

  // Layout
  &__layout {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 400px;
    gap: 24px;
    align-items: start;

    @container (max-width: 880px) {
      grid-template-columns: minmax(0, 1fr);
    }
  }

  // Panel
  &__panel {
    position: sticky;
    top: 48px;

    // Stacked: the chat first (its input on the first screen), the panel below it, in the same
    // order as the keyboard goes
    @container (max-width: 880px) {
      position: static;
    }

    // Short window: scrolls with the page (see the panel's own rule)
    @media (max-height: 720px) {
      position: static;
    }
  }

  // Could Not Start
  &__start-error {
    display: flex;
    flex-direction: column;
    gap: 16px;
    max-width: 640px;
    margin: 0 auto;
    padding: 24px 0;
  }

  // Skeleton
  &__skeleton-line {
    width: 70%;
    height: 48px;
  }

  &__skeleton-chat {
    height: 240px;
  }

  &__skeleton-input {
    height: 40px;
  }

  &__skeleton-panel {
    height: 360px;
  }
}
</style>
