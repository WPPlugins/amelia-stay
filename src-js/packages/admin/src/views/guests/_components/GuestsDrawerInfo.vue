<template>
  <!-- Guest Info -->
  <section class="amst-guests-drawer-info am-flex am-flex-direction-column am-gap-16">
    <!-- Profile -->
    <div class="am-flex am-flex-direction-column am-gap-4">
      <span class="medium-18 am-text-cut">
        {{ getFullName(props.guest.first_name, props.guest.last_name) }}
      </span>
      <!-- Badges -->
      <div
        v-if="props.guest.wp_user_id"
        class="am-flex am-align-items-center am-gap-4 am-flex-wrap"
      >
        <span
          class="amst-guests-drawer-info__badge amst-guests-drawer-info__badge--linked medium-12"
        >
          {{ t('guests.drawer.linked') }}
        </span>
      </div>
      <!-- /Badges -->
    </div>
    <!-- /Profile -->

    <!-- Contact -->
    <div class="amst-guests-drawer-info__contact am-flex am-gap-8">
      <!-- Phone -->
      <AmButtonAction
        v-if="props.guest.phone"
        priority="secondary"
        size="xs"
        dir="ltr"
        @click="copyToClipboard(props.guest.phone, 'phone')"
      >
        {{ props.guest.phone }}
      </AmButtonAction>
      <!-- /Phone -->

      <!-- Email -->
      <AmButtonAction
        v-if="props.guest.email"
        priority="secondary"
        size="xs"
        dir="ltr"
        @click="copyToClipboard(props.guest.email, 'email')"
      >
        {{ props.guest.email }}
      </AmButtonAction>
      <!-- /Email -->
    </div>
    <!-- /Contact -->

    <!-- ID Document -->
    <div
      v-if="props.guest.id_document || guestsStore.collectsGuestIdDocuments"
      class="am-flex am-align-items-center am-gap-6 regular-14"
    >
      <AmIcon name="details" type="line" size="s" color="var(--map-base-danube-symbol-2)" />
      <span v-if="props.guest.id_document">{{
        formatGuestIdDocument(props.guest.id_document, locale)
      }}</span>
      <span v-else class="text-secondary">{{ t('guests.idDocument.missing') }}</span>
    </div>
    <!-- /ID Document -->
    <!-- Notes -->
    <div class="amst-guests-drawer-info__notes am-flex am-flex-direction-column am-gap-4">
      <div class="am-flex am-align-items-center am-gap-4">
        <AmIcon
          name="note"
          type="line"
          :color="
            props.guest.notes || isEditingNote
              ? 'var(--map-brand-primary-symbol-0)'
              : 'var(--map-base-danube-symbol-2)'
          "
        />
        <span class="amst-guests-drawer-info__notes__title medium-14">
          {{ t('guests.drawer.notes') }}
        </span>
        <AmButtonAction
          v-if="!isEditingNote && props.guest.notes"
          ref="noteActionsButtonRef"
          icon-start="dots"
          type="ghost"
          priority="secondary"
          size="xxs"
          @click="
            openContextMenu({
              actions: noteActions,
              contextMenuButtonRef: noteActionsButtonRef,
            })
          "
        />
        <AmButtonAction
          v-else
          :icon-start="isEditingNote ? 'close' : 'plus'"
          type="ghost"
          priority="secondary"
          size="xxs"
          @click="isEditingNote ? cancelEditingNote() : startEditingNote()"
        />
      </div>

      <!-- Note Form -->
      <div v-if="isEditingNote" class="am-flex am-flex-direction-column am-gap-8">
        <AmInput v-model="draftNote" type="textarea" resize="none" />
        <div class="am-flex am-gap-8 am-justify-content-end">
          <AmButtonAction priority="secondary" size="xs" @click="cancelEditingNote">
            {{ t('common.cancel') }}
          </AmButtonAction>
          <AmButtonAction size="xs" :loading="props.loadingNote" @click="saveNote">
            {{ t('common.save') }}
          </AmButtonAction>
        </div>
      </div>
      <!-- /Note Form -->

      <!-- Note Text -->
      <p v-if="!isEditingNote && props.guest.notes" class="regular-14">
        {{ props.guest.notes }}
      </p>
      <!-- /Note Text -->
    </div>
    <!-- /Notes -->

    <div class="amst-guests-drawer-info__divider" />

    <!-- Actions -->
    <div class="am-flex am-justify-content-between am-gap-8 am-flex-wrap">
      <AmButtonAction type="border" @click="handleEditGuest">
        {{ t('guests.drawer.editGuest') }}
      </AmButtonAction>
    </div>
    <!-- /Actions -->
  </section>
  <!-- /Guest Info -->
</template>

<script setup lang="ts">
import { formatGuestIdDocument } from '@admin/utils/guestIdDocument'
import type { Guest } from '@ameliastay/shared'

interface Props {
  guest: Guest
  loadingNote: boolean
}

const props = defineProps<Props>()

const emit = defineEmits<{
  saveNote: [value: string, onDone: () => void]
}>()

const { getFullName } = utilName()
const { copyToClipboard } = utilCopy()
const { openContextMenu } = useContextMenuStore()
const { t, locale } = useI18n()
const router = useRouter()
const guestsStore = useGuestStore()

const draftNote = ref('')
const isEditingNote = shallowRef(false)
const noteActionsButtonRef = ref()

const noteActions = [
  {
    label: t('guests.actions.edit'),
    icon: 'edit',
    handler: () => {
      startEditingNote()
    },
  },
  {
    label: t('common.delete'),
    divided: true,
    icon: 'trash-bin',
    danger: true,
    handler: () => {
      emit('saveNote', '', () => {})
    },
  },
]

const startEditingNote = () => {
  draftNote.value = props.guest.notes ?? ''
  isEditingNote.value = true
}

const cancelEditingNote = () => {
  draftNote.value = ''
  isEditingNote.value = false
}

const saveNote = () => {
  emit('saveNote', draftNote.value, () => {
    isEditingNote.value = false
  })
}

const handleEditGuest = () => {
  guestsStore.closeGuestDrawer()
  void router.push({ name: MANAGE_GUEST_DETAILS_PAGE, params: { id: props.guest.id } })
}
</script>

<style scoped lang="scss">
// Guests Drawer Info
.amst-guests-drawer-info {
  // Badge
  &__badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border-radius: 16px;
    padding: 4px 8px;
    // Linked
    &--linked {
      color: var(--map-status-success-symbol-1);
      background: var(--theme-accent-success-o10);
    }
  }

  // Contact
  &__contact {
    flex-wrap: wrap;
  }

  // Notes
  &__notes {
    border: 1px solid var(--map-base-danube-stroke--2);
    border-radius: 8px;
    padding: 8px 12px;

    // Title
    &__title {
      flex: 1;
    }

    p {
      margin: 0;
      color: var(--map-base-yankees-text-0);
      overflow-wrap: anywhere;
    }
  }

  // Divider
  &__divider {
    height: 1px;
    align-self: stretch;
    background: var(--map-base-danube-stroke--2);
  }
}
</style>
