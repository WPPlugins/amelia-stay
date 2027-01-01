<template>
  <!-- Settings Loading Shape -->
  <AmSkeleton animated aria-hidden="true">
    <template #template>
      <div class="amst-settings-skeleton am-flex am-flex-direction-column am-gap-24">
        <!-- General -->
        <template v-if="section === 'general'">
          <div
            class="amst-settings-skeleton__card am-flex am-flex-direction-column am-gap-16 am-p-16"
          >
            <div class="am-flex am-flex-direction-column">
              <AmSkeletonItem class="amst-settings-skeleton__title" />
              <AmSkeletonItem class="amst-settings-skeleton__text" />
              <AmSkeletonItem class="amst-settings-skeleton__text amst-settings-skeleton__narrow" />
            </div>
            <div v-for="row in 2" :key="row" class="amst-settings-skeleton__row">
              <AmSkeletonItem class="amst-settings-skeleton__control" />
              <AmSkeletonItem class="amst-settings-skeleton__control" />
            </div>
            <AmSkeletonItem class="amst-settings-skeleton__info" />
          </div>
          <div
            class="amst-settings-skeleton__card am-flex am-flex-direction-column am-gap-16 am-p-16"
          >
            <div class="am-flex am-flex-direction-column">
              <AmSkeletonItem class="amst-settings-skeleton__title" />
              <AmSkeletonItem class="amst-settings-skeleton__text" />
              <AmSkeletonItem class="amst-settings-skeleton__text amst-settings-skeleton__narrow" />
            </div>
            <AmSkeletonItem class="amst-settings-skeleton__control" />
          </div>
          <AmSkeletonItem class="amst-settings-skeleton__note" />
        </template>
        <!-- /General -->

        <!-- Notifications -->
        <template v-else-if="section === 'notifications'">
          <div
            class="amst-settings-skeleton__card am-flex am-flex-direction-column am-gap-16 am-p-16"
          >
            <div class="am-flex am-flex-direction-column">
              <AmSkeletonItem class="amst-settings-skeleton__title" />
              <AmSkeletonItem class="amst-settings-skeleton__text" />
              <AmSkeletonItem class="amst-settings-skeleton__text" />
            </div>
            <div class="amst-settings-skeleton__row">
              <AmSkeletonItem class="amst-settings-skeleton__control" />
              <AmSkeletonItem class="amst-settings-skeleton__control" />
            </div>
            <div
              class="amst-settings-skeleton__preview am-flex am-flex-direction-column am-gap-8 am-p-16"
            >
              <AmSkeletonItem class="amst-settings-skeleton__label" />
              <AmSkeletonItem v-for="line in 2" :key="line" class="amst-settings-skeleton__line" />
              <AmSkeletonItem class="amst-settings-skeleton__line amst-settings-skeleton__narrow" />
            </div>
          </div>
          <div
            class="amst-settings-skeleton__card am-flex am-flex-direction-column am-gap-16 am-p-16"
          >
            <AmSkeletonItem class="amst-settings-skeleton__title" />
            <div class="am-flex am-gap-12">
              <AmSkeletonItem class="amst-settings-skeleton__switch" />
              <div class="amst-settings-skeleton__switch-text am-flex am-flex-direction-column">
                <AmSkeletonItem class="amst-settings-skeleton__line" />
                <AmSkeletonItem
                  v-for="line in 3"
                  :key="line"
                  class="amst-settings-skeleton__text"
                  :class="{ 'amst-settings-skeleton__narrow': line > 2 }"
                />
              </div>
            </div>
            <div class="amst-settings-skeleton__row">
              <AmSkeletonItem class="amst-settings-skeleton__control" />
            </div>
          </div>
          <div
            class="amst-settings-skeleton__card am-flex am-flex-direction-column am-gap-16 am-p-16"
          >
            <div class="am-flex am-flex-direction-column">
              <AmSkeletonItem class="amst-settings-skeleton__title" />
              <AmSkeletonItem class="amst-settings-skeleton__text" />
            </div>
            <div class="amst-settings-skeleton__row">
              <AmSkeletonItem class="amst-settings-skeleton__control" />
            </div>
            <AmSkeletonItem
              class="amst-settings-skeleton__info amst-settings-skeleton__info--long"
            />
          </div>
        </template>
        <!-- /Notifications -->

        <!-- Payments -->
        <template v-else-if="section === 'payments'">
          <div
            v-for="gateway in 3"
            :key="gateway"
            class="amst-settings-skeleton__card am-flex am-align-items-center am-gap-12 am-p-16"
          >
            <AmSkeletonItem v-if="gateway < 3" class="amst-settings-skeleton__logo" />
            <div class="amst-settings-skeleton__switch-text am-flex am-flex-direction-column">
              <AmSkeletonItem class="amst-settings-skeleton__title" />
              <AmSkeletonItem class="amst-settings-skeleton__text" />
              <AmSkeletonItem class="amst-settings-skeleton__text amst-settings-skeleton__narrow" />
            </div>
            <AmSkeletonItem class="amst-settings-skeleton__switch" />
          </div>
          <AmSkeletonItem class="amst-settings-skeleton__note" />
        </template>
        <!-- /Payments -->

        <!-- Added section -->
        <component :is="addedSkeleton" v-else-if="addedSkeleton" />
        <!-- /Added section -->

        <!-- Advanced -->
        <template v-else>
          <div
            class="amst-settings-skeleton__card am-flex am-flex-direction-column am-gap-16 am-p-16"
          >
            <AmSkeletonItem class="amst-settings-skeleton__title" />
            <div v-for="sentence in 2" :key="sentence" class="amst-settings-skeleton__sentence">
              <AmSkeletonItem class="amst-settings-skeleton__sentence-start" />
              <AmSkeletonItem class="amst-settings-skeleton__number" />
              <AmSkeletonItem class="amst-settings-skeleton__sentence-end" />
            </div>
          </div>
          <div
            class="amst-settings-skeleton__card am-flex am-flex-direction-column am-gap-16 am-p-16"
          >
            <div class="am-flex am-flex-direction-column">
              <AmSkeletonItem class="amst-settings-skeleton__title" />
              <AmSkeletonItem class="amst-settings-skeleton__text" />
              <AmSkeletonItem class="amst-settings-skeleton__text amst-settings-skeleton__narrow" />
            </div>
            <!-- Tasks -->
            <div>
              <div class="amst-settings-skeleton__tasks-header">
                <AmSkeletonItem
                  v-for="column in 4"
                  :key="column"
                  class="amst-settings-skeleton__column"
                />
              </div>
              <div
                v-for="task in TASK_ROWS"
                :key="task"
                class="amst-settings-skeleton__task am-gap-4"
              >
                <AmSkeletonItem class="amst-settings-skeleton__task-name" />
                <div
                  class="amst-settings-skeleton__task-metadata am-flex am-align-items-center am-gap-8"
                >
                  <AmSkeletonItem class="amst-settings-skeleton__task-time" />
                  <AmSkeletonItem class="amst-settings-skeleton__badge" />
                </div>
                <AmSkeletonItem
                  class="amst-settings-skeleton__switch amst-settings-skeleton__task-toggle"
                />
              </div>
            </div>
            <!-- /Tasks -->
          </div>
          <div
            class="amst-settings-skeleton__card am-flex am-flex-direction-column am-gap-16 am-p-16"
          >
            <AmSkeletonItem class="amst-settings-skeleton__title" />
            <div class="am-flex am-gap-12">
              <AmSkeletonItem class="amst-settings-skeleton__switch" />
              <div class="amst-settings-skeleton__switch-text am-flex am-flex-direction-column">
                <AmSkeletonItem class="amst-settings-skeleton__line" />
                <AmSkeletonItem
                  v-for="line in 8"
                  :key="line"
                  class="amst-settings-skeleton__text"
                  :class="{ 'amst-settings-skeleton__narrow': line > 4 }"
                />
              </div>
            </div>
          </div>
        </template>
        <!-- /Advanced -->
      </div>
    </template>
  </AmSkeleton>
  <!-- /Settings Loading Shape -->
</template>

<script setup lang="ts">
import { adminExtension } from '@admin/extension'
import type { SettingsSectionKey } from '../settingsSections'

const props = defineProps<{ section: SettingsSectionKey }>()
const addedSkeleton = computed(
  () =>
    adminExtension.settingsSections.find((added) => added.key === props.section)?.skeleton ?? null,
)
// SettingsTasksTable shows six tasks.
const TASK_ROWS = 6
</script>

<style scoped lang="scss">
// Sizes follow SettingsCard, the three sections and SettingsTasksTable.
.amst-settings-skeleton {
  container-type: inline-size;

  // Cards
  &__card {
    min-width: 0;
    border: 1px solid var(--theme-divider);
    border-radius: 8px;
  }
  &__title {
    width: 160px;
    max-width: 100%;
    height: 22px;
  }
  &__text {
    width: 80%;
    height: 12px;
    margin: 2px 0;
  }
  &__title + &__text {
    margin-top: 4px;
  }

  // Gateway logos
  &__logo {
    flex: 0 0 24px;
    height: 24px;
  }

  // Fields
  &__row {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: 16px 12px;
  }
  &__control {
    height: 40px;
    border-radius: 8px;
  }
  &__info {
    height: 28px;
    border-radius: 8px;
  }
  &__info--long {
    height: 44px;
  }
  &__note {
    height: 86px;
    border-radius: 8px;
  }

  // Header preview
  &__preview {
    border-radius: 12px;
    background: var(--map-base-danube-fill--4);
  }
  &__label {
    width: 96px;
    height: 16px;
  }
  &__line {
    width: 60%;
    height: 16px;
    margin: 2px 0;
  }
  // The wrapped line belongs to the row above it, so it skips the row gap.
  &__preview > &__narrow {
    margin-top: -6px;
  }

  // Switches
  &__switch {
    flex: 0 0 36px;
    width: 36px;
    height: 20px;
    margin: 2px 0;
    border-radius: 10px;
  }
  &__switch-text {
    flex: 1;
    min-width: 0;
  }
  &__switch-text > &__line,
  &__switch-text > &__text {
    margin: 4px 0;
  }

  // Retention sentences
  &__sentence {
    display: grid;
    grid-template-columns: 132px minmax(0, 1fr);
    gap: 8px;
    align-items: center;
  }
  &__sentence-start {
    grid-column: 1 / -1;
    width: 144px;
    max-width: 100%;
    height: 12px;
    margin: 4px 0;
  }
  &__number {
    height: 40px;
    border-radius: 8px;
  }
  &__sentence-end {
    width: 64px;
    height: 12px;
  }

  // Scheduled tasks
  &__tasks-header {
    display: none;
  }
  &__column {
    width: 48px;
    max-width: 100%;
    height: 12px;
    margin: 2px 0;
  }
  &__task {
    display: grid;
    grid-template-columns: minmax(0, 1fr) 36px;
    padding: 10px 0;
    border-bottom: 1px solid var(--theme-divider);
  }
  &__task:last-child {
    padding-bottom: 0;
    border-bottom: none;
  }
  &__task-name {
    width: 160px;
    max-width: 100%;
    height: 16px;
    margin: 2px 0;
  }
  &__task-metadata {
    grid-column: 1;
    grid-row: 2;
  }
  &__task-time {
    width: 88px;
    height: 16px;
    margin: 2px 0;
  }
  &__badge {
    width: 74px;
    height: 20px;
    border-radius: 10px;
  }
  &__task-toggle {
    grid-column: 2;
    grid-row: 1 / span 2;
    align-self: center;
  }

  // Wide Content
  @container (min-width: 440px) {
    // Lines that only exist where the text wraps.
    &__narrow {
      display: none;
    }
    &__row {
      grid-template-columns: repeat(2, minmax(0, 1fr));
    }
    &__info--long {
      height: 28px;
    }
    &__note {
      height: 66px;
    }
    &__sentence {
      grid-template-columns: 144px 132px minmax(0, 1fr);
    }
    &__sentence-start {
      grid-column: auto;
      margin: 0;
    }
    &__tasks-header,
    &__task {
      display: grid;
      grid-template-columns: minmax(0, 1fr) 110px 96px 36px;
      gap: 12px;
      align-items: center;
    }
    &__tasks-header {
      padding-bottom: 8px;
      border-bottom: 1px solid var(--theme-divider);
    }
    &__task-metadata {
      display: contents;
    }
    &__task-toggle {
      grid-column: 4;
      grid-row: 1;
    }
  }
  @container (min-width: 576px) {
    &__tasks-header,
    &__task {
      grid-template-columns: minmax(0, 1fr) 200px 96px 36px;
    }
  }
}
</style>
