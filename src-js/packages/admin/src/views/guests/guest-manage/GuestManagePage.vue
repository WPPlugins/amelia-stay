<template>
  <!-- Guest Manage Page -->
  <ManagePageLayout
    :parent-title="t('guests.title')"
    :page-title="managePageTitle"
    :parent-route="{ name: VIEW_GUESTS_PAGE }"
    :on-back="goBack"
    class="amst-guest-manage"
  >
    <!-- Menu -->
    <template v-if="!isMobile" #menu>
      <GuestManagePageMenu />
    </template>
    <!-- /Menu -->

    <!-- Main -->
    <div class="amst-guest-manage__main">
      <!-- Skeleton -->
      <AmSkeleton v-if="isLoadingFetch" class="amst-guest-form">
        <template #template>
          <AmSkeletonItem v-for="item in 14" :key="item" style="height: 40px" />
          <AmSkeletonItem class="amst-guest-form__item-full" style="height: 96px" />
        </template>
      </AmSkeleton>
      <!-- /Skeleton -->

      <!-- Details -->
      <RouterView v-else />
      <!-- /Details -->
    </div>
    <!-- /Main -->

    <!-- Footer -->
    <template #footer>
      <AmButtonAction priority="secondary" @click="goBack">
        {{ t('common.close') }}
      </AmButtonAction>
      <AmButtonAction :loading="isLoadingSave" @click="handleSave">
        {{ t('common.save') }}
      </AmButtonAction>
    </template>
    <!-- /Footer -->
  </ManagePageLayout>
  <!-- /Guest Manage Page -->
</template>

<script setup lang="ts">
import { AmMessage } from 'amelia-booking-ui'

const route = useRoute()
const router = useRouter()
const { t } = useI18n()
const { isMobile } = utilResponsive()

const guestManageStore = useGuestManageStore()
const guestsStore = useGuestStore()
const { isEdit, isLoadingFetch, isLoadingSave } = storeToRefs(guestManageStore)

provide('pageTitle', t('guests.title'))

const routeGuestId = computed(() => {
  const rawId = route.params.id
  const id = Array.isArray(rawId) ? rawId[0] : rawId

  if (!id) {
    return null
  }

  const numericId = Number(id)

  return Number.isInteger(numericId) && numericId > 0 ? numericId : null
})

const managePageTitle = computed(() =>
  routeGuestId.value === null ? t('guests.manage.addTitle') : t('guests.manage.editTitle'),
)

const loadGuestFromRoute = async () => {
  guestManageStore.resetGuest()

  if (routeGuestId.value === null) {
    return
  }

  try {
    await guestManageStore.fetchGuest(routeGuestId.value)
  } catch {
    AmMessage({ message: t('guests.manage.messages.loadFailed'), type: 'error' })
    await router.replace({ name: VIEW_GUESTS_PAGE })
  }
}

const goBack = () => {
  void router.replace({ name: VIEW_GUESTS_PAGE })
}

const handleSave = async () => {
  try {
    const isValid = await guestManageStore.validateAllForms()

    if (!isValid) {
      return
    }

    const wasEdit = isEdit.value
    const guest = await guestManageStore.saveGuest()

    if (guest === null) {
      return
    }

    AmMessage({
      message: wasEdit ? t('guests.manage.messages.updated') : t('guests.manage.messages.created'),
      type: 'success',
    })
    await guestsStore.fetchGuests()
    await router.replace({ name: VIEW_GUESTS_PAGE })
  } catch {
    AmMessage({
      message: guestManageStore.error || t('guests.manage.messages.saveFailed'),
      type: 'error',
    })
  }
}

watch(
  routeGuestId,
  () => {
    void loadGuestFromRoute()
  },
  { immediate: true },
)

onUnmounted(() => {
  guestManageStore.resetGuest()
})
</script>

<style lang="scss">
// Guest Manage
.amst-guest-manage {
  // Main
  &__main {
    // Form
    .amst-guest-form {
      display: flex;
      flex-direction: column;
      gap: 24px;

      // Tablet & Up
      @include tablet-and-up {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        column-gap: 16px;
      }
    }
  }
}
</style>
