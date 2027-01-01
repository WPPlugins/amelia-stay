<template>
  <AmDialog
    v-model="dialogVisible"
    :title="dialogData.title"
    :subtitle="dialogData.subtitle"
    width="475"
    class="amst-dialog-entity-actions"
    show-close
    @closed="onClose"
  >
    <template #footer>
      <AmButtonAction :priority="dialogData.buttons.close.type || 'secondary'" @click="onClose">
        {{ dialogData.buttons.close.text }}
      </AmButtonAction>
      <AmButtonAction
        v-if="actionAllowed"
        :priority="dialogData.buttons.confirm.type"
        :loading="dialogLoading"
        @click="confirmAction"
      >
        {{ dialogData.buttons.confirm.text }}
      </AmButtonAction>
    </template>
  </AmDialog>
</template>

<script setup lang="ts">
import { useActionEntityStore } from '@admin/stores/global/actionEntityStore'

const actionEntityStore = useActionEntityStore()
const { actionAllowed, dialogData, dialogLoading, dialogVisible } = storeToRefs(actionEntityStore)
const { confirmAction, onClose } = actionEntityStore
</script>

<style lang="scss">
// Action Entity Dialog
.amst-dialog-entity-actions {
  .am-dialog.el-dialog {
    .el-dialog__body {
      padding-top: 0;
    }
  }
}
</style>
