<template>
  <div class="amst-vp-layout" :class="{ 'is-with-tabs': !!props.activeTab }">
    <PageHeader />
    <!-- Page notice -->
    <component :is="adminExtension.pageNotice" v-if="adminExtension.pageNotice" />
    <!-- /Page notice -->
    <AmTabs :model-value="displayedTab" @update:model-value="onChangeTab">
      <slot name="tabs" />
      <!-- Not a <main>: WordPress's #wpbody already is the page's main landmark -->
      <div class="amst-vp-layout__main">
        <slot />

        <!-- Footer -->
        <div v-if="$slots.footer" class="amst-vp-layout__footer">
          <slot name="footer" />
        </div>
        <!-- /Footer -->
      </div>
    </AmTabs>
  </div>
</template>

<script setup lang="ts">
import { adminExtension } from '@admin/extension'
const props = withDefaults(defineProps<{ activeTab?: string }>(), { activeTab: '' })
const emit = defineEmits<{ tabChange: [string] }>()
const displayedTab = ref(props.activeTab)

watch(
  () => props.activeTab,
  (tab) => {
    displayedTab.value = tab
  },
)

const onChangeTab = async (tab: string) => {
  // AmTabs changes its internal selection before emitting. Acknowledge that update,
  // then restore the controlled value while an asynchronous route guard is pending.
  displayedTab.value = tab
  emit('tabChange', tab)
  await nextTick()
  displayedTab.value = props.activeTab
}
</script>

<style scoped lang="scss">
// View Page Layout
.amst-vp-layout {
  height: calc(100vh - 46px);
  display: flex;
  flex-direction: column;
  background: var(--theme-ground-level-1-background);

  // Tablet & Up
  @include tablet-and-up {
    display: flex;
    flex-direction: column;
    padding: 24px;
    gap: 24px;
    height: auto;
  }

  // Is With Tabs
  &.is-with-tabs {
    // Main
    .amst-vp-layout__main {
      border-radius: 0;

      // Tablet & Up
      @include tablet-and-up {
        border-radius: 12px;
        @include flipProperty('border-top-left-radius', 'border-top-right-radius', 0);
      }
    }
  }

  // Main
  &__main {
    box-shadow: var(--shadow-sheet);
    background: var(--theme-ground-level-1-foreground);
    border-radius: 12px 12px 0 0;
    flex: 1;
    padding: 16px 16px 24px;
    display: flex;
    flex-direction: column;
    gap: 16px;
    max-width: calc(100% - 32px);

    // Dark
    @include dark {
      box-shadow: none;
    }

    // Tablet & Up
    @include tablet-and-up {
      border-radius: 12px;
      padding: 24px;
      gap: 24px;
      max-width: calc(100% - 48px);
    }
  }

  // Footer
  &__footer {
    display: flex;
    gap: 16px;
    border-top: 1px solid var(--map-base-danube-stroke--2);
    background: var(--theme-ground-level-1-foreground);
    position: sticky;
    bottom: 0;
    z-index: 10;
    padding: 12px 16px;
    margin: 0 -16px -20px;

    // Children
    & > * {
      flex: 1;
    }

    // Tablet & Up
    @include tablet-and-up {
      border-top: 1px solid var(--theme-divider);
      padding: 12px 0;
      margin: auto 0 0;
      margin-bottom: -12px;
      position: sticky;
    }
  }
}
</style>

<style lang="scss">
// View Page Layout
.amst-vp-layout {
  // Main
  &__main {
    // Tab Pane
    .el-tab-pane {
      display: flex;
      flex-direction: column;
      height: 100%;
    }
  }
}
</style>
