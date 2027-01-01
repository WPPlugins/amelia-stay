<template>
  <!-- Notifications -->
  <AmForm
    class="amst-settings-notifications am-flex am-flex-direction-column am-gap-24"
    @submit.prevent
  >
    <!-- Sender -->
    <SettingsCard
      :title="t('settings.notifications.sender')"
      :description="t('settings.notifications.senderDescription')"
    >
      <div class="amst-settings-notifications__row">
        <AmFormItem
          :label="t('settings.notifications.senderName')"
          :error="store.errors.notifications.senderName"
        >
          <AmInput
            :model-value="form.senderName"
            @update:model-value="store.setField('notifications', 'senderName', $event)"
          />
        </AmFormItem>
        <AmFormItem
          :label="t('settings.notifications.replyTo')"
          :tooltip="t('settings.notifications.replyToTooltip')"
          :error="store.errors.notifications.replyTo"
        >
          <AmInput
            :model-value="form.replyTo"
            @update:model-value="store.setField('notifications', 'replyTo', $event)"
          />
        </AmFormItem>
      </div>
      <!-- Header Preview -->
      <aside
        class="amst-settings-notifications__preview am-p-16 am-flex am-flex-direction-column am-gap-8"
        aria-live="polite"
      >
        <h3 class="amst-settings-notifications__preview-label regular-12 am-m-0">
          {{ t('settings.notifications.previewTitle') }}
        </h3>
        <dl class="am-m-0 regular-14 am-flex am-flex-direction-column am-gap-8">
          <div class="am-flex am-gap-16">
            <dt class="amst-settings-notifications__preview-label">
              {{ t('settings.notifications.from') }}
            </dt>
            <dd class="am-m-0">{{ senderPreview }}</dd>
          </div>
          <div class="am-flex am-gap-16">
            <dt class="amst-settings-notifications__preview-label">
              {{ t('settings.notifications.replyToPreview') }}
            </dt>
            <dd class="am-m-0">{{ replyToPreview }}</dd>
          </div>
        </dl>
      </aside>
      <!-- /Header Preview -->
    </SettingsCard>
    <!-- /Sender -->
    <!-- Staff -->
    <SettingsCard :title="t('settings.notifications.staff')">
      <AmFormItem :error="store.errors.notifications.adminNotifyOnBooking">
        <AmSwitch
          :model-value="form.adminNotifyOnBooking"
          :title="t('settings.notifications.notifyStaff')"
          :description="t('settings.notifications.notifyStaffDescription')"
          @update:model-value="store.setField('notifications', 'adminNotifyOnBooking', $event)"
        />
      </AmFormItem>
      <div class="amst-settings-notifications__row">
        <AmFormItem
          :label="t('settings.notifications.notificationEmail')"
          :error="store.errors.notifications.adminNotifyEmail"
        >
          <AmInput
            :model-value="form.adminNotifyEmail"
            :disabled="!form.adminNotifyOnBooking"
            @update:model-value="store.setField('notifications', 'adminNotifyEmail', $event)"
          />
        </AmFormItem>
      </div>
    </SettingsCard>
    <!-- /Staff -->
  </AmForm>
  <!-- /Notifications -->
</template>
<script setup lang="ts">
import SettingsCard from '../../_components/SettingsCard.vue'

const { t } = useI18n()
const store = useSettingsStore()
const form = computed(() => store.forms.notifications)
const senderPreview = computed(
  () =>
    `${form.value.senderName.trim() || store.fallbacks?.blogname || ''} <${store.fallbacks?.adminEmail || ''}>`,
)
const replyToPreview = computed(
  () => form.value.replyTo.trim() || store.fallbacks?.adminEmail || '',
)
</script>
<style scoped lang="scss">
.amst-settings-notifications {
  container-type: inline-size;
  // Rows
  &__row {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: 16px 12px;
  }
  // Header Preview
  &__preview {
    min-width: 0;
    overflow-wrap: anywhere;
    border-radius: 12px;
    background: var(--map-base-danube-fill--4);
  }
  &__preview-label {
    color: var(--theme-main-text--1);
  }
  dt {
    flex: 0 0 60px;
  }
  // Wide Content
  @container (min-width: 440px) {
    &__row {
      grid-template-columns: repeat(2, minmax(0, 1fr));
    }
  }
}
</style>
