<template>
  <div
    v-for="(action, index) in props.actions"
    :key="`${index}-${getLabel(action.label)}`"
    class="amst-context-menu-action regular-16"
    :class="{
      divided: isDivided(action.divided),
      hidden: action?.isHidden?.(entityId),
      disabled: action.isDisabled?.(entityId),
    }"
    role="menuitem"
    tabindex="0"
    :aria-disabled="action.isDisabled?.(entityId) || false"
    @click="handleActionClick(action)"
    @keydown.enter.prevent="handleActionClick(action)"
    @keydown.space.prevent="handleActionClick(action)"
  >
    <div
      class="amst-context-menu-action__wrapper am-flex am-justify-content-between am-flex-grow am-gap-8"
      :class="{ danger: isDanger(action.danger) }"
    >
      <div
        class="amst-context-menu-action__wrapper__content am-flex am-align-items-center"
        :class="{ 'has-description': action.isDisabled?.(entityId) && action.disabledReason }"
      >
        <AmIcon
          v-if="action.icon"
          :color="getIconColor(action)"
          :name="getIcon(action.icon)"
          :type="action.iconType"
          :category="action.iconCategory || 'global'"
          size="s"
        />
        <span class="am-flex am-flex-direction-column am-gap-4">
          <span class="amst-context-menu-action__title am-flex am-align-items-center">{{
            getLabel(action.label)
          }}</span>
          <span
            v-if="action.isDisabled?.(entityId) && action.disabledReason"
            class="regular-12 text-secondary"
            >{{ getLabel(action.disabledReason) }}</span
          >
        </span>
      </div>
      <template v-if="action.isSelected">
        <AmIcon
          v-if="action.isSelected()"
          name="check"
          color="var(--map-brand-primary-symbol-0)"
          size="s"
        />
      </template>
      <AmIcon
        v-if="action.showArrow && !action.isSelected"
        name="arrow-right"
        category="arrows"
        type="outline"
        color="var(--map-base-danube-symbol-2)"
        size="s"
      />
    </div>
  </div>
</template>

<script setup lang="ts">
import type { ContextMenuAction } from '@admin/types'

interface Props {
  actions: ContextMenuAction[]
  entityId?: number | null
}

const props = withDefaults(defineProps<Props>(), {
  entityId: null,
})

const contextMenuStore = useContextMenuStore()

const getIconColor = (action: ContextMenuAction) => {
  if (isDanger(action.danger)) {
    return 'var(--map-status-error-symbol-1)'
  }

  if (action.iconColor) {
    return action.iconColor
  }

  return 'var(--map-base-danube-symbol-2)'
}

const getIcon = (icon: ContextMenuAction['icon']) => {
  if (icon instanceof Function) {
    return icon(props.entityId) || ''
  }

  return icon || ''
}

const getLabel = (label: ContextMenuAction['label']) => {
  if (label instanceof Function) {
    return label(props.entityId)
  }

  return label
}

const isDanger = (danger: ContextMenuAction['danger']) => {
  if (danger instanceof Function) {
    return danger(props.entityId)
  }

  return danger
}

const isDivided = (divided: ContextMenuAction['divided']) => {
  if (divided instanceof Function) {
    return divided(props.entityId)
  }

  return divided
}

const handleActionClick = (action: ContextMenuAction) => {
  if (action.isDisabled?.(props.entityId)) return
  action.handler?.(props.entityId)

  contextMenuStore.closeContextMenu()
}
</script>

<style scoped lang="scss">
.amst-context-menu-action {
  // Mobile
  margin: 0 -12px;

  // Tablet & Up
  @include tablet-and-up {
    margin: 0 4px;
  }

  // Divided
  &.divided {
    border-top: 1px solid var(--theme-divider);
    padding-top: 2px;
    margin-top: 2px;
  }

  // Hidden
  &.hidden {
    display: none;
  }

  // Unavailable actions retain their explanation on touch screens.
  &.disabled &__wrapper {
    height: auto;
    min-height: 36px;
    padding-block: 8px;
    color: var(--theme-main-text--1);
    cursor: default;
  }

  // Wrapper
  &__wrapper {
    // Base
    padding: 8px 16px;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin: 0 -4px;
    height: 36px;

    // Tablet & Up
    @include tablet-and-up {
      height: 36px;
      margin: 0;
      padding: 0 8px;
      font-size: 14px;
      line-height: 20px;
      margin: 0 -4px;
    }

    // Hover
    &:hover {
      background-color: var(--theme-hover);
    }

    // Active
    &:active {
      background-color: var(--theme-main-brand-o10);
      color: var(--theme-main-brand-0);
      font-weight: 400;
    }

    // Danger
    &.danger {
      color: var(--map-status-error-symbol-1);

      // Danger Hover
      &:hover {
        background: var(--theme-accent-error-o5);
      }

      // Danger Active
      &:active {
        background: var(--theme-accent-error-o10);
      }
    }

    // Content
    &__content {
      // Mobile
      gap: 8px;

      // Keep the icon beside the title when supporting text wraps below it.
      &.has-description {
        align-items: flex-start;
      }

      // Tablet & Up
      @include tablet-and-up {
        gap: 4px;
      }
    }
  }

  // The title row matches the 24px icon; supporting text starts below that row.
  &__title {
    min-height: 24px;
  }
}
</style>

<style lang="scss">
.amst-context-menu-action {
  // Wrapper
  &__wrapper:not(.danger) {
    // Active
    &:active {
      .am-icon svg {
        fill: var(--theme-main-brand-0);
      }
    }
  }
}
</style>
