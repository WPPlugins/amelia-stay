<template>
  <!-- Advanced -->
  <AmForm class="amst-settings-advanced am-flex am-flex-direction-column am-gap-24" @submit.prevent>
    <!-- Retention -->
    <SettingsCard :title="t('settings.advanced.retention')">
      <AmFormItem :error="store.errors.advanced.logRetentionDays">
        <i18n-t
          keypath="settings.advanced.logRetention"
          tag="div"
          class="amst-settings-advanced__sentence regular-14"
        >
          <template #days>
            <br class="amst-settings-advanced__sentence-break" />
            <AmInputNumber
              class="amst-settings-advanced__number"
              :model-value="form.logRetentionDays"
              :min="1"
              :step="1"
              :precision="0"
              :aria-label="t('settings.advanced.logRetentionLabel')"
              @update:model-value="store.setField('advanced', 'logRetentionDays', $event)"
            />
          </template>
        </i18n-t>
      </AmFormItem>
    </SettingsCard>
    <!-- /Retention -->
    <!-- Tasks -->
    <SettingsCard :title="t('settings.tasks.title')" :description="t('settings.tasks.description')">
      <SettingsTasksTable
        :tasks="tasks"
        :errors="store.errors.advanced"
        @update:enabled="store.setTaskEnabled"
      />
    </SettingsCard>
    <!-- /Tasks -->
    <!-- Danger Zone -->
    <SettingsCard :title="t('settings.advanced.dangerZone')" :danger="form.deleteDataOnUninstall">
      <AmFormItem :error="store.errors.advanced.deleteDataOnUninstall">
        <AmSwitch
          :model-value="form.deleteDataOnUninstall"
          :title="t('settings.advanced.deleteData')"
          :description="t('settings.advanced.deleteDataDescription')"
          @update:model-value="store.setField('advanced', 'deleteDataOnUninstall', $event)"
        />
      </AmFormItem>
      <AmAlert
        v-if="form.deleteDataOnUninstall"
        type="error"
        :title="t('settings.advanced.deleteWarning')"
        :description="t('settings.advanced.deleteWarningDescription')"
        full-width
      />
    </SettingsCard>
    <!-- /Danger Zone -->
  </AmForm>
  <!-- /Advanced -->
</template>
<script setup lang="ts">
import SettingsCard from '../../_components/SettingsCard.vue'
import SettingsTasksTable from '../../_components/SettingsTasksTable.vue'

const { t } = useI18n()
const store = useSettingsStore()
const form = computed(() => store.forms.advanced)
const tasks = computed(() =>
  store.scheduledTasks.map((task) => ({
    ...task,
    enabled: form.value.taskEnabled[task.hook] ?? task.enabled,
  })),
)
</script>
<style scoped lang="scss">
.amst-settings-advanced {
  container-type: inline-size;
  // Sentences
  &__sentence {
    // Cancels the input's bottom margin, which only keeps the text centred on the input.
    margin-bottom: -8px;
    color: var(--theme-main-text-0);
  }
  &__number {
    width: 132px;
    margin: 8px 4px 8px 0;
    vertical-align: middle;
  }
  // Wide Content
  @container (min-width: 440px) {
    &__sentence {
      margin-bottom: 0;
    }
    &__sentence-break {
      display: none;
    }
    &__number {
      margin: 0 4px;
    }
  }
}
</style>
