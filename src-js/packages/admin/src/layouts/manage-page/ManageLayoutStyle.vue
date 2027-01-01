<template>
  <div v-bind="{ ...$attrs }">
    <slot />
  </div>
</template>

<style lang="scss">
// Layout
.amst-mp-layout {
  min-height: calc(100vh - 46px);
  display: flex;
  flex-direction: column;
  background: var(--theme-ground-level-1-background);

  // Mobile Header & Tabs
  @include mobile-only {
    &__top-bar,
    > .am-menu-wrapper {
      flex-shrink: 0;
    }
  }

  // Tablet & Up
  @include tablet-and-up {
    display: flex;
    flex-direction: column;
    padding: 24px;
    gap: 24px;
    height: auto;
    min-height: 0;
  }

  // Header
  &__header {
    display: none;

    // Tablet & Up
    @include tablet-and-up {
      display: block;
    }
  }

  // Top Bar
  &__top-bar {
    display: flex;
    padding: 8px 4px;
    gap: 4px;
    background: var(--theme-ground-level-1-foreground);
    align-items: center;

    span {
      flex: 1;
      min-width: 0;
    }

    // Tablet & Up
    @include tablet-and-up {
      display: none;
    }
  }

  // Main
  &__main {
    background: var(--theme-ground-level-1-foreground);
    flex: 1;
    padding: 0 16px 20px;
    display: flex;
    flex-direction: column;
    gap: 16px;

    // Tablet & Up
    @include tablet-and-up {
      box-shadow: var(--shadow-sheet);
      border-radius: 12px;
      padding: 24px;
      gap: 24px;

      // Dark
      @include dark {
        box-shadow: none;
      }
    }

    // Breadcrumb
    &__breadcrumb {
      display: none;
      padding-bottom: 8px;
      border-bottom: 1px solid var(--theme-divider);

      // Tablet & Up
      @include tablet-and-up {
        display: flex;
        justify-content: space-between;
      }
    }

    // Container
    &__container {
      display: flex;
      flex: 1;

      // Mobile Only
      @include mobile-only {
        flex-direction: column;
      }

      // Tablet & Up
      @include tablet-and-up {
        gap: 24px;
      }

      // Desktop Large
      @include desktop-large {
        gap: 40px;
      }

      // Aside
      &__aside {
        flex: none;
        flex-direction: column;

        // Tablet & Up
        @include tablet-and-up {
          display: flex;
          gap: 4px;
          @include flipProperty('padding-right', 'padding-left', 24px);
          @include flipProperty('border-right', 'border-left', 1px solid var(--theme-divider));
        }

        // Desktop Large
        @include desktop-large {
          gap: 32px;
          width: 344px;
          @include flipProperty('padding-right', 'padding-left', 40px);
        }

        // Tips Tablet
        &__tips-tablet {
          display: none;
          width: 48px;
          height: 48px;
          padding: 12px;
          box-sizing: border-box;

          // Tablet & Up
          @include tablet-and-up {
            display: flex;
          }

          // Desktop Large
          @include desktop-large {
            display: none;
          }
        }

        // Tips Desktop
        &__tips-desktop {
          display: none;

          // Desktop Large
          @include desktop-large {
            display: block;
          }
        }
      }

      // Content
      &__content {
        width: 100%;
        display: flex;
        flex-direction: column;
        gap: 24px;
        padding: 0;
        justify-content: space-between;
        height: 100%;
        padding-top: 16px;

        // Mobile
        @include mobile-only {
          flex: 1;
          height: auto;
        }

        // Tablet & Up
        @include tablet-and-up {
          padding-top: 0;
          height: auto;
        }

        // With Menu
        &-with-menu {
          max-width: 100%;

          // Tablet & Up
          @include tablet-and-up {
            max-width: calc(100% - 97px);
          }

          // Desktop Large
          @include desktop-large {
            max-width: calc(100% - 425px);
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

          // Scrollable
          &.is-scrollable {
            box-shadow:
              0 -10px 10px -5px rgba(18, 26, 38, 0.05),
              0 -4px 3px -2px rgba(18, 26, 38, 0.03);

            // Dark
            @include dark {
              box-shadow:
                0 -10px 10px -5px #121a26,
                0 -4px 10px -2px rgba(18, 26, 38, 0.7);
            }
          }

          // Children - Mobile
          & > * {
            flex: 1;
          }

          // Tablet & Up
          @include tablet-and-up {
            border-top: 1px solid var(--theme-divider);
            padding: 12px 0;
            margin: auto 0 -12px;
            position: sticky;
            justify-content: flex-end;

            // Children - Tablet & Up
            & > * {
              flex: none;
            }
          }
        }
      }
    }
  }
}
</style>

<style lang="scss">
// Manage Page Layout Tips Popover
.amst-tips-tablet-popover {
  padding: 0;

  // Popper
  &.am-popover-popper.el-popper {
    background: var(--theme-ground-level-2-foreground);
  }
}
</style>
