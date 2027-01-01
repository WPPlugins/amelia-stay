<template>
  <!-- Error: when there is no page yet, the alert tries creating it again -->
  <AmAlert
    v-if="error"
    type="error"
    :description="error"
    :action-text="page ? undefined : t('welcome.manual.page.retry')"
    :action="page ? undefined : load"
    role="status"
    full-width
  />
  <!-- /Error -->

  <!-- Page -->
  <WelcomeCard
    v-if="page"
    class="amst-welcome-page__card am-flex am-flex-direction-column am-gap-12"
  >
    <div class="am-flex am-align-items-center am-justify-content-between am-gap-8 am-flex-wrap">
      <span class="medium-16">{{ t('welcome.manual.page.pageTitle') }}</span>
      <!-- Status -->
      <AmBadge v-if="isPublished || canPublish" :color="isPublished ? 'leaf' : 'dusk'" size="s">
        {{ t(isPublished ? 'welcome.manual.page.published' : 'welcome.manual.page.draft') }}
      </AmBadge>
      <!-- /Status -->
    </div>
    <a
      class="amst-welcome-page__url regular-14 am-text-cut"
      :href="previewUrl"
      target="_blank"
      rel="noopener"
      >{{ page.url }}</a
    >
    <span class="regular-12 text-secondary">{{ t('welcome.manual.page.hint') }}</span>

    <!-- Page Actions -->
    <div class="am-flex am-gap-8 am-flex-wrap">
      <AmButtonAction
        priority="secondary"
        type="border"
        icon-start="eye-opened"
        :disabled="isPublishing"
        @click="preview"
      >
        {{ t('welcome.manual.page.preview') }}
      </AmButtonAction>
      <AmButtonAction v-if="canPublish" :loading="isPublishing" @click="publish">
        {{ t('welcome.manual.page.publish') }}
      </AmButtonAction>
    </div>
    <!-- /Page Actions -->
  </WelcomeCard>
  <!-- /Page -->

  <!-- Loading -->
  <AmSkeleton
    v-else-if="isLoading"
    animated
    role="status"
    :aria-label="t('welcome.manual.page.loading')"
  >
    <template #template>
      <div class="am-flex am-flex-direction-column am-gap-12">
        <AmSkeletonItem class="amst-welcome-page__skeleton-title" />
        <AmSkeletonItem class="amst-welcome-page__skeleton-line" />
        <AmSkeletonItem class="amst-welcome-page__skeleton-button" />
      </div>
    </template>
  </AmSkeleton>
  <!-- /Loading -->
</template>

<script setup lang="ts">
import {
  apiErrorMessage,
  createApiClient,
  ensureBookingPage,
  publishBookingPage,
  type BookingPage,
} from '@ameliastay/shared'
import WelcomeCard from './WelcomeCard.vue'

const emit = defineEmits<{ publishing: [value: boolean] }>()
const { t } = useI18n()

const page = ref<BookingPage | null>(null)
const isLoading = ref(true)
const isPublishing = ref(false)
const error = ref('')

const isPublished = computed(() => page.value?.status === 'publish')
const canPublish = computed(
  () => page.value?.status === 'draft' || page.value?.status === 'pending',
)
const previewUrl = computed(() => (isPublished.value ? page.value?.url : page.value?.preview_url))

const preview = () => {
  if (previewUrl.value) {
    window.open(previewUrl.value, '_blank', 'noopener')
  }
}

const publish = async () => {
  isPublishing.value = true
  emit('publishing', true)
  error.value = ''

  try {
    page.value = (await publishBookingPage(createApiClient())) ?? page.value
  } catch (caught) {
    error.value = apiErrorMessage(caught) ?? t('welcome.manual.page.failed')
  } finally {
    isPublishing.value = false
    emit('publishing', false)
  }
}

/** Load the booking page on arrival, creating it only when needed. */
const load = async () => {
  isLoading.value = true
  error.value = ''

  try {
    page.value = await ensureBookingPage(createApiClient())

    // No page in the answer: say so, so the alert offers to try again.
    if (!page.value) {
      error.value = t('welcome.manual.page.failed')
    }
  } catch (caught) {
    error.value = apiErrorMessage(caught) ?? t('welcome.manual.page.failed')
  } finally {
    isLoading.value = false
  }
}

void load()
</script>

<style scoped lang="scss">
// Booking Page Card
.amst-welcome-page {
  // Url
  &__url {
    color: var(--map-brand-primary-symbol-0);
    text-decoration: none;
  }

  // Skeleton
  &__skeleton-title {
    width: 40%;
    height: 22px;
  }

  &__skeleton-line {
    height: 16px;
  }

  &__skeleton-button {
    width: 120px;
    height: 40px;
  }
}
</style>
