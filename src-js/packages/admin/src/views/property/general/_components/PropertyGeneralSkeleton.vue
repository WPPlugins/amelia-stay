<template>
  <!-- Loading -->
  <AmSkeleton animated aria-hidden="true">
    <template #template>
      <div class="amst-property-general-skeleton am-flex am-flex-direction-column am-gap-24">
        <!-- Sections -->
        <div
          v-for="section in sections"
          :key="section.name"
          class="amst-property-general-skeleton__card am-p-16 am-flex am-flex-direction-column am-gap-16"
        >
          <!-- Heading -->
          <div class="am-flex am-flex-direction-column am-gap-2">
            <div class="amst-property-general-skeleton__text medium-16">
              <span>{{ t('property.general.' + section.name) }}</span>
              <AmSkeletonItem />
            </div>
            <div class="amst-property-general-skeleton__text regular-12">
              <span>{{ t('property.general.' + section.name + 'Description') }}</span>
              <AmSkeletonItem />
            </div>
          </div>
          <!-- /Heading -->

          <!-- Logo -->
          <div v-if="section.name === 'identity'" class="am-flex am-align-items-center am-gap-16">
            <AmSkeletonItem class="amst-property-general-skeleton__logo" />
            <div class="am-flex am-flex-direction-column am-gap-8 am-min-width-0">
              <AmSkeletonItem class="amst-property-general-skeleton__upload" />
              <div class="amst-property-general-skeleton__text regular-12">
                <span>{{ t('property.general.logoFormat') }}</span>
                <AmSkeletonItem />
              </div>
            </div>
          </div>
          <!-- /Logo -->

          <!-- Fields -->
          <div class="amst-property-general__grid">
            <AmSkeletonItem
              v-for="field in section.fields"
              :key="field"
              class="amst-property-general-skeleton__field"
              :class="{
                'amst-property-general__name': section.name === 'identity' && field === 1,
                'amst-property-general__full': section.name === 'identity' && field === 4,
                'amst-property-general-skeleton__description':
                  section.name === 'identity' && field === 4,
                'amst-property-general-skeleton__phone': section.name === 'contact' && field === 2,
              }"
            />
          </div>
          <!-- /Fields -->

          <!-- Auto Assignment -->
          <div v-if="section.name === 'stayRules'" class="am-flex am-gap-12">
            <AmSkeletonItem class="amst-property-general-skeleton__switch am-mt-2" />
            <div class="am-min-width-0">
              <div class="amst-property-general-skeleton__text medium-14">
                <span>{{ t('property.general.autoAssign') }}</span>
                <AmSkeletonItem />
              </div>
              <div class="amst-property-general-skeleton__text regular-12">
                <span>{{ t('property.general.autoAssignDescription') }}</span>
                <AmSkeletonItem />
              </div>
            </div>
          </div>
          <!-- /Auto Assignment -->
        </div>
        <!-- /Sections -->
      </div>
    </template>
  </AmSkeleton>
  <!-- /Loading -->
</template>

<script setup lang="ts">
const sections = [
  { name: 'identity', fields: 4 },
  { name: 'address', fields: 6 },
  { name: 'contact', fields: 3 },
  { name: 'localization', fields: 2 },
  { name: 'stayRules', fields: 2 },
] as const

const { t } = useI18n()
</script>

<style scoped lang="scss">
.amst-property-general-skeleton {
  // Cards
  &__card {
    min-width: 0;
    border: 1px solid var(--theme-divider);
    border-radius: 8px;
  }

  // Text keeps the same line wrapping as the translated form copy.
  &__text {
    position: relative;
    width: fit-content;
    max-width: 100%;

    > span {
      visibility: hidden;
    }

    > .am-skeleton-item {
      position: absolute;
      inset: 0;
      width: 100%;
      height: 100%;
    }
  }

  // Logo
  &__logo {
    flex: 0 0 64px;
    width: 64px;
    height: 64px;
    border-radius: 8px;
  }

  &__upload {
    width: 162px;
    max-width: 100%;
    height: 40px;
  }

  // Controls
  &__field {
    height: 40px;
    border-radius: 8px;
  }

  &__description {
    height: 98px;
  }

  &__phone {
    height: 42px;
  }

  &__switch {
    flex: 0 0 36px;
    width: 36px;
    height: 18px;
    border-radius: 12px;
  }
}
</style>
