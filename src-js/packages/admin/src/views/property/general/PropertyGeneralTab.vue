<template>
  <!-- General -->
  <div ref="formRoot" class="amst-property-general">
    <!-- Loading -->
    <PropertyGeneralSkeleton v-if="state.loading.value" />
    <!-- /Loading -->

    <!-- Empty and Error -->
    <PageEmptyState
      v-else-if="!state.propertyId.value || state.loadError.value"
      :title="
        t(state.loadError.value ? 'property.general.loadFailed' : 'property.general.noProperty')
      "
    >
      <template v-if="state.loadError.value" #actionButton>
        <AmButtonAction @click="state.load">{{ t('property.general.retry') }}</AmButtonAction>
      </template>
    </PageEmptyState>
    <!-- /Empty and Error -->

    <!-- Form -->
    <AmForm
      v-else-if="state.saved.value"
      id="property-general-form"
      :model="state.draft.value"
      class="am-flex am-flex-direction-column am-gap-24"
      @submit.prevent="state.save"
    >
      <PropertyIdentity v-bind="section" />
      <PropertyAddress v-bind="section" />
      <PropertyContact
        v-bind="section"
        :phone-key="state.phoneKey.value"
        :phone-seed="state.phoneSeed.value"
        @phone-text="state.phoneText.value = $event"
        @phone-valid="state.phoneValid.value = $event"
      />
      <PropertyLocalization
        v-bind="section"
        :saved-timezone="state.baseline.value.timezone"
        :has-bookings="state.saved.value.has_bookings"
        :currency-changed="state.currencyChanged.value"
        :timezone-changed="state.timezoneChanged.value"
      />
      <PropertyStayRules v-bind="section" :saved-times="state.baseline.value" />
      <PropertyGuestRegistration v-bind="section" />
      <!-- Save Error -->
      <AmAlert
        v-if="state.saveError.value"
        type="error"
        full-width
        :description="state.saveError.value"
      />
      <!-- /Save Error -->
    </AmForm>
    <!-- /Form -->
  </div>
  <!-- /General -->
</template>
<script setup lang="ts">
import { focusFirstInvalidField } from '@admin/utils/global/utilFocusInvalidField'
import type { PropertyGeneralState } from './usePropertyGeneral'
import PropertyGeneralSkeleton from './_components/PropertyGeneralSkeleton.vue'
import PropertyIdentity from './_components/PropertyIdentity.vue'
import PropertyAddress from './_components/PropertyAddress.vue'
import PropertyContact from './_components/PropertyContact.vue'
import PropertyLocalization from './_components/PropertyLocalization.vue'
import PropertyGuestRegistration from './_components/PropertyGuestRegistration.vue'
import PropertyStayRules from './_components/PropertyStayRules.vue'
const props = defineProps<{ state: PropertyGeneralState }>()
const { t } = useI18n()
const formRoot = ref<HTMLElement | null>(null)
const section = computed(() => ({
  draft: props.state.draft.value,
  errors: props.state.errors.value,
  update: props.state.update,
  blur: props.state.blur,
}))
watch(
  () => props.state.validationAttempt.value,
  async () => {
    await nextTick()
    focusFirstInvalidField(formRoot.value)
  },
)
</script>
<style scoped lang="scss">
.amst-property-general {
  container-type: inline-size;
  width: 100%;
  // Form and fields
  :deep(#property-general-form) {
    container-type: inline-size;
  }
  :deep(.amst-property-general__grid) {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: 16px 12px;
  }
  :deep(.am-form-item) {
    margin-bottom: 0;
    min-width: 0;
  }
  :deep(.amst-property-general__full) {
    grid-column: 1 / -1;
  }
  :deep(.amst-property-general__muted) {
    color: var(--theme-main-text--1);
  }
}
// Leave room for classic scrollbars, including 17px Windows gutters.
@container (min-width: 640px) {
  .amst-property-general :deep(.amst-property-general__grid) {
    grid-template-columns: repeat(2, minmax(0, 1fr));
  }
  .amst-property-general :deep(.amst-property-general__name) {
    grid-column: 1 / -1;
  }
}
// The 1040 app shell stays at three columns with a 927–944px form.
@container (min-width: 912px) {
  .amst-property-general :deep(.amst-property-general__grid) {
    grid-template-columns: repeat(3, minmax(0, 1fr));
  }
  .amst-property-general :deep(.amst-property-general__name) {
    grid-column: auto;
  }
  // Address fields keep their source order here too, so Tab follows what is on screen.
}
</style>
