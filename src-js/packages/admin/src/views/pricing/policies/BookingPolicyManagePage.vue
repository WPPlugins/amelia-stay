<template>
  <!-- Policy Form -->
  <ManagePageLayout
    :parent-title="t('bookingPolicies.title')"
    :page-title="title"
    :parent-route="{ path: '/policies' }"
    :on-back="back"
  >
    <PageEmptyState v-if="!canManage" :title="t('bookingPolicies.forbidden')" />
    <PageEmptyState v-else-if="!property" :title="t('bookingPolicies.noProperty')" />
    <BookingPolicyManageSkeleton
      v-else-if="loadingForm || loading"
      class="amst-policy-form"
      :is-edit="!!editId"
    />
    <div v-else-if="loadError || listError" role="alert">
      <AmAlert type="error" :title="loadError || listError" full-width /><AmButtonAction
        @click="retry"
        >{{ t('bookingPolicies.retry') }}</AmButtonAction
      >
    </div>
    <AmForm v-else class="amst-policy-form" @submit.prevent="save">
      <!-- Form Sections -->
      <div class="am-flex am-flex-direction-column am-gap-24 am-min-width-0">
        <AmAlert
          v-if="editId"
          type="info"
          :title="t('bookingPolicies.editNotice')"
          :description="t('bookingPolicies.editNoticeDetail')"
          full-width
        />
        <AmAlert
          v-else-if="!policies.some((policy) => policy.is_default)"
          type="info"
          :title="t('bookingPolicies.newDefault')"
          full-width
        />
        <AmAlert v-if="error" type="error" :title="error" full-width />
        <BookingPolicyField
          v-model="draft.name"
          :label="t('bookingPolicies.name')"
          :error="errors.name"
          required
          :maxlength="150"
          :disabled="busy"
          @blur="blur('name')"
        />
        <BookingPolicyPaymentSection
          v-model="draft"
          :errors="errors"
          :disabled="busy"
          @blur="blur"
        />
        <div class="amst-policy-form__divider" />
        <BookingPolicyCancellationSection
          v-model="draft"
          :errors="errors"
          :disabled="busy"
          :fixed-key="fixedKey"
          :matched-days="matchedDays"
          @blur="blur"
        />
      </div>
      <!-- /Form Sections -->
      <BookingPolicyRefundPreview
        :draft="draft"
        :property-id="property?.id"
        :currency="property?.baseCurrency ?? 'EUR'"
        :valid="valid"
        :has-errors="Object.keys(errors).length > 0"
        @matched="matchedDays = $event"
      />
    </AmForm>
    <template #footer
      ><AmButtonAction priority="secondary" :disabled="busy" @click="back">{{
        t('bookingPolicies.close')
      }}</AmButtonAction
      ><AmButtonAction
        v-if="canManage && property && !loadError && !listError"
        :disabled="duplicate || loadingForm || loading"
        :loading="busy"
        @click="save"
        >{{ t('bookingPolicies.save') }}</AmButtonAction
      ></template
    >
  </ManagePageLayout>
  <!-- /Policy Form -->
</template>
<script setup lang="ts">
import { useBookingPolicyForm } from './useBookingPolicyForm'
import BookingPolicyField from './BookingPolicyField.vue'
import BookingPolicyPaymentSection from './BookingPolicyPaymentSection.vue'
import BookingPolicyCancellationSection from './BookingPolicyCancellationSection.vue'
import BookingPolicyRefundPreview from './BookingPolicyRefundPreview.vue'
import BookingPolicyManageSkeleton from './BookingPolicyManageSkeleton.vue'
const { t } = useI18n()
const router = useRouter()
const matchedDays = ref<number>()
const {
  property,
  policies,
  loading,
  error,
  loadError,
  errors,
  valid,
  duplicate,
  editId,
  draft,
  fixedKey,
  busy,
  canManage,
  loadingForm,
  save,
  blur,
  reload,
  load,
  listError,
} = useBookingPolicyForm()
const title = computed(() =>
  editId.value ? draft.value.name || t('bookingPolicies.singular') : t('bookingPolicies.new'),
)
provide(
  'pageTitle',
  computed(() => t('pricing.title')),
)
const back = () => {
  void router.push('/policies')
}
const retry = () => {
  void load()
  void reload()
}
</script>
<style scoped lang="scss">
.amst-policy-form {
  display: grid;
  grid-template-columns: minmax(0, 1fr);
  gap: 24px;
  min-width: 0;
  // Sections
  &__divider {
    border-top: 1px solid var(--theme-divider);
  }
  // Desktop
  @media (min-width: 864px) {
    grid-template-columns: minmax(0, 1fr) 280px;
    gap: 32px;
  }
  @media (min-width: 1040px) {
    grid-template-columns: minmax(0, 1fr) 320px;
  }
}
</style>
