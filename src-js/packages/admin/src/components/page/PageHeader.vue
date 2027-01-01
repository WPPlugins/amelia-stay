<template>
  <header class="amst-header">
    <!-- Brand -->
    <div class="amst-header__logo am-flex am-align-items-center am-justify-content-center">
      <img :src="ameliaStayLogo" alt="" />
    </div>
    <!-- /Brand -->
    <div v-if="pageTitle" class="amst-header__title">
      <!-- The page's heading: one of the two is shown, the other is display: none -->
      <h1 class="amst-header__title--mobile medium-20 am-m-0">{{ pageTitle }}</h1>
      <h1 class="amst-header__title--tablet-and-up am-flex am-align-items-center medium-24 am-m-0">
        <span>{{ pageTitle }}</span>
      </h1>
    </div>
    <div class="amst-header__actions">
      <div class="amst-header__actions--mobile">
        <AmButtonAction
          priority="secondary"
          type="ghost"
          size="l"
          v-if="canManageSettings"
          icon-start="settings"
          @click="openSettings"
        />
        <AmButtonAction
          ref="contextHeaderMenuButtonRef"
          priority="secondary"
          type="ghost"
          size="l"
          icon-start="dots"
          @click="showActionsAndTools"
        />
      </div>
      <div class="amst-header__actions--tablet-and-up">
        <div class="amst-header__actions--tablet-and-up__left">
          <AmThemeSwitch v-model="theme" />
        </div>
        <!-- Documentation -->
        <div class="amst-header__actions--tablet-and-up__center">
          <AmTooltip :content="t('common.documentation')" placement="bottom">
            <AmButtonExpanding
              size="xs"
              icon-start="notes-tips"
              :aria-label="t('common.documentation')"
              @click="openDocumentation"
            />
          </AmTooltip>
        </div>
        <!-- /Documentation -->
        <div class="amst-header__actions--tablet-and-up__right">
          <AmTooltip :content="t('common.support')" placement="bottom">
            <AmButtonAction
              priority="secondary"
              type="border"
              size="xs"
              icon-start="chat-round-dots"
              icon-start-type="fill"
              @click="openSupport"
            />
          </AmTooltip>
          <AmTooltip :content="t('common.settings')" placement="bottom">
            <AmButtonAction
              priority="secondary"
              type="border"
              size="xs"
              v-if="canManageSettings"
              icon-start="settings"
              icon-start-type="fill"
              @click="openSettings"
            />
          </AmTooltip>
        </div>
      </div>
    </div>
  </header>
</template>

<script setup lang="ts">
import { PAGE_HEADER_ACTIONS_KEY } from '@admin/constants'
import { adminExtension } from '@admin/extension'
import type { ContextMenuAction } from '@admin/types'
import type { ComputedRef, Ref } from 'vue'
import ameliaStayLogo from '../../../../../public/img/amelia-logo-header.svg?url'

const { t } = useI18n()
const { canManageSettings } = useSettingsAccess()
const { redirectToWordPressAdminPage } = utilRedirect()

const { openContextMenu } = useContextMenuStore()

const injectedPageTitle = inject<string | Ref<string> | ComputedRef<string>>('pageTitle', '')
const pageTitle = computed(() => unref(injectedPageTitle))
const pageHeaderActions = inject(PAGE_HEADER_ACTIONS_KEY, [])

const { theme } = storeToRefs(useThemeStore())
const { initTheme } = useThemeStore()

const contextHeaderMenuButtonRef = ref()

const defaultActions: ContextMenuAction[] = [
  {
    label: t('common.lightTheme'),
    icon: 'sun',
    handler: () => {
      theme.value = 'light'
    },
    isSelected: () => theme.value === 'light',
  },
  {
    label: t('common.darkTheme'),
    icon: 'moon',
    handler: () => {
      theme.value = 'dark'
    },
    isSelected: () => theme.value === 'dark',
  },
  {
    label: t('common.documentation'),
    icon: 'notes-tips',
    divided: true,
    handler: () => openDocumentation(),
  },
  {
    label: t('common.support'),
    icon: 'chat-round-dots',
    divided: true,
    handler: () => openSupport(),
  },
]

const actions = computed<ContextMenuAction[]>(() => [
  ...pageHeaderActions,
  ...defaultActions.map((action, index) => ({
    ...action,
    divided: action.divided || (index === 0 && pageHeaderActions.length > 0),
  })),
])

onBeforeMount(() => {
  initTheme()
})

const showActionsAndTools = () => {
  openContextMenu({
    actions: actions.value,
    contextMenuButtonRef: contextHeaderMenuButtonRef,
  })
}

const openSupport = () => {
  window.open(adminExtension.supportUrl ?? WORDPRESS_SUPPORT_URL, '_blank', 'noopener,noreferrer')
}

const openDocumentation = () => {
  window.open(DOCUMENTATION_URL, '_blank', 'noopener,noreferrer')
}

const openSettings = () => {
  redirectToWordPressAdminPage(WP_AMELIA_STAY_SETTINGS_PAGE)
}
</script>

<style scoped lang="scss">
// Header
.amst-header {
  display: flex;
  gap: 4px;
  align-items: center;
  justify-content: space-between;
  padding: 8px 4px;

  // Tablet & Up
  @include tablet-and-up {
    flex-wrap: wrap;
    gap: 8px;
    padding: 0;
  }

  // Logo
  &__logo {
    width: 48px;
    height: 48px;
    flex-shrink: 0;

    // Tablet & Up
    @include tablet-and-up {
      width: 32px;
      height: 32px;
    }
  }

  // Title
  &__title {
    flex: 1;

    // Mobile
    &--mobile {
      display: flex;

      // Tablet & Up
      @include tablet-and-up {
        display: none;
      }
    }

    // Tablet & Up
    &--tablet-and-up {
      position: relative;
      display: none;
      padding-left: 12px;

      // Before
      &::before {
        position: absolute;
        top: 8px;
        bottom: 8px;
        left: 0;
        width: 1px;
        content: '';
        background-color: var(--theme-divider);
        border-radius: 8px;
      }

      // Tablet & Up
      @include tablet-and-up {
        display: flex;
      }
    }
  }

  // Actions
  &__actions {
    // Mobile
    &--mobile {
      display: flex;
      gap: 4px;

      // Tablet & Up
      @include tablet-and-up {
        display: none;
      }
    }

    // Tablet & Up
    &--tablet-and-up {
      display: none;

      // Tablet & Up
      @include tablet-and-up {
        display: flex;
        gap: 8px;
      }

      // Left
      &__left {
        position: relative;
        display: flex;
        gap: 8px;
      }

      // Center & Right
      &__center,
      &__right {
        position: relative;
        display: flex;
        gap: 8px;
        padding-left: 8px;

        // Before
        &::before {
          position: absolute;
          top: 8px;
          bottom: 8px;
          left: 0;
          width: 1px;
          content: '';
          background-color: var(--theme-divider);
          border-radius: 8px;
        }
      }
    }
  }
}
</style>
