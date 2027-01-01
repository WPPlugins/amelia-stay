<template>
  <AmPopover
    ref="notePopoverRef"
    popper-class="amst-note-quick-add"
    :width="280"
    placement="top"
    trigger="click"
    :is-with-scrollbar="false"
    :visible="visible"
    @show="onShowAddNotePopover()"
    @hide="onHideAddNotePopover()"
  >
    <template #reference>
      <AmIcon
        name="plus-circle"
        type="line"
        color="var(--map-base-danube-symbol-2)"
        color-hover="var(--map-brand-primary-symbol-0)"
        @click.stop="openAddNotePopover()"
      />
    </template>
    <div class="am-flex am-flex-direction-column am-gap-16">
      <div>
        <span class="medium-14">{{ props.title }}</span>
        <div class="amst-note-quick-add__close">
          <AmButtonAction
            priority="secondary"
            type="ghost"
            size="s"
            icon-start="close"
            @click.stop="cancelAddNote()"
          />
        </div>
      </div>
      <AmInput ref="noteTextareaRef" v-model="note" type="textarea" resize="none" />
      <div class="am-flex am-gap-8 am-justify-content-end">
        <AmButtonAction priority="secondary" size="xs" @click.stop="cancelAddNote()">
          Close
        </AmButtonAction>
        <AmButtonAction
          size="xs"
          :disabled="note === ''"
          :loading="loading"
          @click.stop="saveNote()"
        >
          Save
        </AmButtonAction>
      </div>
    </div>
  </AmPopover>
</template>

<script setup lang="ts">
import type { AmInput, AmPopover } from 'amelia-booking-ui'

interface Props {
  title: string
  loading: boolean
}

const props = defineProps<Props>()

const emit = defineEmits<{
  save: [value: string, onDone: () => void]
}>()

const note = ref('')
const notePopoverRef = ref<InstanceType<typeof AmPopover> | null>(null)
const noteTextareaRef = ref<InstanceType<typeof AmInput> | null>(null)
const visible = ref(false)

const openAddNotePopover = () => {
  visible.value = true
}

const onShowAddNotePopover = () => {
  note.value = ''
  nextTick(() => {
    noteTextareaRef.value?.focus()
  })
}

const onHideAddNotePopover = () => {
  note.value = ''
  visible.value = false
}

const cancelAddNote = () => {
  notePopoverRef.value?.hide()
}

const saveNote = () => {
  emit('save', note.value, () => {
    notePopoverRef.value?.hide()
  })
}
</script>

<style lang="scss">
// Note Quick Add
.amst-note-quick-add {
  // Popover
  &.am-popover-popper.el-popper {
    padding: 16px;
    border-radius: 12px;
  }

  // Close
  &__close {
    position: absolute;
    top: 8px;
    @include flipProperty('right', 'left', 8px);
  }
}
</style>
