<template>
  <!-- Overlay Load Error -->
  <AmDialog v-model="visible" :title="t('common.overlayLoadFailed')" width="475" show-close>
    <p role="alert">{{ t('common.overlayLoadRecovery') }}</p>

    <!-- Recovery Actions -->
    <div class="am-flex am-justify-content-end am-gap-8 am-pt-16">
      <AmButtonAction priority="secondary" @click="visible = false">
        {{ t('common.close') }}
      </AmButtonAction>
      <AmButtonAction @click="emit('retry')">
        {{ t('common.tryAgain') }}
      </AmButtonAction>
    </div>
    <!-- /Recovery Actions -->
  </AmDialog>
  <!-- /Overlay Load Error -->
</template>

<script setup lang="ts">
const emit = defineEmits<{ retry: [] }>()
const visible = defineModel<boolean>({ required: true })
const { t } = useI18n()
</script>
