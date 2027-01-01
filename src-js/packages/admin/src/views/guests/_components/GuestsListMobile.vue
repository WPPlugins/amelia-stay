<template>
  <div class="amst-guests-list-mobile am-flex am-flex-direction-column am-align-items-start">
    <AmSkeleton v-if="isLoading">
      <template #template>
        <div v-for="item in 10" :key="item" class="amst-guests-list-mobile__item am-py-12 am-px-16">
          <AmSkeletonItem style="height: 88px" />
        </div>
      </template>
    </AmSkeleton>
    <template v-else>
      <div
        v-for="guest in guestRows"
        :key="guest.id"
        class="amst-guests-list-mobile__item am-flex am-align-items-start am-py-12 am-px-16 am-gap-8"
        role="button"
        tabindex="0"
        @click="handleRowClick(guest)"
        @keydown.enter="handleRowKeyEvent($event, guest)"
        @keydown.space="handleRowKeyEvent($event, guest)"
      >
        <!-- Guest Info -->
        <div
          class="amst-guests-list-mobile__item__info am-flex am-flex-direction-column am-align-items-start am-gap-4"
        >
          <!-- Guest Basic Info -->
          <div class="amst-guests-list-mobile__item__info__basic am-flex am-align-items-center">
            <span class="regular-14 am-text-cut">
              {{ getFullName(guest.first_name, guest.last_name) }}
            </span>
          </div>
          <!-- /Guest Basic Info -->

          <!-- Guest Email -->
          <a
            v-if="guest.email"
            class="regular-12 text-link am-text-cut"
            :href="`mailto:${guest.email}`"
            @click.stop
          >
            {{ guest.email }}
          </a>
          <span v-else class="regular-12 text-secondary">{{ t('common.emptyValue') }}</span>
          <!-- /Guest Email -->

          <!-- Guest Country -->
          <div
            class="amst-guests-list-mobile__item__info__country am-flex am-align-items-center am-gap-6"
          >
            <AmIcon
              v-if="guest.countryFlagIcon"
              category="flags"
              :name="guest.countryFlagIcon"
              size="s"
            />
            <AmIcon v-else category="global" name="flag" size="s" />
            <span class="regular-12 text-secondary">{{ guest.countryLabel }}</span>
          </div>
          <!-- /Guest Country -->

          <!-- Guest Stay Details -->
          <div class="amst-guests-list-mobile__item__info__meta am-flex am-align-items-center">
            <span class="regular-12 text-secondary">
              {{ t('guests.mobile.stays', { count: guest.stats?.total_stays ?? 0 }) }} ·
              {{ formatDate(guest.stats?.last_stay_date) }}
            </span>
          </div>
          <!-- /Guest Stay Details -->
        </div>
        <!-- /Guest Info -->

        <!-- Action -->
        <div
          class="amst-guests-list-mobile__item__action am-flex am-align-items-start am-justify-content-end am-pt-2"
        >
          <AmButtonAction
            v-if="props.actions.length"
            :ref="(el: unknown) => setContextMenuButtonRef(guest.id, el)"
            priority="secondary"
            type="ghost"
            size="xs"
            icon-start="dots"
            @click.stop="openGuestContextMenu(guest)"
          />
        </div>
        <!-- /Action -->
      </div>
    </template>
  </div>
</template>

<script setup lang="ts">
import type { Guest } from '@ameliastay/shared'
import type { ContextMenuAction } from '@admin/types'

type GuestListMobileRow = Guest & {
  countryFlagIcon: string | null
  countryLabel: string
}

interface Props {
  actions: ContextMenuAction[]
}

const props = defineProps<Props>()

const emit = defineEmits<{
  rowClick: [guest: Guest]
}>()

const { getCountryFlagIcon, getCountryLabel } = utilCountry()
const { formatDate } = utilDateFormatter()
const { getFullName } = utilName()
const { t } = useI18n()

const guestsStore = useGuestStore()
const { guests, isLoading } = storeToRefs(guestsStore)
const { openContextMenu } = useContextMenuStore()

const contextMenuActionsButtonRef: Record<number, Ref<unknown | null> | undefined> = {}

const guestRows = computed<GuestListMobileRow[]>(() =>
  guests.value.map((guest) => ({
    ...guest,
    countryFlagIcon: getCountryFlagIcon(guest.nationality_code),
    countryLabel: getCountryLabel(guest.nationality_code),
  })),
)

const getContextMenuButtonRef = (guestId: number): Ref<unknown | null> => {
  if (!contextMenuActionsButtonRef[guestId]) {
    contextMenuActionsButtonRef[guestId] = ref(null)
  }

  return contextMenuActionsButtonRef[guestId] as Ref<unknown | null>
}

const setContextMenuButtonRef = (guestId: number, value: unknown) => {
  getContextMenuButtonRef(guestId).value = value
}

const openGuestContextMenu = (guest: GuestListMobileRow) => {
  if (!props.actions.length) {
    return
  }

  openContextMenu({
    actions: props.actions,
    contextMenuButtonRef: getContextMenuButtonRef(guest.id),
    entityId: guest.id,
  })
}

const handleRowClick = (guest: GuestListMobileRow) => {
  emit('rowClick', guest)
}

const isInteractiveEventTarget = (target: EventTarget | null): boolean => {
  if (!(target instanceof Element)) {
    return false
  }

  return Boolean(
    target.closest(
      'a, button, input, select, textarea, summary, [contenteditable="true"], [tabindex]',
    ),
  )
}

const handleRowKeyEvent = (event: KeyboardEvent, guest: GuestListMobileRow) => {
  if (event.currentTarget !== event.target && isInteractiveEventTarget(event.target)) {
    return
  }

  if (event.key === ' ') {
    event.preventDefault()
  }

  handleRowClick(guest)
}
</script>

<style scoped lang="scss">
// Guests List Mobile
.amst-guests-list-mobile {
  align-self: stretch;

  // Item
  &__item {
    margin: 0 -16px;
    border-bottom: 1px solid var(--map-base-danube-stroke--2);
    align-self: stretch;
    min-height: 118px;
    box-sizing: border-box;

    // Info
    &__info {
      justify-content: center;
      flex: 1 0 0;
      overflow: hidden;

      // Basic
      &__basic {
        align-self: stretch;
        min-height: 20px;
      }

      // Country
      &__country {
        min-height: 24px;
      }

      // Meta
      &__meta {
        min-height: 16px;
      }
    }

    // Action
    &__action {
      align-self: flex-start;
    }
  }
}
</style>
