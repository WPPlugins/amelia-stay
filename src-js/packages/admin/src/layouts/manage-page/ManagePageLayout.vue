<template>
  <!-- Manage Page Layout -->
  <ManageLayoutStyle v-bind="{ ...$attrs }">
    <div ref="layoutRef" class="amst-mp-layout">
      <!-- Header - Tablet & Up -->
      <div class="amst-mp-layout__header">
        <PageHeader />
      </div>
      <!-- /Header - Tablet & Up -->

      <!-- Top Bar - Mobile -->
      <div class="amst-mp-layout__top-bar">
        <AmButtonAction
          type="ghost"
          priority="secondary"
          size="l"
          icon-start="arrow-tail-left"
          icon-start-category="arrows"
          icon-start-type="line"
          :aria-label="t('common.backToPreviousPage')"
          :title="t('common.backToPreviousPage')"
          @click="backToPreviousPage"
        />
        <span class="medium-20 am-text-cut">{{ props.pageTitle }}</span>
        <slot name="topBarButton" />
      </div>
      <!-- /Top Bar - Mobile -->
      <!-- Page notice -->
      <component :is="adminExtension.pageNotice" v-if="adminExtension.pageNotice" />
      <!-- /Page notice -->

      <!-- Tabs - Mobile -->
      <slot name="tabs" />
      <!-- /Tabs - Mobile -->

      <!-- Main -->
      <main class="amst-mp-layout__main">
        <!-- Breadcrumb -->
        <div v-if="!props.hideBreadcrumb" class="amst-mp-layout__main__breadcrumb">
          <AmBreadcrumb>
            <AmBreadcrumbItem :to="props.parentRoute || '/'">
              <RouterLink :to="props.parentRoute || '/'">
                {{ props.parentTitle }}
              </RouterLink>
            </AmBreadcrumbItem>
            <AmBreadcrumbItem>{{ props.pageTitle }}</AmBreadcrumbItem>
          </AmBreadcrumb>
          <AmButtonAction
            v-if="!props.hideClose"
            icon-start="close"
            priority="secondary"
            type="ghost"
            :aria-label="t('common.close')"
            :title="t('common.close')"
            @click="backToPreviousPage"
          />
        </div>
        <!-- /Breadcrumb -->

        <!-- Container -->
        <div class="amst-mp-layout__main__container">
          <!-- Aside -->
          <div v-if="$slots.menu" class="amst-mp-layout__main__container__aside">
            <slot name="menu" />
          </div>
          <!-- /Aside -->

          <!-- Content -->
          <div
            class="amst-mp-layout__main__container__content"
            :class="{ 'amst-mp-layout__main__container__content-with-menu': $slots.menu }"
          >
            <!-- Content Slot -->
            <slot />
            <!-- /Content Slot -->

            <!-- Footer -->
            <div
              v-if="$slots.footer"
              class="amst-mp-layout__main__container__content__footer"
              :class="{ 'is-scrollable': isLayoutScrollable }"
            >
              <slot name="footer" />
            </div>
            <!-- /Footer -->
          </div>
          <!-- /Content -->
        </div>
        <!-- /Container -->
      </main>
      <!-- /Main -->
    </div>
  </ManageLayoutStyle>
  <!-- /Manage Page Layout -->
</template>

<script setup lang="ts">
import { adminExtension } from '@admin/extension'
import { useElementSize, useWindowSize } from '@vueuse/core'
import type { RouteLocationRaw } from 'vue-router'

const router = useRouter()
const { t } = useI18n()

const props = defineProps<{
  parentTitle: string
  pageTitle: string
  parentRoute?: RouteLocationRaw
  onBack?: (() => void) | null
  hideBreadcrumb?: boolean
  hideClose?: boolean
}>()

const layoutRef = ref<HTMLElement | null>(null)
const { height: componentHeight } = useElementSize(layoutRef)
const { height: windowHeight } = useWindowSize()

const isLayoutScrollable = computed(() => componentHeight.value > windowHeight.value)

const backToPreviousPage = () => {
  if (props.onBack) {
    props.onBack()

    return
  }

  router.back()
}
</script>
