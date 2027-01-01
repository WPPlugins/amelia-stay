<template>
  <!-- Accommodation Type Manage Page -->
  <ManagePageLayout
    :parent-title="t('property.tabs.accommodationTypes')"
    :page-title="managePageTitle"
    :parent-route="{ name: VIEW_PROPERTY_ACCOMMODATION_TYPES_PAGE }"
    :on-back="goBack"
    class="amst-accommodation-type-manage"
  >
    <!-- Tabs -->
    <template v-if="isMobile" #tabs>
      <AccommodationTypeManagePageMenu />
    </template>
    <!-- /Tabs -->

    <!-- Menu -->
    <template v-else #menu>
      <AccommodationTypeManagePageMenu />
    </template>
    <!-- /Menu -->

    <!-- Main -->
    <div ref="mainRef" class="amst-accommodation-type-manage__main">
      <!-- No Property -->
      <PageEmptyState
        v-if="!currentProperty"
        :title="t('property.accommodationTypes.empty.noPropertyTitle')"
        :subtitle="t('property.accommodationTypes.empty.noPropertySubtitle')"
      />
      <!-- /No Property -->

      <!-- Skeleton -->
      <AmSkeleton v-else-if="isLoadingFetch" class="amst-accommodation-type-manage-form">
        <template #template>
          <AmSkeletonItem
            v-for="item in 3"
            :key="item"
            class="amst-accommodation-type-manage-form__skeleton-control"
          />
          <AmSkeletonItem
            class="amst-accommodation-type-manage-form__item-full amst-accommodation-type-manage-form__skeleton-control"
          />
          <AmSkeletonItem
            class="amst-accommodation-type-manage-form__item-full amst-accommodation-type-manage-form__skeleton-description"
          />
        </template>
      </AmSkeleton>
      <!-- /Skeleton -->

      <!-- Section -->
      <RouterView v-else />
      <!-- /Section -->
    </div>
    <!-- /Main -->

    <!-- Footer -->
    <template #footer>
      <AmButtonAction priority="secondary" @click="goBack">
        {{ t('common.close') }}
      </AmButtonAction>
      <AmButtonAction :disabled="!currentProperty" :loading="isLoadingSave" @click="handleSave">
        {{ t('common.save') }}
      </AmButtonAction>
    </template>
    <!-- /Footer -->
  </ManagePageLayout>
  <!-- /Accommodation Type Manage Page -->
</template>

<script setup lang="ts">
import { AmMessage } from 'amelia-booking-ui'
import { VIEW_PROPERTY_ACCOMMODATION_TYPES_PAGE } from '@admin/constants/pages'
import { translate } from '@admin/config/i18n'
import { useAccommodationTypeManageStore } from '@admin/stores/pages/property/accommodationTypeManageStore'
import { useAccommodationTypeStore } from '@admin/stores/pages/property/accommodationTypeStore'
import { focusFirstInvalidField } from '@admin/utils/global/utilFocusInvalidField'
import AccommodationTypeManagePageMenu from './_components/AccommodationTypeManagePageMenu.vue'

const INVALID_ROUTE_ID = Symbol('invalid-route-id')
let loadRequestSequence = 0
let isUnmounted = false

provide('pageTitle', translate('property.title'))

const route = useRoute()
const router = useRouter()
const { t } = useI18n()
const { isMobile } = utilResponsive()

const accommodationTypeManageStore = useAccommodationTypeManageStore()
const accommodationTypeStore = useAccommodationTypeStore()
const { currentProperty, invalidTabs, isEdit, isLoadingFetch, isLoadingSave } = storeToRefs(
  accommodationTypeManageStore,
)

const mainRef = ref<HTMLElement | null>(null)

const routeAccommodationTypeId = computed(() => {
  const rawId = route.params.id
  const id = Array.isArray(rawId) ? rawId[0] : rawId

  if (!id) {
    return null
  }

  const numericId = Number(id)

  return Number.isInteger(numericId) && numericId > 0 ? numericId : INVALID_ROUTE_ID
})

const managePageTitle = computed(() =>
  routeAccommodationTypeId.value === null
    ? t('property.accommodationTypes.manage.createTitle')
    : t('property.accommodationTypes.manage.editTitle'),
)

const loadAccommodationTypeFromRoute = async () => {
  loadRequestSequence += 1
  const requestSequence = loadRequestSequence
  const isCurrentRequest = () => requestSequence === loadRequestSequence

  accommodationTypeManageStore.resetAccommodationType()

  if (routeAccommodationTypeId.value === INVALID_ROUTE_ID) {
    AmMessage({
      message: t('property.accommodationTypes.manage.messages.loadFailed'),
      type: 'error',
    })
    await router.replace({ name: VIEW_PROPERTY_ACCOMMODATION_TYPES_PAGE })
    return
  }

  if (routeAccommodationTypeId.value === null || !currentProperty.value) {
    return
  }

  try {
    await accommodationTypeManageStore.fetchAccommodationType(
      routeAccommodationTypeId.value,
      isCurrentRequest,
    )
  } catch {
    if (!isCurrentRequest()) {
      return
    }

    AmMessage({
      message: t('property.accommodationTypes.manage.messages.loadFailed'),
      type: 'error',
    })
    await router.replace({ name: VIEW_PROPERTY_ACCOMMODATION_TYPES_PAGE })
  }
}

watch(
  [routeAccommodationTypeId, () => currentProperty.value?.id],
  () => {
    void loadAccommodationTypeFromRoute()
  },
  { immediate: true },
)

onUnmounted(() => {
  isUnmounted = true
  accommodationTypeManageStore.resetAccommodationType()
})

const goBack = () => {
  void router.replace({ name: VIEW_PROPERTY_ACCOMMODATION_TYPES_PAGE })
}

/** Open the first tab that shows an error and put the cursor in its first invalid field. */
const revealFirstInvalidField = async () => {
  const [firstInvalidTab] = invalidTabs.value

  if (!firstInvalidTab) {
    return
  }

  if (route.name !== firstInvalidTab) {
    await router.replace({ name: firstInvalidTab, params: route.params, query: route.query })
  }

  await nextTick()
  focusFirstInvalidField(mainRef.value)
}

const handleSave = async () => {
  if (!accommodationTypeManageStore.validateAllForms()) {
    AmMessage({ message: t('common.validationFailed'), type: 'error' })
    await revealFirstInvalidField()
    return
  }

  const wasEdit = isEdit.value
  // Every route change reloads the form, even back to the same record. A save that outlived its
  // form, or the page, must not reveal fields or navigate.
  const saveLoadSequence = loadRequestSequence
  const hasLeftForm = () => isUnmounted || loadRequestSequence !== saveLoadSequence
  let accommodationType: Awaited<
    ReturnType<typeof accommodationTypeManageStore.saveAccommodationType>
  > = null

  try {
    accommodationType = await accommodationTypeManageStore.saveAccommodationType()
  } catch {
    AmMessage({
      message: t('property.accommodationTypes.manage.messages.saveFailed'),
      type: 'error',
    })

    // A rejected field may sit on another tab.
    if (!hasLeftForm()) {
      await revealFirstInvalidField()
    }
    return
  }

  if (accommodationType === null) {
    return
  }

  if (wasEdit || hasLeftForm())
    AmMessage({
      message: wasEdit
        ? t('property.accommodationTypes.manage.messages.updated')
        : t('property.accommodationTypes.manage.messages.created'),
      type: 'success',
    })

  await accommodationTypeStore.fetchAccommodationTypes()

  if (!hasLeftForm()) {
    if (!wasEdit) accommodationTypeStore.createdWithoutPrice = accommodationType
    await router.replace({ name: VIEW_PROPERTY_ACCOMMODATION_TYPES_PAGE })
  }
}
</script>

<style lang="scss">
// Accommodation Type Manage
.amst-accommodation-type-manage {
  // Main
  &__main {
    // Form
    .amst-accommodation-type-manage-form {
      display: flex;
      flex-direction: column;
      gap: 24px;

      // Tablet & Up
      @include tablet-and-up {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        column-gap: 16px;
      }

      // Full Width Item
      &__item-full {
        // Tablet & Up
        @include tablet-and-up {
          grid-column: 1 / -1;
        }
      }

      // Skeleton Control
      &__skeleton-control {
        height: 40px;
      }

      // Skeleton Description
      &__skeleton-description {
        height: 96px;
      }
    }
  }
}
</style>
