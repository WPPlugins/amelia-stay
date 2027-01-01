<template>
  <!-- Scheduled Tasks -->
  <div class="amst-settings-tasks" role="table" :aria-label="t('settings.tasks.title')">
    <!-- Header -->
    <div class="amst-settings-tasks__header regular-12" role="row">
      <span role="columnheader">{{ t('settings.tasks.task') }}</span>
      <span role="columnheader">{{ t('settings.tasks.lastRun') }}</span>
      <span role="columnheader">{{ t('settings.tasks.result') }}</span>
      <span role="columnheader">{{ t('settings.tasks.enabled') }}</span>
    </div>
    <!-- /Header -->
    <!-- Rows -->
    <div
      v-for="task in visibleTasks"
      :key="task.hook"
      class="amst-settings-tasks__row am-gap-row-4 am-gap-column-12"
      role="row"
      :data-task="task.hook"
    >
      <span
        class="amst-settings-tasks__name am-flex am-align-items-center am-gap-4 regular-14"
        role="cell"
      >
        {{ taskLabel(task.hook) }}
        <!-- Help -->
        <AmTooltip :content="taskHelp(task)" :trigger="['hover', 'focus']" placement="top">
          <button
            type="button"
            class="amst-settings-tasks__help am-flex am-cursor-pointer"
            :aria-label="t('settings.tasks.about', { task: taskLabel(task.hook) })"
          >
            <AmIcon
              name="question-circle"
              type="outline"
              size="xs"
              outer-size="16px"
              color="var(--map-base-danube-symbol-2)"
            />
          </button>
        </AmTooltip>
        <!-- /Help -->
      </span>
      <div class="amst-settings-tasks__metadata am-flex am-align-items-center am-gap-8">
        <span class="amst-settings-tasks__time regular-14" role="cell">{{
          lastRun(task.last_run_at)
        }}</span>
        <span role="cell">
          <!-- Result -->
          <template v-if="task.last_run_at !== null">
            <AmBadge v-if="taskResult(task) === 'success'" color="leaf" size="s">{{
              t('settings.tasks.completed')
            }}</AmBadge>
            <AmTooltip
              v-else-if="
                taskResult(task) === 'completed_with_errors' || taskResult(task) === 'failed'
              "
              :content="failedItemsTooltip(task)"
              :disabled="!hasFailureDetails(task)"
              :trigger="['hover', 'focus']"
            >
              <AmBadge
                :color="taskResult(task) === 'failed' ? 'red' : 'orange'"
                size="s"
                :tabindex="hasFailureDetails(task) ? 0 : undefined"
                >{{
                  taskResult(task) === 'failed'
                    ? t('settings.tasks.failed')
                    : t('settings.tasks.completedWithErrors')
                }}</AmBadge
              >
            </AmTooltip>
            <span v-else>{{ t('common.emptyValue') }}</span>
          </template>
          <span v-else class="amst-settings-tasks__empty">{{ t('common.emptyValue') }}</span>
          <!-- /Result -->
        </span>
      </div>
      <span class="amst-settings-tasks__toggle" role="cell">
        <AmSwitch
          :model-value="task.enabled"
          :aria-label="taskLabel(task.hook)"
          @update:model-value="emit('update:enabled', task.hook, $event)"
        />
      </span>
      <span
        v-if="props.errors[`task:${task.hook}`]"
        class="amst-settings-tasks__error regular-12"
        role="cell"
        >{{ props.errors[`task:${task.hook}`] }}</span
      >
    </div>
    <!-- /Rows -->
  </div>
  <!-- /Scheduled Tasks -->
</template>
<script setup lang="ts">
import { DateTime } from 'luxon'
import { useNow } from '@vueuse/core'
import type { ScheduledTask } from '@ameliastay/shared'
import { SETTINGS_TASK_HOOKS } from '@admin/stores/pages/settings/settingsStore'
import { settingsTaskTime } from './settingsTaskTime'

const props = defineProps<{ tasks: ScheduledTask[]; errors: Partial<Record<string, string>> }>()
const emit = defineEmits<{ 'update:enabled': [hook: string, enabled: boolean] }>()
const { t } = useI18n()
const { windowSettings } = storeToRefs(useWindowSettingsStore())
const { getTimezone, convertPhpToLuxonDateFormat, formatDateTime } = utilDateFormatter()
const now = useNow({ interval: 60000 })
const visibleTasks = computed(() =>
  SETTINGS_TASK_HOOKS.flatMap((hook) => {
    const task = props.tasks.find((item) => item.hook === hook)
    return task ? [task] : []
  }),
)
// WP-Cron schedule names from the API, mapped to their label keys.
const SCHEDULE_LABELS: Record<string, string> = {
  daily: 'daily',
  twicedaily: 'twiceDaily',
  hourly: 'hourly',
  ameliastay_five_minutes: 'fiveMinutes',
  ameliastay_thirty_minutes: 'thirtyMinutes',
}
const taskKey = (hook: string) => hook.replace('ameliastay_task_', '')
const taskLabel = (hook: string) => t(`settings.tasks.names.${taskKey(hook)}`)
const taskHelp = (task: ScheduledTask) => {
  const schedule = SCHEDULE_LABELS[task.schedule]
  const help = t(`settings.tasks.help.${taskKey(task.hook)}`)
  return schedule ? `${help} ${t(`settings.tasks.schedules.${schedule}`)}` : help
}
const taskResult = (task: ScheduledTask) => task.last_result ?? task.last_status
const hasFailureDetails = (task: ScheduledTask) =>
  Boolean(task.last_failed_items || task.last_error)
const failedItemsTooltip = (task: ScheduledTask) => {
  const count = task.last_failed_items
  const error = task.last_error || ''
  if (!count) return error
  if (!error) return t('settings.tasks.failedItemsCount', { count }, count)
  return taskResult(task) === 'failed'
    ? error
    : t('settings.tasks.failedItems', { count, error }, count)
}
const lastRun = (value: string | null) =>
  settingsTaskTime(value, {
    now: DateTime.fromJSDate(now.value),
    timezone: getTimezone(),
    locale: windowSettings.value.wordpress.locale,
    timeFormat: windowSettings.value.wordpress.timeFormat,
    convertFormat: convertPhpToLuxonDateFormat,
    formatDateTime,
    t,
  })
</script>
<style scoped lang="scss">
.amst-settings-tasks {
  // Header
  &__header {
    display: none;
    color: var(--theme-main-text--1);
  }
  // Rows
  &__row {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 36px;
    padding: 10px 0;
    border-bottom: 1px solid var(--theme-divider);
  }
  &__row:last-child {
    border-bottom: none;
  }
  &__name {
    min-width: 0;
  }
  &__help {
    padding: 0;
    border: 0;
    border-radius: 50%;
    background: none;
  }
  &__metadata {
    grid-column: 1;
    grid-row: 2;
  }
  &__time,
  &__empty {
    color: var(--theme-main-text--1);
  }
  // The narrow layout shows no result for a task that never ran.
  &__empty {
    display: none;
  }
  &__toggle {
    grid-column: 2;
    grid-row: 1 / span 2;
    align-self: center;
  }
  &__error {
    grid-column: 1 / -1;
    color: var(--map-status-error-symbol-2);
  }
  // Wide Content
  @container (min-width: 440px) {
    &__header,
    &__row {
      display: grid;
      grid-template-columns: minmax(0, 1fr) 110px 96px 36px;
      gap: 12px;
      align-items: center;
    }
    &__header {
      padding-bottom: 8px;
      border-bottom: 1px solid var(--theme-divider);
    }
    &__metadata {
      display: contents;
    }
    &__empty {
      display: inline;
    }
    &__toggle {
      grid-column: 4;
      grid-row: 1;
    }
  }
  // Room for a WordPress date and time on one line, next to the longest task name.
  @container (min-width: 576px) {
    &__header,
    &__row {
      grid-template-columns: minmax(0, 1fr) 200px 96px 36px;
    }
  }
}
</style>
