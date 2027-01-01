<template>
  <article
    class="amst-inline-editable-note am-flex am-flex-direction-column am-gap-8"
    :class="{
      'amst-inline-editable-note--quick-add': !hasNote && !isEditing,
      'amst-inline-editable-note--editing': isEditing,
    }"
  >
    <!-- Header -->
    <div class="am-flex am-align-items-center am-gap-6">
      <AmIcon name="note" type="line" color="var(--map-base-danube-symbol-2)" />
      <span class="amst-inline-editable-note__title medium-12">
        {{ props.label }}
      </span>

      <AmButtonAction
        v-if="props.editable && !isEditing && hasNote"
        ref="noteActionsButtonRef"
        icon-start="dots"
        type="ghost"
        priority="secondary"
        size="xxs"
        :aria-label="props.moreActionsLabel"
        @click="openNoteActions"
      />
      <AmButtonAction
        v-else-if="props.editable"
        :icon-start="isEditing ? 'close' : 'plus'"
        type="ghost"
        priority="secondary"
        size="xxs"
        :aria-label="isEditing ? t('common.cancel') : props.addLabel"
        @click="isEditing ? cancelEditing() : startEditing()"
      />
    </div>
    <!-- /Header -->

    <!-- Editor -->
    <div v-if="isEditing" class="am-flex am-flex-direction-column am-gap-12">
      <AmInput v-model="draftNote" type="textarea" resize="none" :rows="4" />
      <div class="am-flex am-align-items-center am-justify-content-end am-gap-8">
        <AmButtonAction priority="secondary" size="xs" @click="cancelEditing">
          {{ t('common.cancel') }}
        </AmButtonAction>
        <AmButtonAction
          size="xs"
          :loading="props.isSaving"
          :disabled="!isDraftChanged"
          @click="saveNote"
        >
          {{ t('common.save') }}
        </AmButtonAction>
      </div>
    </div>
    <!-- /Editor -->

    <!-- Note -->
    <p v-else-if="hasNote" class="regular-14">{{ note }}</p>
    <!-- /Note -->
  </article>
</template>

<script setup lang="ts">
const props = withDefaults(
  defineProps<{
    addLabel: string
    editable?: boolean
    editLabel: string
    isSaving: boolean
    label: string
    moreActionsLabel: string
    value: string | null | undefined
  }>(),
  {
    editable: true,
  },
)

const emit = defineEmits<{
  save: [value: string, onDone: () => void]
}>()

const { t } = useI18n()
const { openContextMenu } = useContextMenuStore()

const draftNote = shallowRef('')
const isEditing = shallowRef(false)
const noteActionsButtonRef = ref()
const note = computed(() => props.value?.trim() ?? '')
const hasNote = computed(() => note.value.length > 0)
const isDraftChanged = computed(() => draftNote.value.trim() !== note.value)
const noteActions = computed(() => [
  {
    label: props.editLabel,
    icon: 'edit',
    handler: startEditing,
  },
  {
    label: t('common.delete'),
    divided: true,
    icon: 'trash-bin',
    danger: true,
    handler: deleteNote,
  },
])

const startEditing = () => {
  draftNote.value = note.value
  isEditing.value = true
}

const cancelEditing = () => {
  draftNote.value = ''
  isEditing.value = false
}

const deleteNote = () => {
  emit('save', '', () => {})
}

const openNoteActions = () => {
  openContextMenu({
    actions: noteActions.value,
    contextMenuButtonRef: noteActionsButtonRef,
  })
}

const saveNote = () => {
  emit('save', draftNote.value.trim(), cancelEditing)
}
</script>

<style scoped lang="scss">
.amst-inline-editable-note {
  padding: 12px;
  box-shadow: inset 0 0 0 1px var(--map-base-danube-stroke--2);
  border-radius: 8px;
  background: var(--theme-ground-level-2-foreground);

  &--quick-add,
  &--editing {
    padding: 8px 12px;
  }

  &__title {
    flex: 1;
  }

  // Editor
  :deep(textarea) {
    height: 96px;
  }

  p {
    margin: 0;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
  }

  // Mobile
  @include mobile-only {
    :deep(textarea) {
      resize: none;
    }
  }
}
</style>
