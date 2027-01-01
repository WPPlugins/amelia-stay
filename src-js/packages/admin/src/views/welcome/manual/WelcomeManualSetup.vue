<template>
  <div class="amst-welcome-manual">
    <!-- Header -->
    <div class="am-flex am-flex-direction-column am-gap-8">
      <WelcomeSteps v-if="store.step !== 'welcome'" :steps="SETUP_STEPS" :current="store.step" />
      <!-- Title: takes the focus when the step changes, so the keyboard stays in the wizard -->
      <span ref="title" class="amst-welcome-manual__title medium-24" tabindex="-1">
        {{ t(`welcome.manual.steps.${store.step}.title`) }}
      </span>
      <!-- /Title -->
      <span class="regular-16 text-secondary">
        {{ t(`welcome.manual.steps.${store.step}.subtitle`) }}
      </span>
    </div>
    <!-- /Header -->

    <!-- Error -->
    <AmAlert
      v-if="store.submitError"
      type="error"
      :description="store.submitError"
      role="status"
      full-width
    />
    <!-- /Error -->

    <!-- Restored Draft -->
    <AmAlert
      v-if="store.isDraftRestored && !store.isLastStep"
      type="info"
      :description="
        t(store.isFromAssistant ? 'welcome.manual.draftFromAi' : 'welcome.manual.draftRestored')
      "
      :action-text="t('welcome.manual.startEmpty')"
      :action="store.startEmpty"
      full-width
    />
    <!-- /Restored Draft -->

    <!-- Step -->
    <RouterView />
    <!-- /Step -->

    <!-- Actions -->
    <div
      v-if="!store.isFirstStep && !store.isLastStep"
      class="am-flex am-gap-16 am-flex-wrap am-justify-content-end"
    >
      <AmButtonAction priority="secondary" :disabled="store.isSaving" @click="goBack">
        {{ t('welcome.manual.back') }}
      </AmButtonAction>
      <AmButtonAction :loading="store.isSaving" @click="goNext">
        {{ t(store.isSubmitStep ? 'welcome.manual.submit' : 'welcome.manual.continue') }}
      </AmButtonAction>
    </div>
    <!-- /Actions -->
  </div>
</template>

<script setup lang="ts">
import { useWelcomeManualStore } from '@admin/stores/pages/welcome/welcomeManualStore'
import { MANUAL_STEPS, type WelcomeManualStep } from './welcomeManualForm'
import { manualStepRoute, manualStepOfRoute } from './welcomeManualSteps'
import WelcomeSteps from './_components/WelcomeSteps.vue'

/** The steps after the choice, the ones Start promises; the choice itself is not counted. */
const SETUP_STEPS = MANUAL_STEPS.filter((step) => step !== 'welcome')

const { t } = useI18n()
const router = useRouter()
const route = useRoute()
const store = useWelcomeManualStore()

const title = useTemplateRef<HTMLElement>('title')

const goTo = (step: WelcomeManualStep | null) => {
  if (step) {
    void router.push({ name: manualStepRoute(step) })
  }
}

const goBack = () => {
  goTo(store.previous())
}

const goNext = async () => {
  goTo(await store.next())
}

// The draft opens before the route is read, so its step is not overwritten first.
store.open()

let isEntering = true

/**
 * The step is the route's: a reload or the browser's Back lands on the right one, and the step
 * shown is the step validated. Entering through the welcome step resumes the draft's step
 * instead. While the policy step saves, Continue decides; once the save ends, the route
 * (moved meanwhile by Back, or not) is applied again.
 */
const syncStep = () => {
  const step = manualStepOfRoute(route.name)
  const resumes = isEntering && step === 'welcome' && store.step !== 'welcome'

  if (!step || store.isSaving) {
    return
  }

  isEntering = false

  // Once the property exists, the steps that made it are done: edits there would not be saved.
  if ((store.receipt || store.isAlreadySetUp) && step !== 'page') {
    void router.replace({ name: manualStepRoute('page') })
  } else if (resumes) {
    void router.replace({ name: manualStepRoute(store.step) })
  } else {
    store.setStep(step)
  }
}

watch([() => route.name, () => store.isSaving], syncStep, { immediate: true })

// A new step replaces the content the focus was in: its title takes it, not the top of the page.
watch(
  () => store.step,
  async () => {
    await nextTick()
    title.value?.focus()
  },
)
</script>

<style scoped lang="scss">
// Manual Setup
.amst-welcome-manual {
  display: flex;
  flex-direction: column;
  gap: 24px;
  width: 100%;
  max-width: 720px;
  margin: 0 auto;
  padding: 0 0 24px;

  // Title: focused by the wizard, not by the owner, so no ring around plain text
  &__title:focus {
    outline: none;
  }
}
</style>
